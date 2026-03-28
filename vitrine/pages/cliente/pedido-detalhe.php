<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireLogin();
$userId = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    redirect('/cliente/pedidos');
}

$pedidoId = (int)$_GET['id'];
$db = getDB();

// Load order
$stmt = $db->prepare("
    SELECT p.*, l.nome as loja_nome, l.pix_tipo, l.pix_chave, l.pix_nome_titular, l.mercado_pago_token, l.telefone as loja_telefone
    FROM pedidos p
    JOIN lojas l ON p.loja_id = l.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$pedidoId, $userId]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    redirect('/cliente/pedidos');
}

// Load order items
$stmt = $db->prepare("SELECT ip.*, pr.nome, pr.imagem_url FROM item_pedidos ip JOIN produtos pr ON ip.produto_id = pr.id WHERE ip.pedido_id = ?");
$stmt->execute([$pedidoId]);
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// MP return status
$mpStatus = $_GET['mp'] ?? '';

$pageTitle = 'Pedido #' . $pedidoId;
include __DIR__ . '/../../templates/header.php';

function getStatusBadgeClass($status) {
    return ['PENDENTE' => 'bg-warning text-dark', 'CONFIRMADO' => 'bg-info', 'PROCESSANDO' => 'bg-primary', 'ENVIADO' => 'bg-primary', 'ENTREGUE' => 'bg-success', 'CANCELADO' => 'bg-danger'][$status] ?? 'bg-secondary';
}
function getStatusText($status) {
    return ['PENDENTE' => 'Pendente', 'CONFIRMADO' => 'Confirmado', 'PROCESSANDO' => 'Processando', 'ENVIADO' => 'Enviado', 'ENTREGUE' => 'Entregue', 'CANCELADO' => 'Cancelado'][$status] ?? $status;
}
function getStatusIcon($status) {
    return ['PENDENTE' => 'bi-clock', 'CONFIRMADO' => 'bi-check-circle', 'PROCESSANDO' => 'bi-gear', 'ENVIADO' => 'bi-truck', 'ENTREGUE' => 'bi-house-check', 'CANCELADO' => 'bi-x-circle'][$status] ?? 'bi-circle';
}
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/">Início</a></li>
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/cliente/pedidos">Meus Pedidos</a></li>
            <li class="breadcrumb-item active">Pedido #<?php echo $pedidoId; ?></li>
        </ol>
    </nav>

    <?php if ($mpStatus === 'sucesso'): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Pagamento realizado com sucesso! Seu pedido será confirmado em instantes.</div>
    <?php elseif ($mpStatus === 'pendente'): ?>
        <div class="alert alert-warning"><i class="bi bi-clock me-2"></i>Seu pagamento está sendo processado. Assim que confirmado, o status será atualizado.</div>
    <?php elseif ($mpStatus === 'falha'): ?>
        <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>O pagamento não foi concluído. Você pode tentar novamente abaixo.</div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Pedido #<?php echo $pedidoId; ?></h1>
            <small class="text-muted">Vendido por <strong><?php echo e($pedido['loja_nome']); ?></strong> — <?php echo formatDateTime($pedido['created_at']); ?></small>
        </div>
        <span class="badge <?php echo getStatusBadgeClass($pedido['status']); ?> fs-6 px-3 py-2">
            <i class="bi <?php echo getStatusIcon($pedido['status']); ?> me-1"></i><?php echo getStatusText($pedido['status']); ?>
        </span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">

            <?php if ($pedido['status'] === 'PENDENTE' && ($pedido['pix_chave'] || $pedido['mercado_pago_token'])): ?>
            <!-- Payment Section (only for PENDENTE orders) -->
            <div class="card mb-4 border-warning">
                <div class="card-header bg-warning bg-opacity-10 py-3">
                    <h5 class="mb-0"><i class="bi bi-exclamation-circle text-warning me-2"></i>Pagamento Pendente</h5>
                    <small class="text-muted">Realize o pagamento para que o vendedor confirme seu pedido.</small>
                </div>
                <div class="card-body">
                    <?php if ($pedido['pix_chave']): ?>
                    <!-- PIX da Loja -->
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex align-items-center mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:45px;height:45px;background:#067D62;">
                                <i class="bi bi-qr-code text-white fs-5"></i>
                            </div>
                            <div>
                                <strong>Pagar via PIX</strong>
                                <small class="d-block text-muted">Transferência instantânea</small>
                            </div>
                        </div>

                        <div class="bg-light rounded p-3">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <small class="text-muted d-block mb-1">Chave PIX (<?php echo e(strtoupper($pedido['pix_tipo'])); ?>)</small>
                                    <code class="fs-5 d-block mb-1" id="pixKey"><?php echo e($pedido['pix_chave']); ?></code>
                                    <?php if ($pedido['pix_nome_titular']): ?>
                                        <small class="text-muted">Titular: <?php echo e($pedido['pix_nome_titular']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-end">
                                    <p class="mb-1 small text-muted">Valor a transferir:</p>
                                    <p class="fs-4 fw-bold mb-2" style="color: var(--price-color)"><?php echo formatMoney($pedido['valor_total']); ?></p>
                                    <button class="btn btn-success btn-sm" onclick="copyPix()">
                                        <i class="bi bi-clipboard me-1"></i> Copiar Chave PIX
                                    </button>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted mt-2 d-block"><i class="bi bi-info-circle me-1"></i>Após pagar, o vendedor confirmará o pagamento e atualizará o status do pedido.</small>
                    </div>
                    <?php endif; ?>

                    <?php if ($pedido['mercado_pago_token']): ?>
                    <!-- Mercado Pago -->
                    <div class="border rounded p-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:45px;height:45px;background:#009EE3;">
                                    <i class="bi bi-credit-card-2-front text-white fs-5"></i>
                                </div>
                                <div>
                                    <strong>Pagar via Mercado Pago</strong>
                                    <small class="d-block text-muted">Cartão, boleto, PIX e mais</small>
                                </div>
                            </div>
                            <a href="<?php echo SITE_URL; ?>/api/loja-mercadopago-checkout.php?pedido_id=<?php echo $pedidoId; ?>" class="btn btn-primary">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Pagar <?php echo formatMoney($pedido['valor_total']); ?>
                            </a>
                        </div>
                        <small class="text-muted mt-2 d-block"><i class="bi bi-shield-check me-1"></i>Pagamento seguro via Mercado Pago. Confirmação automática.</small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Order Items -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-box me-2"></i>Itens do Pedido</h5>
                </div>
                <div class="card-body p-0">
                    <?php foreach ($itens as $item): ?>
                        <div class="d-flex gap-3 p-3 border-bottom">
                            <?php if ($item['imagem_url']): ?>
                                <img src="<?php echo SITE_URL . e($item['imagem_url']); ?>" alt="" style="width:60px;height:60px;object-fit:contain;border-radius:6px;background:#f5f5f5;">
                            <?php else: ?>
                                <div style="width:60px;height:60px;background:#f5f5f5;border-radius:6px;" class="d-flex align-items-center justify-content-center">
                                    <i class="bi bi-image text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <strong><?php echo e($item['nome']); ?></strong>
                                <small class="d-block text-muted">Qtd: <?php echo $item['quantidade']; ?> × <?php echo formatMoney($item['preco_unitario']); ?></small>
                            </div>
                            <strong><?php echo formatMoney($item['quantidade'] * $item['preco_unitario']); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Order Info -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informações</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted d-block">Forma de Pagamento</small>
                            <strong><?php echo e($pedido['forma_pagamento'] ?? 'Não definida'); ?></strong>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Endereço de Entrega</small>
                            <strong><?php echo e($pedido['endereco_entrega'] ?? '-'); ?></strong>
                        </div>
                        <?php if ($pedido['cupom_codigo']): ?>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Cupom Aplicado</small>
                            <strong><i class="bi bi-tag me-1"></i><?php echo e($pedido['cupom_codigo']); ?> (-<?php echo formatMoney($pedido['desconto'] ?? 0); ?>)</strong>
                        </div>
                        <?php endif; ?>
                        <?php if ($pedido['observacao']): ?>
                        <div class="col-12">
                            <small class="text-muted d-block">Observação</small>
                            <span><?php echo e($pedido['observacao']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="card">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-signpost me-2"></i>Progresso do Pedido</h5>
                </div>
                <div class="card-body">
                    <?php
                    $statuses = ['PENDENTE', 'CONFIRMADO', 'ENVIADO', 'ENTREGUE'];
                    $statusIndex = array_search($pedido['status'], $statuses);
                    if ($statusIndex === false) $statusIndex = -1;
                    $isCancelled = $pedido['status'] === 'CANCELADO';
                    ?>

                    <div class="d-flex justify-content-between position-relative mb-2">
                        <?php foreach ($statuses as $i => $st): ?>
                            <?php
                            $isActive = !$isCancelled && $i <= $statusIndex;
                            $isCurrent = !$isCancelled && $i === $statusIndex;
                            $color = $isActive ? '#067D62' : '#DDD';
                            ?>
                            <div class="text-center flex-fill">
                                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-1"
                                     style="width:36px;height:36px;background:<?php echo $color; ?>;color:white;font-size:0.85rem;">
                                    <i class="bi <?php echo $isActive ? 'bi-check' : getStatusIcon($st); ?>"></i>
                                </div>
                                <small class="d-block <?php echo $isCurrent ? 'fw-bold' : 'text-muted'; ?>" style="font-size:0.75rem;">
                                    <?php echo getStatusText($st); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($isCancelled): ?>
                        <div class="alert alert-danger mt-3 mb-0 small">
                            <i class="bi bi-x-circle me-1"></i> Este pedido foi cancelado.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card" style="position:sticky;top:80px;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Resumo</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span><?php echo formatMoney($pedido['valor_total'] + ($pedido['desconto'] ?? 0)); ?></span>
                    </div>
                    <?php if (($pedido['desconto'] ?? 0) > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Desconto</span>
                        <span>-<?php echo formatMoney($pedido['desconto']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Frete</span>
                        <span class="text-success">Grátis</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong class="fs-5">Total</strong>
                        <strong class="fs-5" style="color: var(--price-color)"><?php echo formatMoney($pedido['valor_total']); ?></strong>
                    </div>

                    <?php if ($pedido['status'] === 'PENDENTE' && $pedido['pix_chave']): ?>
                        <button class="btn btn-success w-100 mb-2" onclick="copyPix()">
                            <i class="bi bi-qr-code me-1"></i> Copiar PIX e Pagar
                        </button>
                    <?php endif; ?>

                    <?php if ($pedido['status'] === 'PENDENTE' && $pedido['mercado_pago_token']): ?>
                        <a href="<?php echo SITE_URL; ?>/api/loja-mercadopago-checkout.php?pedido_id=<?php echo $pedidoId; ?>" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-credit-card me-1"></i> Pagar com Mercado Pago
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo SITE_URL; ?>/cliente/pedidos" class="btn btn-outline-primary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Meus Pedidos
                    </a>
                </div>

                <!-- Store info -->
                <div class="card-footer bg-light">
                    <small class="text-muted d-block mb-1"><i class="bi bi-shop me-1"></i><strong><?php echo e($pedido['loja_nome']); ?></strong></small>
                    <?php if ($pedido['loja_telefone']): ?>
                        <small class="text-muted d-block">
                            <i class="bi bi-whatsapp me-1"></i>
                            <a href="https://wa.me/55<?php echo preg_replace('/\D/', '', $pedido['loja_telefone']); ?>?text=Ol%C3%A1%2C%20tenho%20uma%20d%C3%BAvida%20sobre%20o%20pedido%20%23<?php echo $pedidoId; ?>" target="_blank">
                                <?php echo e($pedido['loja_telefone']); ?>
                            </a>
                        </small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyPix() {
    const key = document.getElementById('pixKey')?.textContent;
    if (!key) return;
    navigator.clipboard.writeText(key).then(() => {
        const btns = document.querySelectorAll('[onclick="copyPix()"]');
        btns.forEach(btn => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Chave PIX Copiada!';
            btn.classList.add('btn-success');
            setTimeout(() => { btn.innerHTML = orig; }, 2500);
        });
    });
}
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
