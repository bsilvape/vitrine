<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

$db = getDB();

// POST handler - Update store settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    $pix_tipo = trim($_POST['pix_tipo'] ?? '');
    $pix_chave = trim($_POST['pix_chave'] ?? '');
    $pix_nome_titular = trim($_POST['pix_nome_titular'] ?? '');
    $mercado_pago_token = trim($_POST['mercado_pago_token'] ?? '');
    $slug_input = trim($_POST['slug'] ?? '');

    if (empty($nome)) {
        setFlash('danger', 'O nome da loja é obrigatório.');
        redirect('/loja-admin/configuracoes');
    }

    // Sanitize slug (auto-generate from name if empty)
    if (empty($slug_input)) {
        $slug_input = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nome), '-'));
    } else {
        $slug_input = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug_input));
        $slug_input = trim($slug_input, '-');
    }
    if (!empty($slug_input)) {
        // Check uniqueness
        $chkStmt = $db->prepare("SELECT id FROM lojas WHERE slug = ? AND id != ?");
        $chkStmt->execute([$slug_input, $lojaId]);
        if ($chkStmt->fetch()) {
            setFlash('danger', 'Este slug já está em uso por outra loja. Escolha outro.');
            redirect('/loja-admin/configuracoes');
        }
    }

    // Handle logo upload
    $logo_sql = '';
    $params = [$nome, $descricao, $telefone, $email, $cep, $endereco, $bairro, $cidade, $estado, $pix_tipo, $pix_chave, $pix_nome_titular, $mercado_pago_token, $slug_input ?: null];

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/lojas/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = 'logo_' . $lojaId . '_' . time() . '.' . pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $filePath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $filePath)) {
            $logo_sql = ', logo_url = ?';
            $params[] = '/uploads/lojas/' . $fileName;
        }
    }

    // Handle banner upload
    $banner_sql = '';
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/lojas/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = 'banner_' . $lojaId . '_' . time() . '.' . pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);
        $filePath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $filePath)) {
            $banner_sql = ', banner_url = ?';
            $params[] = '/uploads/lojas/' . $fileName;
        }
    }

    $params[] = $lojaId;

    $stmt = $db->prepare("UPDATE lojas SET nome = ?, descricao = ?, telefone = ?, email = ?, cep = ?, endereco = ?, bairro = ?, cidade = ?, estado = ?, pix_tipo = ?, pix_chave = ?, pix_nome_titular = ?, mercado_pago_token = ?, slug = ? {$logo_sql} {$banner_sql} WHERE id = ?");
    $stmt->execute($params);

    setFlash('success', 'Configurações da loja atualizadas com sucesso!');
    redirect('/loja-admin/configuracoes');
}

// Load store data
$stmt = $db->prepare("SELECT * FROM lojas WHERE id = ?");
$stmt->execute([$lojaId]);
$loja = $stmt->fetch();

if (!$loja) {
    setFlash('danger', 'Loja não encontrada.');
    redirect('/');
}

// Nav bar data
$user = currentUser();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

