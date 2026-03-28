<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

$statusFilter = $_GET['status'] ?? '';

$pageTitle = 'Pedidos';

// Nav bar data
$db = getDB();
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

// ===== STATUS COUNTS + TOTALS =====
$countStmt = $db->prepare("
    SELECT status, COUNT(*) as qtd, COALESCE(SUM(valor_total), 0) as valor
    FROM pedidos WHERE loja_id = ? GROUP BY status
");
$countStmt->execute([$lojaId]);
$statusData = [];
$totalPedidos = 0;
$totalValor = 0;
while ($row = $countStmt->fetch()) {
    $statusData[$row['status']] = ['qtd' => (int)$row['qtd'], 'valor' => (float)$row['valor']];
    $totalPedidos += (int)$row['qtd'];
    $totalValor += (float)$row['valor'];
}

// Status workflow order
$workflowStatuses = [
    'PENDENTE'   => ['label' => 'Pendente',   'icon' => 'bi-hourglass-split', 'color' => '#FFC107', 'text' => '#000'],
    'CONFIRMADO' => ['label' => 'Confirmado', 'icon' => 'bi-check-circle',    'color' => '#0DCAF0', 'text' => '#000'],
    'ENVIADO'    => ['label' => 'Enviado',    'icon' => 'bi-truck',           'color' => '#0D6EFD', 'text' => '#fff'],
    'ENTREGUE'   => ['label' => 'Entregue',   'icon' => 'bi-house-check',    'color' => '#198754', 'text' => '#fff'],
    'CANCELADO'  => ['label' => 'Cancelado',  'icon' => 'bi-x-circle',       'color' => '#DC3545', 'text' => '#fff'],
];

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

<div class="container-fluid py-4">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-bag-check me-2" style="color: var(--accent-color)"></i>Pedidos</h1>
        <div class="text-muted">
            <strong><?php echo $totalPedidos; ?></strong> pedidos &middot; Total <strong>R$ <?php echo number_format($totalValor, 2, ',', '.'); ?></strong>
        </div>
    </div>

    <!-- ===== STATUS WORKFLOW PIPELINE ===== -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-0">
            <div class="d-flex flex-nowrap overflow-auto" id="workflowPipeline">
                <?php
                $i = 0;
                $mainStatuses = ['PENDENTE', 'CONFIRMADO', 'ENVIADO', 'ENTREGUE'];
                foreach ($mainStatuses as $sKey):
                    $s = $workflowStatuses[$sKey];
                    $qtd = $statusData[$sKey]['qtd'] ?? 0;
                    $val = $statusData[$sKey]['valor'] ?? 0;
                    $isActive = ($statusFilter === $sKey);
                    $pct = $totalPedidos > 0 ? round(($qtd / $totalPedidos) * 100) : 0;
                ?>
                <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos?status=<?php echo $sKey; ?>"
                   class="workflow-step text-decoration-none flex-fill position-relative <?php echo $isActive ? 'active' : ''; ?>"
                   style="min-width: 180px;">
                    <div class="p-3 text-center position-relative" style="z-index: 2;">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center"
                                 style="width: 44px; height: 44px; background: <?php echo $s['color']; ?>; color: <?php echo $s['text']; ?>;">
                                <i class="bi <?php echo $s['icon']; ?> fs-5"></i>
                            </div>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $qtd; ?></div>
                        <div class="text-muted small mb-1"><?php echo $s['label']; ?></div>
                        <div class="fw-semibold" style="color: <?php echo $s['color']; ?>; font-size: 0.85rem;">
                            R$ <?php echo number_format($val, 2, ',', '.'); ?>
                        </div>
                        <!-- Progress bar -->
                        <div class="mt-2 mx-auto" style="max-width: 120px;">
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar" style="width: <?php echo $pct; ?>%; background: <?php echo $s['color']; ?>;"></div>
                            </div>
                            <div class="text-muted" style="font-size: 0.7rem;"><?php echo $pct; ?>%</div>
                        </div>
                    </div>
                    <?php if ($i < count($mainStatuses) - 1): ?>
                    <!-- Arrow connector -->
                    <div class="workflow-arrow">
                        <i class="bi bi-chevron-right"></i>
                    </div>
                    <?php endif; ?>
                </a>
                <?php $i++; endforeach; ?>

                <!-- Cancelado separado -->
                <?php
                    $cancelQtd = $statusData['CANCELADO']['qtd'] ?? 0;
                    $cancelVal = $statusData['CANCELADO']['valor'] ?? 0;
                    $cancelPct = $totalPedidos > 0 ? round(($cancelQtd / $totalPedidos) * 100) : 0;
                    $isActive = ($statusFilter === 'CANCELADO');
                ?>
                <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos?status=CANCELADO"
                   class="workflow-step text-decoration-none position-relative <?php echo $isActive ? 'active' : ''; ?>"
                   style="min-width: 140px; border-left: 2px dashed #dee2e6;">
                    <div class="p-3 text-center" style="z-index: 2;">
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center"
                                 style="width: 44px; height: 44px; background: #DC3545; color: #fff;">
                                <i class="bi bi-x-circle fs-5"></i>
                            </div>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $cancelQtd; ?></div>
                        <div class="text-muted small mb-1">Cancelado</div>
                        <div class="fw-semibold" style="color: #DC3545; font-size: 0.85rem;">
                            R$ <?php echo number_format($cancelVal, 2, ',', '.'); ?>
                        </div>
                        <div class="mt-2 mx-auto" style="max-width: 120px;">
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo $cancelPct; ?>%;"></div>
                            </div>
                            <div class="text-muted" style="font-size: 0.7rem;"><?php echo $cancelPct; ?>%</div>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- ===== KPI CARDS ===== -->
    <div class="row g-3 mb-4">
        <?php
        // Receita confirmada (CONFIRMADO + ENVIADO + ENTREGUE)
        $receitaConfirmada = ($statusData['CONFIRMADO']['valor'] ?? 0) + ($statusData['ENVIADO']['valor'] ?? 0) + ($statusData['ENTREGUE']['valor'] ?? 0);
        // Ticket médio
        $pedidosValidos = $totalPedidos - ($statusData['CANCELADO']['qtd'] ?? 0);
        $ticketMedio = $pedidosValidos > 0 ? ($totalValor - ($statusData['CANCELADO']['valor'] ?? 0)) / $pedidosValidos : 0;
        // Taxa conversão (entregues / total sem cancelados)
        $taxaConversao = $pedidosValidos > 0 ? round((($statusData['ENTREGUE']['qtd'] ?? 0) / $pedidosValidos) * 100, 1) : 0;
        ?>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="text-muted small mb-1"><i class="bi bi-currency-dollar me-1"></i>Receita Confirmada</div>
                    <div class="fw-bold fs-5" style="color: #198754;">R$ <?php echo number_format($receitaConfirmada, 2, ',', '.'); ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="text-muted small mb-1"><i class="bi bi-receipt me-1"></i>Ticket Médio</div>
                    <div class="fw-bold fs-5" style="color: var(--accent-color);">R$ <?php echo number_format($ticketMedio, 2, ',', '.'); ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="text-muted small mb-1"><i class="bi bi-graph-up me-1"></i>Taxa de Entrega</div>
                    <div class="fw-bold fs-5" style="color: #0D6EFD;"><?php echo $taxaConversao; ?>%</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="text-muted small mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Aguardando Ação</div>
                    <div class="fw-bold fs-5" style="color: #FFC107;"><?php echo ($statusData['PENDENTE']['qtd'] ?? 0) + ($statusData['CONFIRMADO']['qtd'] ?? 0); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== FILTER BAR ===== -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="btn-group" role="group">
            <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos" class="btn btn-sm <?php echo $statusFilter === '' ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                Todos <span class="badge bg-secondary ms-1"><?php echo $totalPedidos; ?></span>
            </a>
            <?php foreach ($workflowStatuses as $sKey => $s): ?>
            <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos?status=<?php echo $sKey; ?>"
               class="btn btn-sm <?php echo $statusFilter === $sKey ? 'text-white' : 'btn-outline-secondary'; ?>"
               <?php if ($statusFilter === $sKey): ?>style="background: <?php echo $s['color']; ?>; border-color: <?php echo $s['color']; ?>; color: <?php echo $s['text']; ?>;"<?php endif; ?>>
                <?php echo $s['label']; ?> <span class="badge <?php echo $statusFilter === $sKey ? 'bg-white text-dark' : 'bg-secondary'; ?> ms-1"><?php echo $statusData[$sKey]['qtd'] ?? 0; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ===== ORDERS TABLE ===== -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Cliente</th>
                        <th>Data</th>
                        <th>Valor Total</th>
                        <th>Pagamento</th>
                        <th>Status</th>
                        <th style="width: 90px;">Ação</th>
                    </tr>
                </thead>
                <tbody id="pedidosBody">
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div> Carregando pedidos...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== WORKFLOW STYLES ===== -->
<style>
.workflow-step {
    transition: all 0.2s ease;
    background: #fff;
}
.workflow-step:hover {
    background: #f8f9fa;
}
.workflow-step.active {
    background: #f0f7ff;
    box-shadow: inset 0 -3px 0 0 var(--accent-color);
}
.workflow-arrow {
    position: absolute;
    right: -12px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 3;
    color: #adb5bd;
    font-size: 1.2rem;
    background: #fff;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.workflow-step:hover .workflow-arrow {
    color: var(--accent-color);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadPedidos();
});

