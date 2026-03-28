<?php
$pageTitle = 'Admin Dashboard - Vitrine Online';

$db = getDB();

// ===== STATS GERAIS =====
$totalUsers = $db->query("SELECT COUNT(*) as total FROM users")->fetch()['total'];
$totalLojas = $db->query("SELECT COUNT(*) as total FROM lojas")->fetch()['total'];
$totalLojasAtivas = $db->query("SELECT COUNT(*) as total FROM lojas WHERE ativo = 1")->fetch()['total'];
$totalProdutos = $db->query("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1")->fetch()['total'];
$totalPedidos = $db->query("SELECT COUNT(*) as total FROM pedidos")->fetch()['total'];
$totalClientes = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'CLIENTE'")->fetch()['total'];

// Faturamento total (pedidos entregues)
$faturamento = $db->query("SELECT COALESCE(SUM(valor_total), 0) as total FROM pedidos WHERE status = 'ENTREGUE'")->fetch()['total'];

// Faturamento do mês
$faturamentoMes = $db->query("SELECT COALESCE(SUM(valor_total), 0) as total FROM pedidos WHERE status IN ('ENTREGUE','ENVIADO','CONFIRMADO') AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetch()['total'];

// Pedidos pendentes
$pedidosPendentes = $db->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'PENDENTE'")->fetch()['total'];

// Comissão da plataforma
$configStmt = $db->query("SELECT taxa_comissao FROM plataforma_configs LIMIT 1");
$taxaComissao = $configStmt ? ($configStmt->fetch()['taxa_comissao'] ?? 10) : 10;
$comissaoTotal = $faturamento * ($taxaComissao / 100);

// ===== TOP LOJAS POR FATURAMENTO =====
$topLojas = $db->query("
    SELECT l.id, l.nome, l.ativo,
           COUNT(DISTINCT p.id) as total_pedidos,
           COALESCE(SUM(p.valor_total), 0) as faturamento,
           COUNT(DISTINCT pr.id) as total_produtos
    FROM lojas l
    LEFT JOIN pedidos p ON l.id = p.loja_id AND p.status != 'CANCELADO'
    LEFT JOIN produtos pr ON l.id = pr.loja_id AND pr.ativo = 1
    GROUP BY l.id
    ORDER BY faturamento DESC
    LIMIT 5
")->fetchAll();

// ===== PEDIDOS POR STATUS =====
$pedidosPorStatus = $db->query("
    SELECT status, COUNT(*) as total
    FROM pedidos
    GROUP BY status
")->fetchAll();

// ===== VENDAS ÚLTIMOS 7 DIAS =====
$vendasDiarias = $db->query("
    SELECT DATE(created_at) as dia, COUNT(*) as qtd, COALESCE(SUM(valor_total), 0) as total
    FROM pedidos
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status != 'CANCELADO'
    GROUP BY DATE(created_at)
    ORDER BY dia ASC
")->fetchAll();

// ===== NOVOS CLIENTES ESTE MÊS =====
$novosClientes = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'CLIENTE' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetch()['total'];

include __DIR__ . '/../../templates/header.php';
?>

<!-- Admin Nav Bar -->
<div class="admin-nav bg-white border-bottom mb-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold me-3" style="color: var(--navbar-bg); font-size: 1.1rem;"><i class="bi bi-speedometer2 me-1" style="color: var(--accent-color)"></i> Admin</span>
            <div class="nav nav-pills gap-1">
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/lojas"><i class="bi bi-shop"></i> Lojas</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/mensagens"><i class="bi bi-chat-dots"></i> Mensagens</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/configuracoes"><i class="bi bi-gear"></i> Config</a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <h2 class="mb-4">Painel Administrativo</h2>

    <!-- KPIs Principais -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #131921, #232F3E);">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="mb-1 small" style="opacity:0.7">Faturamento Total</p>
                            <h4 class="mb-0"><?php echo formatMoney($faturamento); ?></h4>
                            <small style="color: var(--accent-color)">Comissão: <?php echo formatMoney($comissaoTotal); ?> (<?php echo $taxaComissao; ?>%)</small>
                        </div>
                        <i class="bi bi-currency-dollar" style="font-size: 2.5rem; opacity:0.2"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #FF9900, #E88B00);">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="mb-1 small" style="opacity:0.8">Faturamento Mês</p>
                            <h4 class="mb-0"><?php echo formatMoney($faturamentoMes); ?></h4>
                            <small><?php echo $pedidosPendentes; ?> pedidos pendentes</small>
                        </div>
                        <i class="bi bi-graph-up-arrow" style="font-size: 2.5rem; opacity:0.2"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #067D62, #0A9D7A);">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="mb-1 small" style="opacity:0.8">Lojas / Produtos</p>
                            <h4 class="mb-0"><?php echo $totalLojasAtivas; ?> lojas</h4>
                            <small><?php echo $totalProdutos; ?> produtos ativos</small>
                        </div>
                        <i class="bi bi-shop" style="font-size: 2.5rem; opacity:0.2"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #4A90D9, #357ABD);">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="mb-1 small" style="opacity:0.8">Usuários</p>
                            <h4 class="mb-0"><?php echo $totalUsers; ?> total</h4>
                            <small><?php echo $totalClientes; ?> clientes | <?php echo $novosClientes; ?> novos este mês</small>
                        </div>
                        <i class="bi bi-people" style="font-size: 2.5rem; opacity:0.2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Gráfico de Vendas 7 dias -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-bar-chart me-2" style="color: var(--accent-color)"></i>Vendas dos Últimos 7 Dias</h5>
                    <canvas id="vendasChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <!-- Pedidos por Status -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-pie-chart me-2" style="color: var(--accent-color)"></i>Pedidos por Status</h5>
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Top Lojas -->
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-trophy me-2" style="color: var(--accent-color)"></i>Top Lojas por Faturamento</h5>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Loja</th><th>Pedidos</th><th>Produtos</th><th class="text-end">Faturamento</th></tr></thead>
                            <tbody>
                            <?php foreach ($topLojas as $i => $loja): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-dark me-1">#<?php echo $i + 1; ?></span>
                                        <?php echo e($loja['nome']); ?>
                                        <?php if (!$loja['ativo']): ?><span class="badge bg-danger ms-1">Inativa</span><?php endif; ?>
                                    </td>
                                    <td><?php echo $loja['total_pedidos']; ?></td>
                                    <td><?php echo $loja['total_produtos']; ?></td>
                                    <td class="text-end fw-bold"><?php echo formatMoney($loja['faturamento']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Atalhos -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/admin/lojas" class="card text-center text-decoration-none py-3">
                <i class="bi bi-shop fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Lojas</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/admin/financeiro" class="card text-center text-decoration-none py-3">
                <i class="bi bi-cash-coin fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Financeiro</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/admin/mensagens" class="card text-center text-decoration-none py-3">
                <i class="bi bi-chat-dots fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Mensagens</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/admin/usuarios" class="card text-center text-decoration-none py-3">
                <i class="bi bi-people fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Usuários</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/admin/configuracoes" class="card text-center text-decoration-none py-3">
                <i class="bi bi-gear fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Config</small>
            </a>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
// Vendas últimos 7 dias
const vendasData = <?php echo json_encode(array_map(function($v) {
    return ['dia' => date('d/m', strtotime($v['dia'])), 'qtd' => (int)$v['qtd'], 'total' => (float)$v['total']];
}, $vendasDiarias)); ?>;

new Chart(document.getElementById('vendasChart'), {
    type: 'bar',
    data: {
        labels: vendasData.map(v => v.dia),
        datasets: [{
            label: 'Faturamento (R$)',
            data: vendasData.map(v => v.total),
            backgroundColor: 'rgba(255, 153, 0, 0.7)',
            borderColor: '#FF9900',
            borderWidth: 1,
            borderRadius: 6
        }, {
            label: 'Qtd Pedidos',
            data: vendasData.map(v => v.qtd),
            type: 'line',
            borderColor: '#131921',
            backgroundColor: 'rgba(19, 25, 33, 0.1)',
            yAxisID: 'y1',
            tension: 0.3,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true, position: 'left', title: { display: true, text: 'R$' }},
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Pedidos' }}
        }
    }
});

// Pedidos por Status
const statusData = <?php echo json_encode(array_map(function($s) {
    return ['status' => $s['status'], 'total' => (int)$s['total']];
}, $pedidosPorStatus)); ?>;

const statusColors = {
    'PENDENTE': '#F59E0B', 'CONFIRMADO': '#3B82F6', 'PROCESSANDO': '#8B5CF6',
    'ENVIADO': '#6B7280', 'ENTREGUE': '#10B981', 'CANCELADO': '#EF4444'
};

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusData.map(s => s.status),
        datasets: [{
            data: statusData.map(s => s.total),
            backgroundColor: statusData.map(s => statusColors[s.status] || '#999'),
            borderWidth: 2
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
});
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
