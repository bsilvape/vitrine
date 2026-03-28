<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');

$db = getDB();
$user = currentUser();
$lojaId = $user['loja_id'];

// Info da loja
$lojaStmt = $db->prepare("SELECT * FROM lojas WHERE id = ?");
$lojaStmt->execute([$lojaId]);
$loja = $lojaStmt->fetch();

// Config da plataforma (PIX, Mercado Pago)
$configStmt = $db->query("SELECT * FROM plataforma_configs LIMIT 1");
$config = $configStmt ? $configStmt->fetch() : [];
if (!$config) $config = [];

// Mensagens não lidas (para badge nav)
$msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $msgStmt->fetch()['total'];

// ===== AUTO-CREATE: pagamentos_plano (caso não exista) =====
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

// ===== POST: Registrar comprovante =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'enviar_comprovante') {
        $pagId = (int)($_POST['pagamento_id'] ?? 0);
        $forma = $_POST['forma_pagamento'] ?? 'PIX';
        $referencia = trim($_POST['referencia'] ?? '');

        if ($pagId > 0 && $referencia) {
            // Verify this payment belongs to this store
            $checkStmt = $db->prepare("SELECT id FROM pagamentos_plano WHERE id = ? AND loja_id = ? AND status = 'PENDENTE'");
            $checkStmt->execute([$pagId, $lojaId]);
            if ($checkStmt->fetch()) {
                $stmt = $db->prepare("UPDATE pagamentos_plano SET forma_pagamento = ?, referencia = ?, observacao = 'Comprovante enviado pelo lojista - aguardando confirmação' WHERE id = ?");
                $stmt->execute([$forma, $referencia, $pagId]);
                setFlash('success', 'Comprovante enviado! O admin irá confirmar seu pagamento em breve.');
            } else {
                setFlash('error', 'Cobrança não encontrada ou já paga.');
            }
        } else {
            setFlash('error', 'Informe a referência/comprovante do pagamento.');
        }
        redirect('/loja-admin/financeiro');
    }
}

// ===== DADOS =====
$planoNomes = ['STARTER' => 'Starter (Grátis)', 'PROFISSIONAL' => 'Profissional', 'ENTERPRISE' => 'Enterprise'];
$planoValores = ['STARTER' => 0, 'PROFISSIONAL' => 79, 'ENTERPRISE' => 199];

$planoAtual = $loja['plano'] ?? 'STARTER';
$valorPlano = $loja['plano_valor'] ?? ($planoValores[$planoAtual] ?? 0);

