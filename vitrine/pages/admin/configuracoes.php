<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();

// POST: Update config
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_config') {
    verifyCsrf();

    $nomePlataforma = trim($_POST['nome_plataforma'] ?? '');
    $emailContato = trim($_POST['email_contato'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $taxaComissao = (float)($_POST['taxa_comissao'] ?? 0);

    $pixTipo = trim($_POST['pix_tipo'] ?? '');
    $pixChave = trim($_POST['pix_chave'] ?? '');
    $pixNomeTitular = trim($_POST['pix_nome_titular'] ?? '');

    $mercadoPagoToken = trim($_POST['mercado_pago_token'] ?? '');
    $pagseguroEmail = trim($_POST['pagseguro_email'] ?? '');
    $pagseguroToken = trim($_POST['pagseguro_token'] ?? '');

    $aceitaPix = isset($_POST['aceita_pix']) ? 1 : 0;
    $aceitaCartao = isset($_POST['aceita_cartao']) ? 1 : 0;
    $aceitaBoleto = isset($_POST['aceita_boleto']) ? 1 : 0;

    // Get or create config
    $configStmt = $db->prepare("SELECT id FROM plataforma_configs LIMIT 1");
    $configStmt->execute();
    $config = $configStmt->fetch(PDO::FETCH_ASSOC);

    if ($config) {
        // Update existing
        $stmt = $db->prepare("
            UPDATE plataforma_configs SET
                nome_plataforma = ?,
                email_contato = ?,
                telefone = ?,
                taxa_comissao = ?,
                pix_tipo = ?,
                pix_chave = ?,
                pix_nome_titular = ?,
                mercado_pago_token = ?,
                pagseguro_email = ?,
                pagseguro_token = ?,
                aceita_pix = ?,
                aceita_cartao = ?,
                aceita_boleto = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $nomePlataforma, $emailContato, $telefone, $taxaComissao,
            $pixTipo, $pixChave, $pixNomeTitular,
            $mercadoPagoToken, $pagseguroEmail, $pagseguroToken,
            $aceitaPix, $aceitaCartao, $aceitaBoleto,
            $config['id']
        ]);
    } else {
        // Create new
        $stmt = $db->prepare("
            INSERT INTO plataforma_configs
            (nome_plataforma, email_contato, telefone, taxa_comissao, pix_tipo, pix_chave, pix_nome_titular,
             mercado_pago_token, pagseguro_email, pagseguro_token, aceita_pix, aceita_cartao, aceita_boleto)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $nomePlataforma, $emailContato, $telefone, $taxaComissao,
            $pixTipo, $pixChave, $pixNomeTitular,
            $mercadoPagoToken, $pagseguroEmail, $pagseguroToken,
            $aceitaPix, $aceitaCartao, $aceitaBoleto
        ]);
    }

    setFlash('success', 'Configurações atualizadas com sucesso!');
    redirect('/admin/configuracoes');
}

// Get current config
$configStmt = $db->prepare("SELECT * FROM plataforma_configs LIMIT 1");
$configStmt->execute();
$config = $configStmt->fetch(PDO::FETCH_ASSOC);

if (!$config) {
    $config = [
        'nome_plataforma' => '',
        'email_contato' => '',
        'telefone' => '',
        'taxa_comissao' => 0,
        'pix_tipo' => '',
        'pix_chave' => '',
        'pix_nome_titular' => '',
        'mercado_pago_token' => '',
        'pagseguro_email' => '',
        'pagseguro_token' => '',
        'aceita_pix' => 0,
        'aceita_cartao' => 0,
        'aceita_boleto' => 0
    ];
}

$pageTitle = 'Configurações';
include __DIR__ . '/../../templates/header.php';
?>

