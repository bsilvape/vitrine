<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$user = currentUser();
$cart = getCart();

if (empty($cart)) {
    setFlash('warning', 'Seu carrinho está vazio.');
    redirect('/carrinho');
}

// ===== AUTO-ADD: mercado_pago_token column to lojas =====
try {
    $db->query("SELECT mercado_pago_token FROM lojas LIMIT 1");
} catch (Exception $e) {
    $db->exec("ALTER TABLE lojas ADD COLUMN mercado_pago_token VARCHAR(255) DEFAULT NULL");
}

// Calculate totals and get store info
$subtotal = 0;
$lojaId = null;
$cartItems = [];

foreach ($cart as $cartItem) {
    $prodId = $cartItem['produto_id'] ?? 0;
    if (!$prodId) continue;
    $qtd = $cartItem['quantidade'] ?? 1;

    $stmt = $db->prepare("SELECT id, nome, preco, preco_promocional, loja_id, imagem_url FROM produtos WHERE id = ? AND ativo = 1");
    $stmt->execute([$prodId]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($produto) {
        $preco_unit = !empty($produto['preco_promocional']) ? $produto['preco_promocional'] : $produto['preco'];
        $produto['preco_final'] = $preco_unit;
        $produto['quantidade'] = $qtd;
        $produto['subtotal'] = $preco_unit * $qtd;
        $subtotal += $produto['subtotal'];
        $cartItems[] = $produto;
        if (!$lojaId) $lojaId = $produto['loja_id'];
    }
}

// Get loja info (PIX, Mercado Pago)
$loja = null;
if ($lojaId) {
    $lojaStmt = $db->prepare("SELECT * FROM lojas WHERE id = ?");
    $lojaStmt->execute([$lojaId]);
    $loja = $lojaStmt->fetch(PDO::FETCH_ASSOC);
}

$lojaPixChave = $loja['pix_chave'] ?? '';
$lojaPixTipo = $loja['pix_tipo'] ?? '';
$lojaPixTitular = $loja['pix_nome_titular'] ?? '';
$lojaMPToken = $loja['mercado_pago_token'] ?? '';
$lojaNome = $loja['nome'] ?? 'Loja';
$lojaSlug = $loja['slug'] ?? $lojaId;

// Coupon discount
$cupom = $_SESSION['cupom'] ?? null;
$desconto = 0;
if ($cupom && !empty($cart)) {
    $desconto = round($subtotal * ($cupom['desconto_percent'] / 100), 2);
}
$total = max(0, $subtotal - $desconto);

// ===== POST: Finalizar Pedido =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $forma_pagamento = $_POST['forma_pagamento'] ?? '';
    $endereco_entrega = $_POST['endereco_entrega'] ?? '';
    $numero = $_POST['numero'] ?? '';
    $complemento = $_POST['complemento'] ?? '';
    $cidade = $_POST['cidade'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $cep = $_POST['cep'] ?? '';
    $observacao = $_POST['observacao'] ?? '';

    $errors = [];
    if (empty($forma_pagamento)) $errors[] = 'Escolha uma forma de pagamento.';
    if (empty($endereco_entrega)) $errors[] = 'Endereço é obrigatório.';
    if (empty($numero)) $errors[] = 'Número é obrigatório.';
    if (empty($cidade)) $errors[] = 'Cidade é obrigatória.';
    if (empty($estado)) $errors[] = 'Estado é obrigatório.';
    if (empty($cep)) $errors[] = 'CEP é obrigatório.';

    if (empty($errors)) {
        $endereco_completo = "{$endereco_entrega}, {$numero}";
        if (!empty($complemento)) $endereco_completo .= ", {$complemento}";
        $endereco_completo .= " - {$cidade}, {$estado} {$cep}";

        $cupom_codigo = $cupom['codigo'] ?? null;

        $stmt = $db->prepare("
            INSERT INTO pedidos (user_id, loja_id, status, valor_total, forma_pagamento, endereco_entrega, observacao, cupom_codigo, desconto, created_at)
            VALUES (?, ?, 'PENDENTE', ?, ?, ?, ?, ?, ?, NOW())
        ");

        if ($stmt->execute([$user['id'], $lojaId, $total, $forma_pagamento, $endereco_completo, $observacao, $cupom_codigo, $desconto])) {
            $pedidoId = $db->lastInsertId();

            // Create order items + update stock
            $stmtItem = $db->prepare("INSERT INTO item_pedidos (pedido_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
            $stmtStock = $db->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id = ?");

            foreach ($cartItems as $item) {
                $stmtItem->execute([$pedidoId, $item['id'], $item['quantidade'], $item['preco_final']]);
                $stmtStock->execute([$item['quantidade'], $item['id']]);
            }

            // Clear cart
            clearCart();
            unset($_SESSION['cupom']);

            // If Mercado Pago, redirect to MP checkout
            if ($forma_pagamento === 'MERCADO_PAGO' && $lojaMPToken) {
                $_SESSION['pedido_mp_redirect'] = $pedidoId;
                redirect('/api/loja-mercadopago-checkout.php?pedido_id=' . $pedidoId);
            }

            setFlash('success', 'Pedido #' . $pedidoId . ' criado com sucesso!');
            redirect('/cliente/pedido/' . $pedidoId);
        } else {
            setFlash('error', 'Erro ao criar o pedido. Tente novamente.');
        }
    } else {
        foreach ($errors as $msg) {
            setFlash('error', $msg);
        }
    }
}

$pageTitle = 'Checkout - Vitrine Online';
include __DIR__ . '/../templates/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/">Início</a></li>
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/carrinho">Carrinho</a></li>
            <li class="breadcrumb-item active">Checkout</li>
        </ol>
    </nav>

    <h1 class="mb-4"><i class="bi bi-bag-check me-2" style="color: var(--accent-color)"></i>Finalizar Pedido</h1>

    <div class="row g-4">
        <!-- Left Column: Form -->
        <div class="col-lg-8">
            <form method="POST" id="checkoutForm">
                <?php echo csrfField(); ?>

                <!-- Address -->
                <div class="card mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="bi bi-geo-alt me-2" style="color: var(--accent-color)"></i>Endereço de Entrega</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">CEP *</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="cep" name="cep" placeholder="00000-000" value="<?php echo e($user['cep'] ?? ''); ?>" required maxlength="9">
                                    <span class="input-group-text d-none" id="cepLoading"><span class="spinner-border spinner-border-sm"></span></span>
                                </div>
                                <small class="text-danger d-none" id="cepError">CEP não encontrado</small>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Endereço *</label>
                                <input type="text" class="form-control" id="endereco_entrega" name="endereco_entrega" placeholder="Rua, avenida..." value="<?php echo e($user['endereco'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Nº *</label>
                                <input type="text" class="form-control" id="numero" name="numero" placeholder="Nº" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Complemento</label>
                                <input type="text" class="form-control" id="complemento" name="complemento" placeholder="Apto, bloco...">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Cidade *</label>
                                <input type="text" class="form-control" id="cidade" name="cidade" value="<?php echo e($user['cidade'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Estado *</label>
                                <input type="text" class="form-control" id="estado" name="estado" maxlength="2" value="<?php echo e($user['estado'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="bi bi-credit-card me-2" style="color: var(--accent-color)"></i>Forma de Pagamento</h5>
                        <small class="text-muted">Pagamento para: <strong><?php echo e($lojaNome); ?></strong></small>
                    </div>
                    <div class="card-body">
                        <?php if ($lojaPixChave): ?>
                        <!-- PIX da Loja -->
                        <div class="form-check p-3 border rounded mb-3 payment-option" id="option-pix">
                            <input class="form-check-input" type="radio" name="forma_pagamento" id="fp_pix" value="PIX" required>
                            <label class="form-check-label w-100" for="fp_pix">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;background:#067D62;">
                                        <i class="bi bi-qr-code text-white"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong>PIX</strong>
                                        <small class="d-block text-muted">Pagamento instantâneo — aprovação imediata</small>
                                    </div>
                                    <span class="badge bg-success">Recomendado</span>
                                </div>
                            </label>
                            <!-- PIX Details (hidden until selected) -->
                            <div class="pix-details mt-3 d-none" id="pixDetails">
                                <div class="alert alert-success mb-0">
                                    <p class="mb-2 fw-bold"><i class="bi bi-info-circle me-1"></i> Dados para pagamento PIX:</p>
                                    <div class="bg-white rounded p-3 mb-2">
                                        <small class="text-muted d-block">Tipo: <strong><?php echo e(strtoupper($lojaPixTipo)); ?></strong></small>
                                        <div class="d-flex align-items-center gap-2 mt-1">
                                            <code class="fs-6" id="pixKeyDisplay"><?php echo e($lojaPixChave); ?></code>
                                            <button type="button" class="btn btn-sm btn-outline-success" onclick="copyPixKey()">
                                                <i class="bi bi-clipboard"></i> Copiar
                                            </button>
                                        </div>
                                        <?php if ($lojaPixTitular): ?>
                                            <small class="text-muted d-block mt-1">Titular: <?php echo e($lojaPixTitular); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><i class="bi bi-arrow-right me-1"></i>Faça o PIX e finalize o pedido. A loja confirmará o pagamento.</small>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($lojaMPToken): ?>
                        <!-- Mercado Pago -->
                        <div class="form-check p-3 border rounded mb-3 payment-option" id="option-mp">
                            <input class="form-check-input" type="radio" name="forma_pagamento" id="fp_mp" value="MERCADO_PAGO" <?php echo !$lojaPixChave ? 'required' : ''; ?>>
                            <label class="form-check-label w-100" for="fp_mp">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;background:#009EE3;">
                                        <i class="bi bi-credit-card-2-front text-white"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong>Mercado Pago</strong>
                                        <small class="d-block text-muted">Cartão de crédito, débito, boleto e PIX</small>
                                    </div>
                                    <img src="https://http2.mlstatic.com/frontend-assets/mp-web-navigation/badge/v1/badge.png" alt="Mercado Pago" style="height:24px;" onerror="this.style.display='none'">
                                </div>
                            </label>
                            <div class="mp-details mt-3 d-none" id="mpDetails">
                                <div class="alert alert-info mb-0 small">
                                    <i class="bi bi-arrow-right me-1"></i> Ao finalizar, você será redirecionado para o Mercado Pago para concluir o pagamento com segurança.
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!$lojaPixChave && !$lojaMPToken): ?>
                        <!-- Fallback: Combinar com vendedor -->
                        <div class="form-check p-3 border rounded mb-3 payment-option">
                            <input class="form-check-input" type="radio" name="forma_pagamento" id="fp_combinar" value="A_COMBINAR" required checked>
                            <label class="form-check-label w-100" for="fp_combinar">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:40px;height:40px;background:var(--accent-color);">
                                        <i class="bi bi-chat-dots text-dark"></i>
                                    </div>
                                    <div>
                                        <strong>Combinar com o Vendedor</strong>
                                        <small class="d-block text-muted">O vendedor entrará em contato para combinar o pagamento</small>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Observation -->
                <div class="card mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="bi bi-chat-left-text me-2"></i>Observações</h5>
                    </div>
                    <div class="card-body">
                        <textarea class="form-control" name="observacao" rows="2" placeholder="Alguma informação extra para o vendedor? (opcional)"></textarea>
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold py-3" id="btnFinalizar">
                    <i class="bi bi-lock me-2"></i>Finalizar Pedido — <?php echo formatMoney($total); ?>
                </button>
                <a href="<?php echo SITE_URL; ?>/carrinho" class="btn btn-outline-primary w-100 mt-2">
                    <i class="bi bi-arrow-left me-1"></i> Voltar ao Carrinho
                </a>
            </form>
        </div>

        <!-- Right Column: Order Summary -->
        <div class="col-lg-4">
            <div class="card" style="position: sticky; top: 80px;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Resumo do Pedido</h5>
                    <small class="text-muted">Vendido por <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($lojaSlug); ?>"><?php echo e($lojaNome); ?></a></small>
                </div>
                <div class="card-body">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                            <?php if ($item['imagem_url']): ?>
                                <img src="<?php echo SITE_URL . e($item['imagem_url']); ?>" alt="" style="width:50px;height:50px;object-fit:contain;border-radius:4px;background:#f5f5f5;">
                            <?php else: ?>
                                <div style="width:50px;height:50px;background:#f5f5f5;border-radius:4px;" class="d-flex align-items-center justify-content-center">
                                    <i class="bi bi-image text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <small class="d-block fw-bold"><?php echo e($item['nome']); ?></small>
                                <small class="text-muted">Qtd: <?php echo $item['quantidade']; ?> × <?php echo formatMoney($item['preco_final']); ?></small>
                            </div>
                            <strong class="text-nowrap"><?php echo formatMoney($item['subtotal']); ?></strong>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span><?php echo formatMoney($subtotal); ?></span>
                    </div>

                    <?php if ($desconto > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span><i class="bi bi-tag me-1"></i>Desconto (<?php echo e($cupom['codigo']); ?>)</span>
                        <span>-<?php echo formatMoney($desconto); ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Frete</span>
                        <span class="text-success fw-bold">Grátis</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <strong class="fs-5">Total</strong>
                        <strong class="fs-5" style="color: var(--price-color)"><?php echo formatMoney($total); ?></strong>
                    </div>
                </div>

                <!-- Buyer Info -->
                <div class="card-footer bg-light">
                    <small class="text-muted d-block"><i class="bi bi-person me-1"></i><?php echo e($user['nome']); ?></small>
                    <small class="text-muted d-block"><i class="bi bi-envelope me-1"></i><?php echo e($user['email']); ?></small>
                    <?php if ($user['telefone']): ?>
                        <small class="text-muted d-block"><i class="bi bi-telephone me-1"></i><?php echo e($user['telefone']); ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body text-center py-3">
                    <i class="bi bi-shield-check text-success fs-4"></i>
                    <p class="mb-0 small fw-bold mt-1">Compra 100% Segura</p>
                    <small class="text-muted">Dados protegidos e criptografados</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show/hide payment details based on selection
document.querySelectorAll('input[name="forma_pagamento"]').forEach(radio => {
    radio.addEventListener('change', function() {
        // Hide all details
        document.querySelectorAll('.pix-details, .mp-details').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('border-success', 'border-primary'));

        // Show selected details
        if (this.value === 'PIX') {
            const det = document.getElementById('pixDetails');
            if (det) { det.classList.remove('d-none'); }
            document.getElementById('option-pix')?.classList.add('border-success');
        } else if (this.value === 'MERCADO_PAGO') {
            const det = document.getElementById('mpDetails');
            if (det) { det.classList.remove('d-none'); }
            document.getElementById('option-mp')?.classList.add('border-primary');
        }
    });
});

function copyPixKey() {
    const key = document.getElementById('pixKeyDisplay').textContent;
    navigator.clipboard.writeText(key).then(() => {
        const btn = event.target.closest('button');
        btn.innerHTML = '<i class="bi bi-check-lg"></i> Copiado!';
        btn.classList.replace('btn-outline-success', 'btn-success');
        setTimeout(() => {
            btn.innerHTML = '<i class="bi bi-clipboard"></i> Copiar';
            btn.classList.replace('btn-success', 'btn-outline-success');
        }, 2000);
    });
}

// ===== ViaCEP - Autopreenchimento de endereço =====
(function() {
    const cepInput = document.getElementById('cep');
    if (!cepInput) return;

    function maskCEP(v) {
        v = v.replace(/\D/g, '');
        if (v.length > 5) v = v.substring(0,5) + '-' + v.substring(5,8);
        return v;
    }

    cepInput.addEventListener('input', function() {
        this.value = maskCEP(this.value);
    });

    cepInput.addEventListener('blur', function() {
        buscarCEP(this.value);
    });

    // Also trigger on paste or when 8 digits typed
    cepInput.addEventListener('input', function() {
        const clean = this.value.replace(/\D/g, '');
        if (clean.length === 8) {
            buscarCEP(this.value);
        }
    });

    function buscarCEP(cep) {
        const clean = cep.replace(/\D/g, '');
        if (clean.length !== 8) return;

        const loading = document.getElementById('cepLoading');
        const error = document.getElementById('cepError');
        loading?.classList.remove('d-none');
        error?.classList.add('d-none');

        fetch(`https://viacep.com.br/ws/${clean}/json/`)
            .then(r => r.json())
            .then(data => {
                loading?.classList.add('d-none');
                if (data.erro) {
                    error?.classList.remove('d-none');
                    return;
                }
                document.getElementById('endereco_entrega').value = data.logradouro || '';
                document.getElementById('complemento').value = data.complemento || '';
                document.getElementById('cidade').value = data.localidade || '';
                document.getElementById('estado').value = data.uf || '';

                // Focus on número after auto-fill
                const numField = document.getElementById('numero');
                if (numField && !numField.value) numField.focus();
            })
            .catch(() => {
                loading?.classList.add('d-none');
                error?.classList.remove('d-none');
            });
    }
})();
</script>

<?php include __DIR__ . '/../templates/footer.php'; ?>