function loadPedidos() {
    const statusFilter = new URLSearchParams(window.location.search).get('status') || '';
    let url = '<?php echo SITE_URL; ?>/api/loja-admin/pedidos-list.php';
    if (statusFilter) url += '?status=' + encodeURIComponent(statusFilter);

    fetch(url, {
        method: 'GET',
        headers: {'Content-Type': 'application/json'}
    })
    .then(response => response.json())
    .then(data => {
        const tbody = document.getElementById('pedidosBody');
        tbody.innerHTML = '';

        if (!Array.isArray(data) || data.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        Nenhum pedido encontrado
                    </td>
                </tr>`;
            return;
        }

        data.forEach(pedido => {
            const pagamento = formatPagamento(pedido.forma_pagamento);
            const row = `
                <tr>
                    <td><strong class="text-primary">#${pedido.id}</strong></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                                <i class="bi bi-person text-muted"></i>
                            </div>
                            <span>${pedido.cliente || 'Cliente'}</span>
                        </div>
                    </td>
                    <td>
                        <small class="text-muted">${new Date(pedido.created_at).toLocaleDateString('pt-BR')}</small><br>
                        <small class="text-muted" style="font-size:0.75rem;">${new Date(pedido.created_at).toLocaleTimeString('pt-BR', {hour:'2-digit',minute:'2-digit'})}</small>
                    </td>
                    <td><strong>R$ ${formatCurrency(pedido.valor_total)}</strong></td>
                    <td>${pagamento}</td>
                    <td><span class="badge ${getStatusBadgeClass(pedido.status)}">${getStatusText(pedido.status)}</span></td>
                    <td>
                        <a href="<?php echo SITE_URL; ?>/loja-admin/pedido-detalhe?id=${pedido.id}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    })
    .catch(error => {
        console.error('Erro:', error);
        document.getElementById('pedidosBody').innerHTML = `
            <tr><td colspan="7" class="text-center py-4 text-danger">
                <i class="bi bi-exclamation-triangle me-1"></i> Erro ao carregar pedidos
            </td></tr>`;
    });
}

function formatCurrency(value) {
    return parseFloat(value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function formatPagamento(tipo) {
    const map = {
        'PIX': '<span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-qr-code me-1"></i>PIX</span>',
        'MERCADO_PAGO': '<span class="badge bg-info bg-opacity-10 text-info"><i class="bi bi-credit-card me-1"></i>Mercado Pago</span>',
        'A_COMBINAR': '<span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-chat-dots me-1"></i>A combinar</span>'
    };
    return map[tipo] || '<span class="text-muted">-</span>';
}

function getStatusBadgeClass(status) {
    const classes = {
        'PENDENTE': 'bg-warning text-dark',
        'CONFIRMADO': 'bg-info',
        'ENVIADO': 'bg-primary',
        'ENTREGUE': 'bg-success',
        'CANCELADO': 'bg-danger'
    };
    return classes[status] || 'bg-secondary';
}

function getStatusText(status) {
    const texts = {
        'PENDENTE': 'Pendente',
        'CONFIRMADO': 'Confirmado',
        'ENVIADO': 'Enviado',
        'ENTREGUE': 'Entregue',
        'CANCELADO': 'Cancelado'
    };
    return texts[status] || status;
}
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