$pageTitle = 'Configurações da Loja';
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
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/mensagens">
                    <i class="bi bi-chat-dots"></i> Mensagens
                    <?php if ($mensagensNaoLidas > 0): ?>
                        <span class="badge bg-danger"><?php echo $mensagensNaoLidas; ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/banners"><i class="bi bi-card-image"></i> Banners</a>
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/configuracoes"><i class="bi bi-gear"></i> Configurações</a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0"><i class="bi bi-gear me-2"></i>Configurações da Loja</h1>
            <p class="text-muted mt-1 mb-0">Gerencie as informações da sua loja</p>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <?php echo csrfField(); ?>

        <div class="row g-4">
            <!-- Left column: Basic info -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-shop me-2"></i>Informações da Loja</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Nome da Loja *</label>
                                <input type="text" class="form-control" name="nome" required value="<?php echo e($loja['nome']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Slug (URL)</label>
                                <input type="text" class="form-control bg-light" value="<?php echo e($loja['slug']); ?>" disabled>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Descrição</label>
                                <textarea class="form-control" name="descricao" rows="3" placeholder="Descreva sua loja..."><?php echo e($loja['descricao']); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Telefone</label>
                                <input type="tel" class="form-control" name="telefone" value="<?php echo e($loja['telefone']); ?>" placeholder="(00) 00000-0000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo e($loja['email']); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Endereço</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">CEP</label>
                                <input type="text" class="form-control" id="cep" name="cep" value="<?php echo e($loja['cep']); ?>" placeholder="00000-000">
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Endereço</label>
                                <input type="text" class="form-control" id="endereco" name="endereco" value="<?php echo e($loja['endereco']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bairro</label>
                                <input type="text" class="form-control" id="bairro" name="bairro" value="<?php echo e($loja['bairro']); ?>">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Cidade</label>
                                <input type="text" class="form-control" id="cidade" name="cidade" value="<?php echo e($loja['cidade']); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Estado</label>
                                <input type="text" class="form-control" id="estado" name="estado" maxlength="2" value="<?php echo e($loja['estado']); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment: PIX -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-wallet2 me-2"></i>Pagamento via PIX</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Tipo de Chave PIX</label>
                                <select class="form-select" name="pix_tipo">
                                    <option value="">Selecione...</option>
                                    <option value="cpf" <?php echo ($loja['pix_tipo'] ?? '') === 'cpf' ? 'selected' : ''; ?>>CPF</option>
                                    <option value="cnpj" <?php echo ($loja['pix_tipo'] ?? '') === 'cnpj' ? 'selected' : ''; ?>>CNPJ</option>
                                    <option value="email" <?php echo ($loja['pix_tipo'] ?? '') === 'email' ? 'selected' : ''; ?>>Email</option>
                                    <option value="telefone" <?php echo ($loja['pix_tipo'] ?? '') === 'telefone' ? 'selected' : ''; ?>>Telefone</option>
                                    <option value="aleatoria" <?php echo ($loja['pix_tipo'] ?? '') === 'aleatoria' ? 'selected' : ''; ?>>Chave Aleatória</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Chave PIX</label>
                                <input type="text" class="form-control" name="pix_chave" value="<?php echo e($loja['pix_chave']); ?>" placeholder="Sua chave PIX">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Nome do Titular</label>
                                <input type="text" class="form-control" name="pix_nome_titular" value="<?php echo e($loja['pix_nome_titular']); ?>" placeholder="Nome completo do titular">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment: Mercado Pago -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Mercado Pago (Cartão / Boleto)</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Com o Mercado Pago seus clientes podem pagar com cartão de crédito, débito e boleto.
                            Obtenha seu Access Token em: <a href="https://www.mercadopago.com.br/developers/panel/app" target="_blank">Painel de Desenvolvedores</a>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Access Token (Produção)</label>
                            <input type="password" class="form-control" name="mercado_pago_token"
                                   value="<?php echo e($loja['mercado_pago_token'] ?? ''); ?>"
                                   placeholder="APP_USR-xxxx...">
                            <small class="text-muted">Seu token fica seguro e nunca é exibido para clientes.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right column: Images & Actions -->
            <div class="col-lg-4">
                <!-- Logo -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-image me-2"></i>Logo da Loja</h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if ($loja['logo_url']): ?>
                            <img src="<?php echo SITE_URL . e($loja['logo_url']); ?>" alt="Logo" class="img-fluid rounded mb-3" style="max-height: 150px;">
                        <?php else: ?>
                            <div class="p-4 bg-light rounded mb-3">
                                <i class="bi bi-camera" style="font-size: 3rem; color: #CCC;"></i>
                                <p class="text-muted small mt-2 mb-0">Nenhum logo cadastrado</p>
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" name="logo" accept="image/*">
                        <small class="text-muted">PNG, JPG. Recomendado: 200x200px</small>
                    </div>
                </div>

                <!-- Banner -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-card-image me-2"></i>Banner da Loja</h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if ($loja['banner_url']): ?>
                            <img src="<?php echo SITE_URL . e($loja['banner_url']); ?>" alt="Banner" class="img-fluid rounded mb-3" style="max-height: 120px;">
                        <?php else: ?>
                            <div class="p-3 bg-light rounded mb-3">
                                <i class="bi bi-card-image" style="font-size: 2.5rem; color: #CCC;"></i>
                                <p class="text-muted small mt-2 mb-0">Nenhum banner cadastrado</p>
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control" name="banner" accept="image/*">
                        <small class="text-muted">PNG, JPG. Recomendado: 1200x300px</small>
                    </div>
                </div>

                <!-- Store URL / Slug -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0"><i class="bi bi-link-45deg me-2"></i>Link da Loja</h5>
                    </div>
                    <div class="card-body">
                        <label class="form-label fw-bold">Endereço personalizado (slug)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light" style="font-size:0.8rem;">bsoftsolucoes.com/vitrine/loja/</span>
                            <input type="text" class="form-control" name="slug" value="<?php echo e($loja['slug'] ?? ''); ?>" placeholder="minha-loja" pattern="[a-zA-Z0-9\-]+" title="Use apenas letras, números e hífens">
                        </div>
                        <small class="text-muted mt-1 d-block">Use apenas letras, números e hífens. Ex: <strong>tech-silva</strong></small>
                        <?php if (!empty($loja['slug'])): ?>
                        <div class="mt-2">
                            <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Visitar loja
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Save Button -->
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold" style="font-size: 1.05rem;">
                    <i class="bi bi-check-lg me-2"></i>Salvar Configurações
                </button>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
