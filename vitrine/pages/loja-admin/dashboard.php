<?php
$pageTitle = 'Minha Loja - Vitrine Online';

$db = getDB();
$user = currentUser();
$lojaId = $user['loja_id'];

// Info da loja
$lojaStmt = $db->prepare("SELECT * FROM lojas WHERE id = ?");
$lojaStmt->execute([$lojaId]);
$loja = $lojaStmt->fetch();

// ===== STATS DA LOJA =====
$totalProdutos = $db->prepare("SELECT COUNT(*) as total FROM produtos WHERE loja_id = ? AND ativo = 1");
$totalProdutos->execute([$lojaId]);
$totalProdutos = $totalProdutos->fetch()['total'];

$totalProdutosSemEstoque = $db->prepare("SELECT COUNT(*) as total FROM produtos WHERE loja_id = ? AND ativo = 1 AND estoque = 0");
$totalProdutosSemEstoque->execute([$lojaId]);
$totalProdutosSemEstoque = $totalProdutosSemEstoque->fetch()['total'];

$totalPedidos = $db->prepare("SELECT COUNT(*) as total FROM pedidos WHERE loja_id = ?");
$totalPedidos->execute([$lojaId]);
$totalPedidos = $totalPedidos->fetch()['total'];

$pedidosPendentes = $db->prepare("SELECT COUNT(*) as total FROM pedidos WHERE loja_id = ? AND status = 'PENDENTE'");
$pedidosPendentes->execute([$lojaId]);
$pedidosPendentes = $pedidosPendentes->fetch()['total'];

// Faturamento total (exceto cancelados)
$fatStmt = $db->prepare("SELECT COALESCE(SUM(valor_total), 0) as total FROM pedidos WHERE loja_id = ? AND status != 'CANCELADO'");
$fatStmt->execute([$lojaId]);
$faturamento = $fatStmt->fetch()['total'];