// Cobranças desta loja
$cobrancasStmt = $db->prepare("
    SELECT * FROM pagamentos_plano
    WHERE loja_id = ?
    ORDER BY mes_referencia DESC, created_at DESC
");
$cobrancasStmt->execute([$lojaId]);
$cobrancas = $cobrancasStmt->fetchAll();

// Stats
$totalPago = 0;
$totalPendente = 0;
$vencidos = 0;
foreach ($cobrancas as $c) {
    if ($c['status'] === 'PAGO') $totalPago += $c['valor'];
    if ($c['status'] === 'PENDENTE') {
        $totalPendente += $c['valor'];
        if ($c['data_vencimento'] < date('Y-m-d')) $vencidos++;
    }
}

// PIX da plataforma
$pixTipo = $config['pix_tipo'] ?? '';
$pixChave = $config['pix_chave'] ?? '';
$pixNomeTitular = $config['pix_nome_titular'] ?? '';
$mercadoPagoToken = $config['mercado_pago_token'] ?? '';

$pageTitle = 'Financeiro - ' . ($loja['nome'] ?? 'Minha Loja');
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
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/pedidos"><i class="bi bi-bag-check"></i> Pedidos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/cupons"><i class="bi bi-tag"></i> Cupons</a>
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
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
    <h1 class="mb-4"><i class="bi bi-cash-coin me-2" style="color: var(--accent-color)"></i>Financeiro</h1>

    <!-- Plano Atual -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card border-0 h-100" style="background: linear-gradient(135deg, #131921, #232F3E); color: white;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 small opacity-75">Seu Plano</p>
                            <h3 class="mb-1">
                                <?php if ($planoAtual === 'STARTER'): ?>
                                    <i class="bi bi-box me-1"></i>
                                <?php elseif ($planoAtual === 'PROFISSIONAL'): ?>
                                    <i class="bi bi-star me-1" style="color: var(--accent-color)"></i>
                                <?php else: ?>
                                    <i class="bi bi-gem me-1" style="color: var(--accent-color)"></i>
                                <?php endif; ?>
                                <?php echo e($planoNomes[$planoAtual] ?? $planoAtual); ?>
                            </h3>
                            <p class="mb-0 fs-4 fw-bold" style="color: var(--accent-color)">
                                <?php echo $valorPlano > 0 ? formatMoney($valorPlano) . '/mês' : 'Grátis'; ?>
                            </p>
                        </div>
                        <?php if ($planoAtual !== 'STARTER'): ?>
                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Ativo</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card border-0 h-100 text-white" style="background: linear-gradient(135deg, #067D62, #0AAE85);">
                <div class="card-body">
                    <p class="mb-1 small opacity-75">Total Pago</p>
                    <h3 class="mb-1"><?php echo formatMoney($totalPago); ?></h3>
                    <small class="opacity-75"><?php echo count(array_filter($cobrancas, fn($c) => $c['status'] === 'PAGO')); ?> pagamento(s) confirmado(s)</small>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card border-0 h-100 text-white" style="background: linear-gradient(135deg, <?php echo $vencidos > 0 ? '#CC0C39, #E8234A' : '#E88B00, #FF9900'; ?>);">
                <div class="card-body">
                    <p class="mb-1 small" style="<?php echo $vencidos > 0 ? 'opacity:0.75' : 'color:#131921;opacity:0.8'; ?>">
                        <?php echo $vencidos > 0 ? 'Em Atraso' : 'Pendente'; ?>
                    </p>
                    <h3 class="mb-1" style="<?php echo $vencidos === 0 ? 'color:#131921' : ''; ?>"><?php echo formatMoney($totalPendente); ?></h3>
                    <?php if ($vencidos > 0): ?>
                        <small class="opacity-75"><i class="bi bi-exclamation-triangle me-1"></i><?php echo $vencidos; ?> cobrança(s) vencida(s)</small>
                    <?php else: ?>
                        <small style="color:#131921;opacity:0.8">Nenhum atraso</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($planoAtual === 'STARTER'): ?>
        <!-- Upgrade CTA -->
        <div class="card mb-4" style="border: 2px dashed var(--accent-color); background: var(--accent-light);">
            <div class="card-body text-center py-4">
                <i class="bi bi-rocket-takeoff fs-1" style="color: var(--accent-color)"></i>
                <h4 class="mt-2">Faça Upgrade e Desbloqueie mais Recursos!</h4>
                <p class="text-muted mb-3">Seu plano atual é gratuito. Upgrades oferecem mais produtos, analytics avançado, domínio personalizado e muito mais.</p>
                <div class="d-flex justify-content-center gap-3">
                    <div class="card" style="width: 200px;">
                        <div class="card-body text-center">
                            <span class="badge bg-warning text-dark mb-2">Profissional</span>
                            <h4 class="mb-1" style="color: var(--price-color)">R$ 79<small class="fs-6">/mês</small></h4>
                            <small class="text-muted">Até 500 produtos</small>
                        </div>
                    </div>
                    <div class="card" style="width: 200px; border-color: #131921;">
                        <div class="card-body text-center">
                            <span class="badge bg-dark mb-2">Enterprise</span>
                            <h4 class="mb-1" style="color: var(--price-color)">R$ 199<small class="fs-6">/mês</small></h4>
                            <small class="text-muted">Produtos ilimitados</small>
                        </div>
                    </div>
                </div>
                <p class="mt-3 mb-0 small text-muted">Entre em contato com o suporte para fazer upgrade do seu plano.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php
    // Separar cobranças pendentes para destaque
    $pendentes = array_filter($cobrancas, fn($c) => $c['status'] === 'PENDENTE');
    ?>

    <?php if (!empty($pendentes)): ?>
    <!-- Cobranças Pendentes (destaque) -->
    <div class="card mb-4 border-warning">
        <div class="card-header bg-warning bg-opacity-10">
            <h5 class="mb-0"><i class="bi bi-exclamation-circle me-2 text-warning"></i>Cobranças Pendentes</h5>
        </div>
        <div class="card-body">
            <?php foreach ($pendentes as $pend): ?>
                <div class="border rounded p-3 mb-3 <?php echo $pend['data_vencimento'] < date('Y-m-d') ? 'border-danger bg-danger bg-opacity-10' : ''; ?>">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <small class="text-muted d-block">Mês de Referência</small>
                            <strong><?php echo date('M/Y', strtotime($pend['mes_referencia'] . '-01')); ?></strong>
                            <span class="badge <?php echo $pend['data_vencimento'] < date('Y-m-d') ? 'bg-danger' : 'bg-warning text-dark'; ?> ms-1">
                                <?php echo $pend['data_vencimento'] < date('Y-m-d') ? 'VENCIDO' : 'PENDENTE'; ?>
                            </span>
                        </div>
                        <div class="col-md-2">
                            <small class="text-muted d-block">Valor</small>
                            <strong class="fs-5" style="color: var(--price-color)"><?php echo formatMoney($pend['valor']); ?></strong>
                        </div>
                        <div class="col-md-2">
                            <small class="text-muted d-block">Vencimento</small>
                            <strong><?php echo formatDate($pend['data_vencimento']); ?></strong>
                        </div>
                        <div class="col-md-5 text-end">
                            <div class="d-flex gap-2 justify-content-end flex-wrap">
                                <?php if ($pixChave): ?>
                                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalPIX"
                                        onclick="document.getElementById('pix_pag_id').value='<?php echo $pend['id']; ?>'">
                                        <i class="bi bi-qr-code me-1"></i> Pagar com PIX
                                    </button>
                                <?php endif; ?>
                                <?php if ($mercadoPagoToken): ?>
                                    <a href="#" class="btn btn-primary btn-sm btn-mercadopago"
                                       data-pagamento-id="<?php echo $pend['id']; ?>"
                                       data-valor="<?php echo $pend['valor']; ?>"
                                       data-mes="<?php echo $pend['mes_referencia']; ?>"
                                       onclick="gerarLinkMercadoPago(this)">
                                        <i class="bi bi-credit-card me-1"></i> Mercado Pago
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalComprovante"
                                    onclick="document.getElementById('comp_pag_id').value='<?php echo $pend['id']; ?>'; document.getElementById('comp_valor').textContent='<?php echo formatMoney($pend['valor']); ?>'">
                                    <i class="bi bi-upload me-1"></i> Enviar Comprovante
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico de Pagamentos -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-clock-history me-1"></i> Histórico de Pagamentos</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Mês Ref.</th>
                        <th>Plano</th>
                        <th>Valor</th>
                        <th>Vencimento</th>
                        <th>Pagamento</th>
                        <th>Forma</th>
                        <th>Referência</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cobrancas)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">
                            <?php if ($planoAtual === 'STARTER'): ?>
                                Seu plano é gratuito — sem cobranças!
                            <?php else: ?>
                                Nenhuma cobrança registrada ainda.
                            <?php endif; ?>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($cobrancas as $cob): ?>
                            <tr class="<?php echo ($cob['status'] === 'PENDENTE' && $cob['data_vencimento'] < date('Y-m-d')) ? 'table-danger' : ''; ?>">
                                <td><strong><?php echo date('M/Y', strtotime($cob['mes_referencia'] . '-01')); ?></strong></td>
                                <td>
                                    <?php
                                    $planoBadge = ['STARTER' => 'bg-secondary', 'PROFISSIONAL' => 'bg-warning text-dark', 'ENTERPRISE' => 'bg-dark'];
                                    ?>
                                    <span class="badge <?php echo $planoBadge[$cob['plano']] ?? 'bg-secondary'; ?>"><?php echo e($cob['plano']); ?></span>
                                </td>
                                <td><strong><?php echo formatMoney($cob['valor']); ?></strong></td>
                                <td><?php echo formatDate($cob['data_vencimento']); ?></td>
                                <td><?php echo $cob['data_pagamento'] ? formatDate($cob['data_pagamento']) : '<span class="text-muted">-</span>'; ?></td>
                                <td><?php echo $cob['forma_pagamento'] ? e($cob['forma_pagamento']) : '<span class="text-muted">-</span>'; ?></td>
                                <td>
                                    <?php if ($cob['referencia']): ?>
                                        <small class="text-muted"><i class="bi bi-hash"></i><?php echo e($cob['referencia']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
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
                                    <?php if ($cob['observacao']): ?>
                                        <br><small class="text-muted"><?php echo e($cob['observacao']); ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Pagar com PIX -->
<?php if ($pixChave): ?>
<div class="modal fade" id="modalPIX" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: #067D62; color: white;">
                <h5 class="modal-title"><i class="bi bi-qr-code me-2"></i>Pagamento via PIX</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="card bg-light mb-3">
                    <div class="card-body">
                        <p class="mb-1 small text-muted">Tipo da Chave</p>
                        <strong><?php echo e(strtoupper($pixTipo ?: 'PIX')); ?></strong>
                    </div>
                </div>

                <div class="card border-success mb-3">
                    <div class="card-body">
                        <p class="mb-1 small text-muted">Chave PIX</p>
                        <h4 class="mb-0 text-break" id="pixChaveDisplay" style="color: var(--success-color); font-family: monospace;"><?php echo e($pixChave); ?></h4>
                    </div>
                </div>

                <button class="btn btn-outline-primary btn-sm mb-3" onclick="copiarPIX()">
                    <i class="bi bi-clipboard me-1"></i> Copiar Chave PIX
                </button>

                <?php if ($pixNomeTitular): ?>
                <div class="mb-3">
                    <small class="text-muted">Titular: <strong><?php echo e($pixNomeTitular); ?></strong></small>
                </div>
                <?php endif; ?>

                <hr>
                <div class="alert alert-info text-start small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Como pagar:</strong><br>
                    1. Copie a chave PIX acima<br>
                    2. Abra o app do seu banco<br>
                    3. Faça o PIX com o valor da cobrança<br>
                    4. Após pagar, clique em "Enviar Comprovante" na cobrança
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Enviar Comprovante -->
<div class="modal fade" id="modalComprovante" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="enviar_comprovante">
                <input type="hidden" name="pagamento_id" id="comp_pag_id">
                <div class="modal-header" style="background: var(--navbar-bg); color: white;">
                    <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Enviar Comprovante</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Valor da cobrança: <strong id="comp_valor"></strong></p>

                    <div class="mb-3">
                        <label class="form-label">Forma de Pagamento</label>
                        <select name="forma_pagamento" class="form-select" required>
                            <option value="PIX">PIX</option>
                            <option value="BOLETO">Boleto</option>
                            <option value="TRANSFERENCIA">Transferência Bancária</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">ID da Transação / Comprovante</label>
                        <input type="text" name="referencia" class="form-control" placeholder="Ex: E12345678, código do comprovante..." required>
                        <div class="form-text">Informe o ID da transação PIX, número do boleto ou dados do comprovante.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-accent"><i class="bi bi-send me-1"></i> Enviar Comprovante</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function copiarPIX() {
    const chave = document.getElementById('pixChaveDisplay').textContent;
    navigator.clipboard.writeText(chave).then(() => {
        const btn = event.target.closest('button');
        const original = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Copiado!';
        btn.classList.replace('btn-outline-primary', 'btn-success');
        setTimeout(() => {
            btn.innerHTML = original;
            btn.classList.replace('btn-success', 'btn-outline-primary');
        }, 2000);
    });
}

<?php if ($mercadoPagoToken): ?>
function gerarLinkMercadoPago(element) {
    event.preventDefault();
    const pagId = element.dataset.pagamentoId;
    const valor = element.dataset.valor;
    const mes = element.dataset.mes;
    const lojaNome = <?php echo json_encode($loja['nome'] ?? 'Loja'); ?>;

    element.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Gerando...';
    element.classList.add('disabled');

    fetch('<?php echo SITE_URL; ?>/api/mercadopago-checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            pagamento_id: pagId,
            valor: valor,
            descricao: 'Assinatura ' + lojaNome + ' - ' + mes,
            loja_id: <?php echo $lojaId; ?>
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.checkout_url) {
            window.open(data.checkout_url, '_blank');
        } else {
            alert(data.error || 'Erro ao gerar link de pagamento. Tente via PIX.');
        }
        element.innerHTML = '<i class="bi bi-credit-card me-1"></i> Mercado Pago';
        element.classList.remove('disabled');
    })
    .catch(() => {
        alert('Erro de conexão. Tente novamente ou pague via PIX.');
        element.innerHTML = '<i class="bi bi-credit-card me-1"></i> Mercado Pago';
        element.classList.remove('disabled');
    });
}
<?php endif; ?>
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
