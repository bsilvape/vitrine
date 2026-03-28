<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();

// ===== AUTO-CREATE: pagamentos_plano =====
try {
    $db->query("SELECT 1 FROM pagamentos_plano LIMIT 1");
} catch (Exception $e) {
    $db->exec("CREATE TABLE pagamentos_plano (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loja_id INT NOT NULL,
        plano VARCHAR(30) NOT NULL DEFAULT 'STARTER',
        valor DECIMAL(10,2) NOT NULL DEFAULT 0,
        forma_pagamento VARCHAR(20) DEFAULT 'PIX',
        referencia VARCHAR(100) DEFAULT NULL,
        mes_referencia VARCHAR(7) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'PENDENTE',
        data_vencimento DATE NOT NULL,
        data_pagamento DATETIME DEFAULT NULL,
        observacao TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_loja (loja_id),
        INDEX idx_status (status),
        INDEX idx_mes (mes_referencia)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// ===== AUTO-ADD: plano column to lojas =====
try {
    $db->query("SELECT plano FROM lojas LIMIT 1");
} catch (Exception $e) {
    $db->exec("ALTER TABLE lojas ADD COLUMN plano VARCHAR(30) NOT NULL DEFAULT 'STARTER'");
    $db->exec("ALTER TABLE lojas ADD COLUMN plano_valor DECIMAL(10,2) NOT NULL DEFAULT 0");
    $db->exec("ALTER TABLE lojas ADD COLUMN dia_vencimento INT NOT NULL DEFAULT 10");
}

// ===== AÇÕES POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    // Registrar pagamento manual
    if ($action === 'registrar_pagamento') {
        $lojaId = (int)($_POST['loja_id'] ?? 0);
        $valor = floatval(str_replace(['.', ','], ['', '.'], $_POST['valor'] ?? '0'));
        $forma = $_POST['forma_pagamento'] ?? 'PIX';
        $referencia = trim($_POST['referencia'] ?? '');
        $mesRef = $_POST['mes_referencia'] ?? date('Y-m');
        $obs = trim($_POST['observacao'] ?? '');

        if ($lojaId > 0 && $valor > 0) {
            // Get loja info
            $lojaStmt = $db->prepare("SELECT plano, dia_vencimento FROM lojas WHERE id = ?");
            $lojaStmt->execute([$lojaId]);
            $lojaInfo = $lojaStmt->fetch();

            $diaVenc = $lojaInfo['dia_vencimento'] ?? 10;
            $dataVenc = $mesRef . '-' . str_pad($diaVenc, 2, '0', STR_PAD_LEFT);

            $stmt = $db->prepare("INSERT INTO pagamentos_plano (loja_id, plano, valor, forma_pagamento, referencia, mes_referencia, status, data_vencimento, data_pagamento, observacao) VALUES (?, ?, ?, ?, ?, ?, 'PAGO', ?, NOW(), ?)");
            $stmt->execute([$lojaId, $lojaInfo['plano'] ?? 'STARTER', $valor, $forma, $referencia, $mesRef, $dataVenc, $obs]);
            setFlash('success', 'Pagamento registrado com sucesso!');
        } else {
            setFlash('error', 'Dados inválidos para registrar pagamento.');
        }
        redirect('/admin/financeiro');
    }

    // Gerar cobranças do mês
    if ($action === 'gerar_cobrancas') {
        $mesRef = $_POST['mes_referencia'] ?? date('Y-m');

        // Get all active paid-plan stores without a charge for this month
        $lojasStmt = $db->prepare("
            SELECT l.id, l.plano, l.plano_valor, l.dia_vencimento
            FROM lojas l
            WHERE l.ativo = 1 AND l.plano != 'STARTER' AND l.plano_valor > 0
            AND l.id NOT IN (SELECT loja_id FROM pagamentos_plano WHERE mes_referencia = ?)
        ");
        $lojasStmt->execute([$mesRef]);
        $lojasParaCobrar = $lojasStmt->fetchAll();

        $count = 0;
        foreach ($lojasParaCobrar as $loja) {
            $diaVenc = $loja['dia_vencimento'] ?? 10;
            $dataVenc = $mesRef . '-' . str_pad($diaVenc, 2, '0', STR_PAD_LEFT);

            $insStmt = $db->prepare("INSERT INTO pagamentos_plano (loja_id, plano, valor, mes_referencia, status, data_vencimento) VALUES (?, ?, ?, ?, 'PENDENTE', ?)");
            $insStmt->execute([$loja['id'], $loja['plano'], $loja['plano_valor'], $mesRef, $dataVenc]);
            $count++;
        }
        setFlash('success', $count > 0 ? "$count cobrança(s) gerada(s) para $mesRef!" : "Nenhuma cobrança nova para gerar em $mesRef.");
        redirect('/admin/financeiro');
    }

    // Marcar como pago
    if ($action === 'marcar_pago') {
        $pagId = (int)($_POST['pagamento_id'] ?? 0);
        $forma = $_POST['forma_pagamento'] ?? 'PIX';
        $referencia = trim($_POST['referencia'] ?? '');

        if ($pagId > 0) {
            $stmt = $db->prepare("UPDATE pagamentos_plano SET status = 'PAGO', data_pagamento = NOW(), forma_pagamento = ?, referencia = ? WHERE id = ?");
            $stmt->execute([$forma, $referencia, $pagId]);
            setFlash('success', 'Pagamento confirmado!');
        }
        redirect('/admin/financeiro');
    }

    // Cancelar cobrança
    if ($action === 'cancelar_cobranca') {
        $pagId = (int)($_POST['pagamento_id'] ?? 0);
        if ($pagId > 0) {
            $stmt = $db->prepare("UPDATE pagamentos_plano SET status = 'CANCELADO' WHERE id = ?");
            $stmt->execute([$pagId]);
            setFlash('success', 'Cobrança cancelada.');
        }
        redirect('/admin/financeiro');
    }

    // Alterar plano da loja
    if ($action === 'alterar_plano') {
        $lojaId = (int)($_POST['loja_id'] ?? 0);
        $plano = $_POST['plano'] ?? 'STARTER';
        $valores = ['STARTER' => 0, 'PROFISSIONAL' => 79, 'ENTERPRISE' => 199];
        $valor = $valores[$plano] ?? 0;

        if ($lojaId > 0) {
            $stmt = $db->prepare("UPDATE lojas SET plano = ?, plano_valor = ? WHERE id = ?");
            $stmt->execute([$plano, $valor, $lojaId]);
            setFlash('success', 'Plano da loja atualizado!');
        }
        redirect('/admin/financeiro');
    }
}

// ===== FILTROS =====
$filtroStatus = $_GET['status'] ?? '';
$filtroMes = $_GET['mes'] ?? date('Y-m');
$filtroBusca = trim($_GET['busca'] ?? '');

// ===== KPIs =====
// Receita esperada mensal (lojas com plano pago)
$receitaEsperada = $db->query("SELECT COALESCE(SUM(plano_valor), 0) as total FROM lojas WHERE ativo = 1 AND plano != 'STARTER'")->fetch()['total'];

// Pagamentos recebidos no mês filtrado
$recebidoStmt = $db->prepare("SELECT COALESCE(SUM(valor), 0) as total FROM pagamentos_plano WHERE mes_referencia = ? AND status = 'PAGO'");
$recebidoStmt->execute([$filtroMes]);
$recebidoMes = $recebidoStmt->fetch()['total'];

// Pendentes no mês
$pendenteStmt = $db->prepare("SELECT COALESCE(SUM(valor), 0) as total, COUNT(*) as qtd FROM pagamentos_plano WHERE mes_referencia = ? AND status = 'PENDENTE'");
$pendenteStmt->execute([$filtroMes]);
$pendenteMes = $pendenteStmt->fetch();

// Vencidos (pendentes com data_vencimento < hoje)
$vencidosStmt = $db->query("SELECT COUNT(*) as total FROM pagamentos_plano WHERE status = 'PENDENTE' AND data_vencimento < CURDATE()");
$vencidos = $vencidosStmt->fetch()['total'];

// Total lojas por plano
$lojasPorPlano = $db->query("SELECT plano, COUNT(*) as total FROM lojas WHERE ativo = 1 GROUP BY plano")->fetchAll();
$planoMap = [];
foreach ($lojasPorPlano as $lp) {
    $planoMap[$lp['plano']] = $lp['total'];
}

// ===== COBRANÇAS DO MÊS =====
$whereConditions = ["pp.mes_referencia = ?"];
$params = [$filtroMes];

if ($filtroStatus) {
    $whereConditions[] = "pp.status = ?";
    $params[] = $filtroStatus;
}
if ($filtroBusca) {
    $whereConditions[] = "(l.nome LIKE ? OR l.slug LIKE ?)";
    $params[] = "%$filtroBusca%";
    $params[] = "%$filtroBusca%";
}

$whereSQL = implode(' AND ', $whereConditions);

$cobrancasStmt = $db->prepare("
    SELECT pp.*, l.nome as loja_nome, l.slug as loja_slug, l.plano as plano_atual, l.ativo as loja_ativa
    FROM pagamentos_plano pp
    JOIN lojas l ON pp.loja_id = l.id
    WHERE $whereSQL
    ORDER BY pp.status = 'PENDENTE' DESC, pp.data_vencimento ASC
");
$cobrancasStmt->execute($params);
$cobrancas = $cobrancasStmt->fetchAll();

// ===== LOJAS COM PLANOS =====
$lojasStmt = $db->query("
    SELECT l.id, l.nome, l.slug, l.plano, l.plano_valor, l.dia_vencimento, l.ativo,
           (SELECT COUNT(*) FROM pagamentos_plano pp WHERE pp.loja_id = l.id AND pp.status = 'PAGO') as pagamentos_realizados,
           (SELECT COUNT(*) FROM pagamentos_plano pp WHERE pp.loja_id = l.id AND pp.status = 'PENDENTE' AND pp.data_vencimento < CURDATE()) as pagamentos_vencidos
    FROM lojas l
    ORDER BY l.plano_valor DESC, l.nome ASC
");
$lojas = $lojasStmt->fetchAll();

$pageTitle = 'Financeiro - Assinaturas e Pagamentos';
include __DIR__ . '/../../templates/header.php';
?>

<!-- Admin Nav Bar -->
<div class="admin-nav bg-white border-bottom mb-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold me-3" style="color: var(--navbar-bg); font-size: 1.1rem;"><i class="bi bi-speedometer2 me-1" style="color: var(--accent-color)"></i> Admin</span>
            <div class="nav nav-pills gap-1">
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/lojas"><i class="bi bi-shop"></i> Lojas</a>
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/mensagens"><i class="bi bi-chat-dots"></i> Mensagens</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/configuracoes"><i class="bi bi-gear"></i> Config</a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0"><i class="bi bi-cash-coin me-2" style="color: var(--accent-color)"></i>Financeiro</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalGerarCobrancas">
                <i class="bi bi-receipt me-1"></i> Gerar Cobranças
            </button>
            <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalRegistrarPagamento">
                <i class="bi bi-plus-circle me-1"></i> Registrar Pagamento
            </button>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #131921, #232F3E);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 small opacity-75">Receita Mensal Esperada</p>
                            <h3 class="mb-0"><?php echo formatMoney($receitaEsperada); ?></h3>
                            <small class="opacity-75"><?php echo ($planoMap['PROFISSIONAL'] ?? 0) + ($planoMap['ENTERPRISE'] ?? 0); ?> lojas com plano pago</small>
                        </div>
                        <i class="bi bi-graph-up-arrow" style="font-size: 2rem; opacity: 0.7"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #067D62, #0AAE85);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 small opacity-75">Recebido em <?php echo date('M/Y', strtotime($filtroMes . '-01')); ?></p>
                            <h3 class="mb-0"><?php echo formatMoney($recebidoMes); ?></h3>
                            <small class="opacity-75"><?php echo $receitaEsperada > 0 ? round(($recebidoMes / $receitaEsperada) * 100) : 0; ?>% da meta</small>
                        </div>
                        <i class="bi bi-check-circle" style="font-size: 2rem; opacity: 0.7"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #E88B00, #FF9900);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 small" style="color: #131921; opacity: 0.8">Pendente</p>
                            <h3 class="mb-0" style="color: #131921"><?php echo formatMoney($pendenteMes['total']); ?></h3>
                            <small style="color: #131921; opacity: 0.8"><?php echo $pendenteMes['qtd']; ?> cobrança(s)</small>
                        </div>
                        <i class="bi bi-clock-history" style="font-size: 2rem; color: #131921; opacity: 0.5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 text-white" style="background: linear-gradient(135deg, #CC0C39, #E8234A);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 small opacity-75">Vencidos</p>
                            <h3 class="mb-0"><?php echo $vencidos; ?></h3>
                            <small class="opacity-75">cobrança(s) em atraso</small>
                        </div>
                        <i class="bi bi-exclamation-triangle" style="font-size: 2rem; opacity: 0.7"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Distribuição de Planos -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:48px;height:48px;background:#EAEDED">
                        <i class="bi bi-box fs-4 text-muted"></i>
                    </div>
                    <h4 class="mb-0"><?php echo $planoMap['STARTER'] ?? 0; ?></h4>
                    <small class="text-muted">Plano Starter (Grátis)</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100" style="border-left: 3px solid var(--accent-color)">
                <div class="card-body text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:48px;height:48px;background:var(--accent-light)">
                        <i class="bi bi-star fs-4" style="color: var(--accent-color)"></i>
                    </div>
                    <h4 class="mb-0"><?php echo $planoMap['PROFISSIONAL'] ?? 0; ?></h4>
                    <small class="text-muted">Plano Profissional (R$ 79/mês)</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100" style="border-left: 3px solid #131921">
                <div class="card-body text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width:48px;height:48px;background:#131921">
                        <i class="bi bi-gem fs-4 text-white"></i>
                    </div>
                    <h4 class="mb-0"><?php echo $planoMap['ENTERPRISE'] ?? 0; ?></h4>
                    <small class="text-muted">Plano Enterprise (R$ 199/mês)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros + Cobranças do Mês -->
    <div class="card mb-4">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0"><i class="bi bi-receipt me-1"></i> Cobranças</h5>
                <form method="GET" class="d-flex gap-2 flex-wrap">
                    <input type="month" name="mes" class="form-control form-control-sm" value="<?php echo e($filtroMes); ?>" style="width:160px" onchange="this.form.submit()">
                    <select name="status" class="form-select form-select-sm" style="width:140px" onchange="this.form.submit()">
                        <option value="">Todos Status</option>
                        <option value="PENDENTE" <?php echo $filtroStatus === 'PENDENTE' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="PAGO" <?php echo $filtroStatus === 'PAGO' ? 'selected' : ''; ?>>Pago</option>
                        <option value="CANCELADO" <?php echo $filtroStatus === 'CANCELADO' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                    <input type="text" name="busca" class="form-control form-control-sm" placeholder="Buscar loja..." value="<?php echo e($filtroBusca); ?>" style="width:160px">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Loja</th>
                        <th>Plano</th>
                        <th>Valor</th>
                        <th>Vencimento</th>
                        <th>Pagamento</th>
                        <th>Forma</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cobrancas)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Nenhuma cobrança encontrada para <?php echo e($filtroMes); ?>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cobrancas as $cob): ?>
                            <tr class="<?php echo ($cob['status'] === 'PENDENTE' && $cob['data_vencimento'] < date('Y-m-d')) ? 'table-danger' : ''; ?>">
                                <td>
                                    <strong><?php echo e($cob['loja_nome']); ?></strong>
                                    <?php if (!$cob['loja_ativa']): ?><span class="badge bg-secondary">Inativa</span><?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $planoBadge = ['STARTER' => 'bg-secondary', 'PROFISSIONAL' => 'bg-warning text-dark', 'ENTERPRISE' => 'bg-dark'];
                                    ?>
                                    <span class="badge <?php echo $planoBadge[$cob['plano']] ?? 'bg-secondary'; ?>"><?php echo e($cob['plano']); ?></span>
                                </td>
                                <td><strong><?php echo formatMoney($cob['valor']); ?></strong></td>
                                <td>
                                    <?php echo formatDate($cob['data_vencimento']); ?>
                                    <?php if ($cob['status'] === 'PENDENTE' && $cob['data_vencimento'] < date('Y-m-d')): ?>
                                        <br><small class="text-danger fw-bold"><i class="bi bi-exclamation-circle"></i> Vencido</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $cob['data_pagamento'] ? formatDateTime($cob['data_pagamento']) : '<span class="text-muted">-</span>'; ?></td>
                                <td><?php echo $cob['forma_pagamento'] ? e($cob['forma_pagamento']) : '<span class="text-muted">-</span>'; ?></td>
                                <td>
                                    <?php
                                    $statusPag = [
                                        'PENDENTE' => 'bg-warning text-dark',
                                        'PAGO' => 'bg-success',
                                        'CANCELADO' => 'bg-danger'
                                    ];
                                    $statusIcons = [
                                        'PENDENTE' => 'bi-clock',
                                        'PAGO' => 'bi-check-circle',
                                        'CANCELADO' => 'bi-x-circle'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $statusPag[$cob['status']] ?? 'bg-secondary'; ?>">
                                        <i class="bi <?php echo $statusIcons[$cob['status']] ?? ''; ?> me-1"></i><?php echo e($cob['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($cob['status'] === 'PENDENTE'): ?>
                                        <button class="btn btn-sm btn-success me-1" data-bs-toggle="modal" data-bs-target="#modalConfirmarPagamento"
                                            onclick="document.getElementById('confirmar_pag_id').value='<?php echo $cob['id']; ?>'; document.getElementById('confirmar_loja_nome').textContent='<?php echo e($cob['loja_nome']); ?>'; document.getElementById('confirmar_valor').textContent='<?php echo formatMoney($cob['valor']); ?>';">
                                            <i class="bi bi-check-lg"></i> Pago
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Cancelar esta cobrança?')">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="cancelar_cobranca">
                                            <input type="hidden" name="pagamento_id" value="<?php echo $cob['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    <?php elseif ($cob['status'] === 'PAGO'): ?>
                                        <span class="text-muted small">
                                            <?php if ($cob['referencia']): ?>
                                                <i class="bi bi-hash"></i> <?php echo e($cob['referencia']); ?>
                                            <?php else: ?>
                                                Confirmado
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">Cancelado</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lojas e seus Planos -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-shop me-1"></i> Lojas e Planos</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Loja</th>
                        <th>Plano Atual</th>
                        <th>Valor/Mês</th>
                        <th>Dia Vencimento</th>
                        <th>Pagamentos</th>
                        <th>Situação</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lojas as $loja): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($loja['nome']); ?></strong>
                                <?php if (!$loja['ativo']): ?><span class="badge bg-secondary ms-1">Inativa</span><?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $planoBadge = ['STARTER' => 'bg-secondary', 'PROFISSIONAL' => 'bg-warning text-dark', 'ENTERPRISE' => 'bg-dark'];
                                ?>
                                <span class="badge <?php echo $planoBadge[$loja['plano']] ?? 'bg-secondary'; ?>"><?php echo e($loja['plano']); ?></span>
                            </td>
                            <td><?php echo $loja['plano_valor'] > 0 ? formatMoney($loja['plano_valor']) : '<span class="text-muted">Grátis</span>'; ?></td>
                            <td>Dia <?php echo $loja['dia_vencimento']; ?></td>
                            <td><span class="badge bg-light text-dark"><?php echo $loja['pagamentos_realizados']; ?> pagos</span></td>
                            <td>
                                <?php if ($loja['plano'] === 'STARTER'): ?>
                                    <span class="text-muted small">Plano gratuito</span>
                                <?php elseif ($loja['pagamentos_vencidos'] > 0): ?>
                                    <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i><?php echo $loja['pagamentos_vencidos']; ?> vencido(s)</span>
                                <?php else: ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Em dia</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAlterarPlano"
                                    onclick="document.getElementById('alterar_loja_id').value='<?php echo $loja['id']; ?>'; document.getElementById('alterar_loja_nome').textContent='<?php echo e($loja['nome']); ?>'; document.getElementById('alterar_plano_select').value='<?php echo e($loja['plano']); ?>';">
                                    <i class="bi bi-pencil"></i> Plano
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Gerar Cobranças -->
<div class="modal fade" id="modalGerarCobrancas" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="gerar_cobrancas">
                <div class="modal-header" style="background: var(--navbar-bg); color: white;">
                    <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Gerar Cobranças do Mês</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Serão geradas cobranças para todas as lojas com plano pago que ainda não possuem cobrança no mês selecionado.</p>
                    <div class="mb-3">
                        <label class="form-label">Mês de Referência</label>
                        <input type="month" name="mes_referencia" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-receipt me-1"></i> Gerar Cobranças</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Registrar Pagamento Manual -->
<div class="modal fade" id="modalRegistrarPagamento" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="registrar_pagamento">
                <div class="modal-header" style="background: var(--accent-color);">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Registrar Pagamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Loja</label>
                        <select name="loja_id" class="form-select" required>
                            <option value="">Selecione a loja...</option>
                            <?php foreach ($lojas as $loja): ?>
                                <?php if ($loja['plano'] !== 'STARTER'): ?>
                                    <option value="<?php echo $loja['id']; ?>"><?php echo e($loja['nome']); ?> (<?php echo e($loja['plano']); ?>)</option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Valor (R$)</label>
                            <input type="text" name="valor" class="form-control" placeholder="79,00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mês Referência</label>
                            <input type="month" name="mes_referencia" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Forma de Pagamento</label>
                            <select name="forma_pagamento" class="form-select">
                                <option value="PIX">PIX</option>
                                <option value="BOLETO">Boleto</option>
                                <option value="CARTAO">Cartão</option>
                                <option value="TRANSFERENCIA">Transferência</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Referência / Comprovante</label>
                            <input type="text" name="referencia" class="form-control" placeholder="ID transação, nº boleto...">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Observação</label>
                        <textarea name="observacao" class="form-control" rows="2" placeholder="Opcional..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-accent"><i class="bi bi-check-circle me-1"></i> Registrar Pagamento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Confirmar Pagamento -->
<div class="modal fade" id="modalConfirmarPagamento" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="marcar_pago">
                <input type="hidden" name="pagamento_id" id="confirmar_pag_id">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Confirmar Pagamento</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Confirmar pagamento de <strong id="confirmar_loja_nome"></strong>?</p>
                    <p class="fs-4 fw-bold text-success" id="confirmar_valor"></p>
                    <div class="mb-3">
                        <label class="form-label">Forma de Pagamento</label>
                        <select name="forma_pagamento" class="form-select">
                            <option value="PIX">PIX</option>
                            <option value="BOLETO">Boleto</option>
                            <option value="CARTAO">Cartão</option>
                            <option value="TRANSFERENCIA">Transferência</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Referência</label>
                        <input type="text" name="referencia" class="form-control" placeholder="ID transação...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Confirmar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Alterar Plano -->
<div class="modal fade" id="modalAlterarPlano" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="alterar_plano">
                <input type="hidden" name="loja_id" id="alterar_loja_id">
                <div class="modal-header" style="background: var(--navbar-bg); color: white;">
                    <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Alterar Plano</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Loja: <strong id="alterar_loja_nome"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Novo Plano</label>
                        <select name="plano" id="alterar_plano_select" class="form-select" required>
                            <option value="STARTER">Starter (Grátis)</option>
                            <option value="PROFISSIONAL">Profissional (R$ 79/mês)</option>
                            <option value="ENTERPRISE">Enterprise (R$ 199/mês)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