// Faturamento do mês
$fatMesStmt = $db->prepare("SELECT COALESCE(SUM(valor_total), 0) as total FROM pedidos WHERE loja_id = ? AND status != 'CANCELADO' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$fatMesStmt->execute([$lojaId]);
$faturamentoMes = $fatMesStmt->fetch()['total'];

// Avaliação média dos produtos
$avalStmt = $db->prepare("SELECT COALESCE(AVG(a.nota), 0) as media, COUNT(a.id) as total FROM avaliacoes a JOIN produtos p ON a.produto_id = p.id WHERE p.loja_id = ?");
$avalStmt->execute([$lojaId]);
$avaliacao = $avalStmt->fetch();

// Cupons ativos
$cuponsStmt = $db->prepare("SELECT COUNT(*) as total FROM cupons WHERE loja_id = ? AND ativo = 1 AND (validade IS NULL OR validade >= CURDATE())");
$cuponsStmt->execute([$lojaId]);
$cuponsAtivos = $cuponsStmt->fetch()['total'];

// Mensagens não lidas
$msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $msgStmt->fetch()['total'];

// ===== PEDIDOS RECENTES (últimos 8) =====
$pedidosRecentes = $db->prepare("
    SELECT p.id, p.valor_total, p.status, p.forma_pagamento, p.created_at,
           u.nome as cliente
    FROM pedidos p
    JOIN users u ON p.user_id = u.id
    WHERE p.loja_id = ?
    ORDER BY p.created_at DESC
    LIMIT 8
");
$pedidosRecentes->execute([$lojaId]);
$pedidosRecentes = $pedidosRecentes->fetchAll();

// ===== TOP PRODUTOS POR VENDAS =====
$topProdutos = $db->prepare("
    SELECT pr.id, pr.nome, pr.preco, pr.estoque, pr.imagem_url,
           COALESCE(SUM(ip.quantidade), 0) as vendidos,
           COALESCE(AVG(av.nota), 0) as media_nota
    FROM produtos pr
    LEFT JOIN item_pedidos ip ON pr.id = ip.produto_id
    LEFT JOIN avaliacoes av ON pr.id = av.produto_id
    WHERE pr.loja_id = ? AND pr.ativo = 1
    GROUP BY pr.id
    ORDER BY vendidos DESC
    LIMIT 5
");
$topProdutos->execute([$lojaId]);
$topProdutos = $topProdutos->fetchAll();

// ===== VENDAS ÚLTIMOS 7 DIAS =====
$vendasStmt = $db->prepare("
    SELECT DATE(created_at) as dia, COUNT(*) as qtd, COALESCE(SUM(valor_total), 0) as total
    FROM pedidos
    WHERE loja_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status != 'CANCELADO'
    GROUP BY DATE(created_at)
    ORDER BY dia ASC
");
$vendasStmt->execute([$lojaId]);
$vendasDiarias = $vendasStmt->fetchAll();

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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/produtos"><i class="bi bi-box"></i> Produtos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/categorias"><i class="bi bi-tags"></i> Categorias</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/pedidos"><i class="bi bi-bag-check"></i> Pedidos</a>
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

<div class="container-fluid">
    <h2 class="mb-4">Dashboard da Loja</h2>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #131921, #232F3E);">
                <div class="card-body">
                    <p class="mb-1 small" style="opacity:0.7">Faturamento Total</p>
                    <h4 class="mb-0"><?php echo formatMoney($faturamento); ?></h4>
                    <small style="color: var(--accent-color)">Este mês: <?php echo formatMoney($faturamentoMes); ?></small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #FF9900, #E88B00);">
                <div class="card-body">
                    <p class="mb-1 small" style="opacity:0.8">Pedidos</p>
                    <h4 class="mb-0"><?php echo $totalPedidos; ?> total</h4>
                    <small><?php echo $pedidosPendentes; ?> aguardando confirmação</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #067D62, #0A9D7A);">
                <div class="card-body">
                    <p class="mb-1 small" style="opacity:0.8">Produtos</p>
                    <h4 class="mb-0"><?php echo $totalProdutos; ?> ativos</h4>
                    <small>
                        <?php if ($totalProdutosSemEstoque > 0): ?>
                            <i class="bi bi-exclamation-triangle"></i> <?php echo $totalProdutosSemEstoque; ?> sem estoque
                        <?php else: ?>
                            Todos com estoque
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #4A90D9, #357ABD);">
                <div class="card-body">
                    <p class="mb-1 small" style="opacity:0.8">Avaliação</p>
                    <h4 class="mb-0">
                        <?php if ($avaliacao['total'] > 0): ?>
                            <?php echo number_format($avaliacao['media'], 1, ',', '.'); ?> <i class="bi bi-star-fill" style="color: #FFD700; font-size: 1rem;"></i>
                        <?php else: ?>
                            --
                        <?php endif; ?>
                    </h4>
                    <small><?php echo $avaliacao['total']; ?> avaliações | <?php echo $cuponsAtivos; ?> cupons ativos</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Gráfico de Vendas -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-bar-chart me-2" style="color: var(--accent-color)"></i>Vendas - Últimos 7 Dias</h5>
                    <canvas id="vendasChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Produtos -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-trophy me-2" style="color: var(--accent-color)"></i>Top Produtos</h5>
                    <?php if (empty($topProdutos)): ?>
                        <p class="text-muted">Nenhum produto cadastrado ainda.</p>
                        <a href="<?php echo SITE_URL; ?>/loja-admin/produto/novo" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus"></i> Adicionar Produto
                        </a>
                    <?php else: ?>
                        <?php foreach ($topProdutos as $i => $prod): ?>
                            <div class="d-flex align-items-center gap-2 mb-3 pb-2 <?php echo $i < count($topProdutos) - 1 ? 'border-bottom' : ''; ?>">
                                <span class="badge bg-dark">#<?php echo $i + 1; ?></span>
                                <?php if ($prod['imagem_url']): ?>
                                    <img src="<?php echo e($prod['imagem_url']); ?>" width="40" height="40" class="rounded" style="object-fit: cover;">
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <small class="d-block fw-bold" style="line-height: 1.2"><?php echo e($prod['nome']); ?></small>
                                    <small class="text-muted"><?php echo formatMoney($prod['preco']); ?> | <?php echo $prod['vendidos']; ?> vendido(s)</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Pedidos Recentes -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2" style="color: var(--accent-color)"></i>Pedidos Recentes</h5>
                <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos" class="btn btn-outline-primary btn-sm">Ver Todos</a>
            </div>
            <?php if (empty($pedidosRecentes)): ?>
                <p class="text-muted">Nenhum pedido recebido ainda.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>#</th><th>Cliente</th><th>Data</th><th>Pagamento</th><th>Status</th><th class="text-end">Valor</th></tr></thead>
                        <tbody>
                        <?php foreach ($pedidosRecentes as $ped): ?>
                            <tr>
                                <td><strong><?php echo $ped['id']; ?></strong></td>
                                <td><?php echo e($ped['cliente']); ?></td>
                                <td><small><?php echo formatDate($ped['created_at']); ?></small></td>
                                <td><small><?php echo e($ped['forma_pagamento'] ?? '-'); ?></small></td>
                                <td><?php echo statusBadge($ped['status']); ?></td>
                                <td class="text-end fw-bold"><?php echo formatMoney($ped['valor_total']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Atalhos -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja-admin/produto/novo" class="card text-center text-decoration-none py-3">
                <i class="bi bi-plus-circle fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Novo Produto</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja-admin/produtos" class="card text-center text-decoration-none py-3">
                <i class="bi bi-box fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Produtos</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja-admin/pedidos" class="card text-center text-decoration-none py-3">
                <i class="bi bi-bag-check fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Pedidos</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja-admin/cupons" class="card text-center text-decoration-none py-3">
                <i class="bi bi-tag fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Cupons</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja-admin/mensagens" class="card text-center text-decoration-none py-3">
                <i class="bi bi-chat-dots fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Mensagens</small>
            </a>
        </div>
        <div class="col-md-2 col-4">
            <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja['slug'] ?? $lojaId); ?>" class="card text-center text-decoration-none py-3" target="_blank">
                <i class="bi bi-eye fs-3" style="color: var(--accent-color)"></i>
                <small class="mt-1">Ver Loja</small>
            </a>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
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
            label: 'Pedidos',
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
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
