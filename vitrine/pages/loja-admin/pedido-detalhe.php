<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

if (!isset($_GET['id'])) {
    redirect('/loja-admin/pedidos');
}

$pedidoId = (int)$_GET['id'];

// POST handler - Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $novoStatus = $_POST['status'];
    $statusValidos = ['PENDENTE', 'CONFIRMADO', 'ENVIADO', 'ENTREGUE', 'CANCELADO'];

    if (in_array($novoStatus, $statusValidos)) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE pedidos SET status = ? WHERE id = ? AND loja_id = ?");
        $stmt->execute([$novoStatus, $pedidoId, $lojaId]);
    }
    redirect('/loja-admin/pedido-detalhe?id=' . $pedidoId);
}

// Load order details
$db = getDB();
$stmt = $db->prepare("SELECT p.*, u.nome, u.email, u.telefone FROM pedidos p JOIN users u ON p.user_id = u.id WHERE p.id = ? AND p.loja_id = ?");
$stmt->execute([$pedidoId, $lojaId]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    redirect('/loja-admin/pedidos');
}

// Load order items
$stmt = $db->prepare("SELECT ip.*, pr.nome, pr.preco FROM item_pedidos ip JOIN produtos pr ON ip.produto_id = pr.id WHERE ip.pedido_id = ?");
$stmt->execute([$pedidoId]);
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Detalhes do Pedido';

// Nav bar data
$db = getDB();
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

include __DIR__ . '/../../templates/header.php';
?>


<!-- Loja-Admin Nav Bar -->
<div class="admin-nav bg-white border-bottom mb-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold me-3" style="color: var(--navbar-bg); font-size: 1.1rem;">
                <i class="bi bi-shop me-1" style="color: var(--accent-color)"></i>
                <?php echo e($loja['nome'] ?? 'Minha Loja'); ?>
            </span>
            <div class="nav nav-pills gap-1">
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/produtos"><i class="bi bi-box"></i> Produtos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/categorias"><i class="bi bi-tags"></i> Categorias</a>
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/pedidos"><i class="bi bi-bag-check"></i> Pedidos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/cupons"><i class="bi bi-tag"></i> Cupons</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/mensagens">
                    <i class="bi bi-chat-dots"></i> Mensagens
                    <?php if ($mensagensNaoLidas > 0): ?>
                        <span class="badge bg-danger"><?php echo $mensagensNaoLidas; ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/banners"><i class="bi bi-card-image"></i> Banners</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/configuracoes"><i class="bi bi-gear"></i> Configurações</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-6">
            <h1 class="h3 mb-0">Pedido #<?php echo htmlspecialchars($pedido['id']); ?></h1>
        </div>
        <div class="col-6 text-end">
            <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    <div class="row gap-3">
        <!-- Informações do Pedido -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Informações do Pedido</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <p class="text-muted mb-1 small">Data</p>
                            <p class="mb-0"><?php echo date('d/m/Y H:i', strtotime($pedido['created_at'])); ?></p>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted mb-1 small">Status</p>
                            <p class="mb-0"><span class="badge <?php echo getStatusBadgeClass($pedido['status']); ?>"><?php echo getStatusText($pedido['status']); ?></span></p>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted mb-1 small">Valor Total</p>
                            <p class="mb-0"><strong>R$ <?php echo number_format($pedido['valor_total'], 2, ',', '.'); ?></strong></p>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <p class="text-muted mb-1 small">Forma de Pagamento</p>
                            <p class="mb-3"><?php echo htmlspecialchars($pedido['forma_pagamento'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-muted mb-1 small">Observação</p>
                            <p class="mb-0"><?php echo htmlspecialchars($pedido['observacao'] ?? '-'); ?></p>
                        </div>
                    </div>

                    <hr>

                    <p class="text-muted mb-1 small">Endereço de Entrega</p>
                    <p class="mb-0"><?php echo htmlspecialchars($pedido['endereco_entrega'] ?? '-'); ?></p>
                </div>
            </div>

            <!-- Itens do Pedido -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Itens do Pedido</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produto</th>
                                <th>Quantidade</th>
                                <th>Preço Unitário</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['nome']); ?></td>
                                    <td><?php echo $item['quantidade']; ?></td>
                                    <td>R$ <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?></td>
                                    <td><strong>R$ <?php echo number_format($item['quantidade'] * $item['preco_unitario'], 2, ',', '.'); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Informações do Cliente -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Informações do Cliente</h5>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong><?php echo htmlspecialchars($pedido['nome']); ?></strong>
                    </p>
                    <p class="text-muted small mb-2">
                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($pedido['email']); ?>
                    </p>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($pedido['telefone'] ?? '-'); ?>
                    </p>
                </div>
            </div>

            <!-- Atualizar Status -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Atualizar Status</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="mb-3">
                            <select class="form-select" name="status" id="statusSelect">
                                <option value="PENDENTE" <?php echo $pedido['status'] === 'PENDENTE' ? 'selected' : ''; ?>>Pendente</option>
                                <option value="CONFIRMADO" <?php echo $pedido['status'] === 'CONFIRMADO' ? 'selected' : ''; ?>>Confirmado</option>
                                <option value="ENVIADO" <?php echo $pedido['status'] === 'ENVIADO' ? 'selected' : ''; ?>>Enviado</option>
                                <option value="ENTREGUE" <?php echo $pedido['status'] === 'ENTREGUE' ? 'selected' : ''; ?>>Entregue</option>
                                <option value="CANCELADO" <?php echo $pedido['status'] === 'CANCELADO' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Atualizar
                        </button>
                    </form>

                    <!-- Status Timeline -->
                    <div class="mt-4">
                        <p class="text-muted small mb-3">Progresso do Pedido:</p>
                        <div class="timeline">
                            <?php
                            $statuses = ['PENDENTE', 'CONFIRMADO', 'ENVIADO', 'ENTREGUE'];
                            $statusIndex = array_search($pedido['status'], $statuses);
                            $statusIndex = $statusIndex === false ? -1 : $statusIndex;

                            foreach ($statuses as $i => $status):
                                $isActive = $i <= $statusIndex;
                                $isCurrent = $i === $statusIndex;
                            ?>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="<?php echo $isActive ? 'bg-success' : 'bg-secondary'; ?> rounded-circle" style="width: 20px; height: 20px; flex-shrink: 0;"></div>
                                    <span class="ms-2 small <?php echo $isActive ? '' : 'text-muted'; ?>"><?php echo getStatusText($status); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getStatusBadgeClass($status) {
    $classes = [
        'PENDENTE' => 'bg-warning text-dark',
        'CONFIRMADO' => 'bg-info',
        'ENVIADO' => 'bg-primary',
        'ENTREGUE' => 'bg-success',
        'CANCELADO' => 'bg-danger'
    ];
    return $classes[$status] ?? 'bg-secondary';
}

function getStatusText($status) {
    $texts = [
        'PENDENTE' => 'Pendente',
        'CONFIRMADO' => 'Confirmado',
        'ENVIADO' => 'Enviado',
        'ENTREGUE' => 'Entregue',
        'CANCELADO' => 'Cancelado'
    ];
    return $texts[$status] ?? $status;
}

include __DIR__ . '/../../templates/footer.php';
?>
