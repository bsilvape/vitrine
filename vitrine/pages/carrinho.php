<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// POST handlers BEFORE header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'remove') {
        $produto_id = $_POST['produto_id'] ?? 0;
        removeFromCart($produto_id);
        setFlash('success', 'Produto removido do carrinho');
    } elseif ($action === 'update_qty') {
        $produto_id = (int)($_POST['produto_id'] ?? 0);
        $quantidade = isset($_POST['quantidade']) ? max(1, intval($_POST['quantidade'])) : 1;
        updateCartQty($produto_id, $quantidade);
        setFlash('success', 'Quantidade atualizada');
    } elseif ($action === 'apply_coupon') {
        $cupom_codigo = $_POST['cupom_codigo'] ?? '';

        if (!empty($cupom_codigo)) {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT id, desconto_percent FROM cupons
                WHERE codigo = ? AND ativo = 1 AND (validade IS NULL OR DATE(validade) >= CURDATE())
                LIMIT 1
            ");
            $stmt->execute([$cupom_codigo]);
            $cupom = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cupom) {
                $_SESSION['cupom'] = [
                    'codigo' => $cupom_codigo,
                    'desconto_percent' => $cupom['desconto_percent']
                ];
                setFlash('success', 'Cupom aplicado com sucesso!');
            } else {
                setFlash('error', 'Cupom inválido ou expirado');
            }
        }
    }

    redirect('/carrinho');
}

$pageTitle = 'Meu Carrinho - Vitrine Online';
include __DIR__ . '/../templates/header.php';

$db = getDB();
$cart = getCart();
$cupom = $_SESSION['cupom'] ?? null;

// Calculate totals — cart is array of ['produto_id' => X, 'quantidade' => Y, ...]
$subtotal = 0;
$cartItems = [];