<!-- Admin Nav Bar -->
<div class="admin-nav bg-white border-bottom mb-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold me-3" style="color: var(--navbar-bg); font-size: 1.1rem;"><i class="bi bi-speedometer2 me-1" style="color: var(--accent-color)"></i> Admin</span>
            <div class="nav nav-pills gap-1">
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/dashboard">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/lojas">
                <i class="bi bi-shop"></i> Lojas
            </a>
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/financeiro">
                <i class="bi bi-cash-coin"></i> Financeiro
            </a>
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/mensagens">
                <i class="bi bi-chat-dots"></i> Mensagens
            </a>
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/usuarios">
                <i class="bi bi-people"></i> Usuários
            </a>
            <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/configuracoes">
                <i class="bi bi-gear"></i> Config
            </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <h1 class="mb-4">Configurações da Plataforma</h1>

    <form method="POST" class="needs-validation" novalidate>
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="update_config">

        <!-- Basic Settings -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Informações Gerais</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nome da Plataforma</label>
                        <input type="text" name="nome_plataforma" class="form-control" value="<?php echo e($config['nome_plataforma']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email de Contato</label>
                        <input type="email" name="email_contato" class="form-control" value="<?php echo e($config['email_contato']); ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Telefone</label>
                        <input type="text" name="telefone" class="form-control" value="<?php echo e($config['telefone']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Taxa de Comissão (%)</label>
                        <input type="number" name="taxa_comissao" class="form-control" step="0.01" value="<?php echo e($config['taxa_comissao']); ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- PIX Settings -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Configurações PIX</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="aceita_pix" id="aceitaPix" <?php echo $config['aceita_pix'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="aceitaPix">
                        Aceitar Pagamentos via PIX
                    </label>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tipo de PIX</label>
                        <select name="pix_tipo" class="form-select">
                            <option value="">Selecione...</option>
                            <option value="cpf" <?php echo $config['pix_tipo'] === 'cpf' ? 'selected' : ''; ?>>CPF</option>
                            <option value="cnpj" <?php echo $config['pix_tipo'] === 'cnpj' ? 'selected' : ''; ?>>CNPJ</option>
                            <option value="telefone" <?php echo $config['pix_tipo'] === 'telefone' ? 'selected' : ''; ?>>Telefone</option>
                            <option value="email" <?php echo $config['pix_tipo'] === 'email' ? 'selected' : ''; ?>>Email</option>
                            <option value="random" <?php echo $config['pix_tipo'] === 'random' ? 'selected' : ''; ?>>Chave Aleatória</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Chave PIX</label>
                        <input type="text" name="pix_chave" class="form-control" value="<?php echo e($config['pix_chave']); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nome do Titular</label>
                    <input type="text" name="pix_nome_titular" class="form-control" value="<?php echo e($config['pix_nome_titular']); ?>">
                </div>
            </div>
        </div>

        <!-- Mercado Pago Settings -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Configurações Mercado Pago</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="aceita_cartao" id="aceitaCartao" <?php echo $config['aceita_cartao'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="aceitaCartao">
                        Aceitar Pagamentos via Cartão (Mercado Pago)
                    </label>
                </div>

                <div class="mb-3">
                    <label class="form-label">Token de Acesso</label>
                    <input type="password" name="mercado_pago_token" class="form-control" value="<?php echo e($config['mercado_pago_token']); ?>" placeholder="Seu token do Mercado Pago">
                    <small class="text-muted">Token será mascarado por segurança</small>
                </div>
            </div>
        </div>

        <!-- PagSeguro Settings -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Configurações PagSeguro</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="aceita_boleto" id="aceitaBoleto" <?php echo $config['aceita_boleto'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="aceitaBoleto">
                        Aceitar Pagamentos via Boleto (PagSeguro)
                    </label>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="pagseguro_email" class="form-control" value="<?php echo e($config['pagseguro_email']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Token</label>
                        <input type="password" name="pagseguro_token" class="form-control" value="<?php echo e($config['pagseguro_token']); ?>" placeholder="Seu token do PagSeguro">
                        <small class="text-muted">Token será mascarado por segurança</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle"></i> Salvar Configurações
            </button>
            <a href="<?php echo SITE_URL; ?>/admin/dashboard" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Cancelar
            </a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