foreach ($cart as $item) {
    $prodId = $item['produto_id'] ?? 0;
    if (!$prodId) continue;

    $stmt = $db->prepare("SELECT id, nome, preco, preco_promocional, imagem_url, estoque, loja_id FROM produtos WHERE id = ? AND ativo = 1");
    $stmt->execute([$prodId]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($produto) {
        $preco_unit = !empty($produto['preco_promocional']) ? $produto['preco_promocional'] : $produto['preco'];
        $qtd = $item['quantidade'] ?? 1;
        $subtotal += $preco_unit * $qtd;

        $cartItems[] = [
            'produto' => $produto,
            'quantidade' => $qtd,
            'preco_unitario' => $preco_unit
        ];
    }
}

$desconto = 0;
if ($cupom && !empty($cartItems)) {
    $desconto = round($subtotal * ($cupom['desconto_percent'] / 100), 2);
}

$total = max(0, $subtotal - $desconto);
?>

<div class="container py-4">
    <h1 class="mb-4"><i class="bi bi-cart3 me-2" style="color: var(--accent-color)"></i>Meu Carrinho</h1>

    <div class="row g-4">
        <!-- Cart Items -->
        <div class="col-lg-8">
            <?php if (count($cartItems) > 0): ?>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th class="text-center" style="width: 120px;">Qtd</th>
                                    <th class="text-end" style="width: 120px;">Preço Unit.</th>
                                    <th class="text-end" style="width: 120px;">Subtotal</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $ci): ?>
                                <tr>
                                    <td class="py-3">
                                        <div class="d-flex gap-3 align-items-center">
                                            <?php if (!empty($ci['produto']['imagem_url'])): ?>
                                                <img src="<?php echo SITE_URL . e($ci['produto']['imagem_url']); ?>" alt=""
                                                     style="width: 60px; height: 60px; object-fit: contain; border-radius: 6px; background: #f5f5f5;">
                                            <?php else: ?>
                                                <div style="width:60px;height:60px;background:#f5f5f5;border-radius:6px;" class="d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <strong class="d-block"><?php echo e($ci['produto']['nome']); ?></strong>
                                                <a href="<?php echo SITE_URL; ?>/produto/<?php echo $ci['produto']['id']; ?>" class="small text-muted">Ver detalhes</a>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <form method="POST" class="d-flex align-items-center justify-content-center gap-1">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="update_qty">
                                            <input type="hidden" name="produto_id" value="<?php echo $ci['produto']['id']; ?>">
                                            <input type="number" name="quantidade" value="<?php echo $ci['quantidade']; ?>" min="1"
                                                   max="<?php echo $ci['produto']['estoque']; ?>" class="form-control form-control-sm text-center" style="width:60px;">
                                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-check"></i></button>
                                        </form>
                                    </td>
                                    <td class="py-3 text-end"><?php echo formatMoney($ci['preco_unitario']); ?></td>
                                    <td class="py-3 text-end fw-bold" style="color: var(--price-color)">
                                        <?php echo formatMoney($ci['preco_unitario'] * $ci['quantidade']); ?>
                                    </td>
                                    <td class="py-3">
                                        <form method="POST" class="d-inline">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="produto_id" value="<?php echo $ci['produto']['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Remover">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left me-1"></i> Continuar Comprando
                    </a>
                </div>

            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-cart-x" style="font-size: 4rem; color: #CCC;"></i>
                        <h4 class="text-muted mt-3 mb-2">Seu carrinho está vazio</h4>
                        <p class="text-muted mb-4">Adicione produtos para começar</p>
                        <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-accent">
                            <i class="bi bi-bag me-1"></i> Explorar Produtos
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cart Summary Sidebar -->
        <div class="col-lg-4">
            <div class="card" style="position: sticky; top: 80px;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Resumo do Pedido</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal (<?php echo count($cartItems); ?> item(s))</span>
                        <strong><?php echo formatMoney($subtotal); ?></strong>
                    </div>

                    <!-- Coupon -->
                    <?php if (count($cartItems) > 0): ?>
                    <div class="mb-3 pb-3 border-bottom">
                        <form method="POST" class="d-flex gap-2">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="apply_coupon">
                            <input type="text" name="cupom_codigo" class="form-control form-control-sm"
                                   placeholder="Código do cupom" value="<?php echo $cupom ? e($cupom['codigo']) : ''; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-tag"></i></button>
                        </form>
                        <?php if ($cupom): ?>
                            <small class="text-success mt-1 d-block"><i class="bi bi-check-circle me-1"></i>Cupom aplicado: <?php echo round($cupom['desconto_percent']); ?>% off</small>
                        <?php endif; ?>
                    </div>

                    <?php if ($desconto > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Desconto</span>
                        <strong>-<?php echo formatMoney($desconto); ?></strong>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Frete</span>
                        <span class="text-success fw-bold">Grátis</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <strong class="fs-5">Total</strong>
                        <strong class="fs-5" style="color: var(--price-color)"><?php echo formatMoney($total); ?></strong>
                    </div>

                    <?php if (count($cartItems) > 0): ?>
                        <a href="<?php echo SITE_URL; ?>/checkout" class="btn btn-accent btn-lg w-100 fw-bold">
                            <i class="bi bi-lock me-1"></i> Ir para Checkout
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary btn-lg w-100" disabled>
                            <i class="bi bi-lock me-1"></i> Ir para Checkout
                        </button>
                    <?php endif; ?>

                    <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-outline-primary w-100 mt-2">
                        <i class="bi bi-arrow-left me-1"></i> Continuar Comprando
                    </a>
                </div>
            </div>

            <!-- Benefits -->
            <div class="card mt-3">
                <div class="card-body">
                    <div class="d-flex gap-2 align-items-center mb-3">
                        <i class="bi bi-truck text-success fs-5"></i>
                        <div><small class="fw-bold">Entrega Rápida</small><br><small class="text-muted">2-5 dias úteis</small></div>
                    </div>
                    <div class="d-flex gap-2 align-items-center mb-3">
                        <i class="bi bi-shield-check text-warning fs-5"></i>
                        <div><small class="fw-bold">Compra Segura</small><br><small class="text-muted">Dados protegidos</small></div>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <i class="bi bi-arrow-counterclockwise text-info fs-5"></i>
                        <div><small class="fw-bold">Devoluções Grátis</small><br><small class="text-muted">Até 30 dias</small></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
