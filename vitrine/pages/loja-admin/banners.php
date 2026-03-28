<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

$db = getDB();

// Auto-create banners table if not exists
try {
    $db->query("SELECT 1 FROM banners LIMIT 1");
} catch (Exception $e) {
    $db->exec("CREATE TABLE IF NOT EXISTS banners (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        loja_id INT UNSIGNED NOT NULL,
        titulo VARCHAR(200) DEFAULT NULL,
        imagem_url VARCHAR(500) NOT NULL,
        link_url VARCHAR(500) DEFAULT NULL,
        ordem INT NOT NULL DEFAULT 0,
        ativo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_banners_loja (loja_id),
        INDEX idx_banners_ativo (ativo),
        CONSTRAINT fk_banners_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();

    if ($_POST['action'] === 'add') {
        $titulo = trim($_POST['titulo'] ?? '');
        $link_url = trim($_POST['link_url'] ?? '');
        $ordem = (int)($_POST['ordem'] ?? 0);

        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/banners/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $fileName = 'banner_' . $lojaId . '_' . time() . '.' . $ext;
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $filePath)) {
                $imagem_url = '/uploads/banners/' . $fileName;
                $stmt = $db->prepare("INSERT INTO banners (loja_id, titulo, imagem_url, link_url, ordem, ativo) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->execute([$lojaId, $titulo, $imagem_url, $link_url, $ordem]);
                setFlash('success', 'Banner adicionado com sucesso!');
            } else {
                setFlash('danger', 'Erro ao fazer upload da imagem.');
            }
        } else {
            setFlash('danger', 'Selecione uma imagem para o banner.');
        }
        redirect('/loja-admin/banners');

    } elseif ($_POST['action'] === 'toggle') {
        $bannerId = (int)$_POST['banner_id'];
        $stmt = $db->prepare("UPDATE banners SET ativo = NOT ativo WHERE id = ? AND loja_id = ?");
        $stmt->execute([$bannerId, $lojaId]);
        redirect('/loja-admin/banners');

    } elseif ($_POST['action'] === 'delete') {
        $bannerId = (int)$_POST['banner_id'];
        // Get image to delete file
        $stmt = $db->prepare("SELECT imagem_url FROM banners WHERE id = ? AND loja_id = ?");
        $stmt->execute([$bannerId, $lojaId]);
        $banner = $stmt->fetch();
        if ($banner && $banner['imagem_url'] && strpos($banner['imagem_url'], '/uploads/') === 0) {
            $file = __DIR__ . '/../../' . $banner['imagem_url'];
            if (file_exists($file)) unlink($file);
        }
        $stmt = $db->prepare("DELETE FROM banners WHERE id = ? AND loja_id = ?");
        $stmt->execute([$bannerId, $lojaId]);
        setFlash('success', 'Banner removido.');
        redirect('/loja-admin/banners');

    } elseif ($_POST['action'] === 'reorder') {
        $orders = $_POST['orders'] ?? [];
        foreach ($orders as $id => $ord) {
            $stmt = $db->prepare("UPDATE banners SET ordem = ? WHERE id = ? AND loja_id = ?");
            $stmt->execute([(int)$ord, (int)$id, $lojaId]);
        }
        setFlash('success', 'Ordem atualizada!');
        redirect('/loja-admin/banners');
    }
}

// Load banners
$stmt = $db->prepare("SELECT * FROM banners WHERE loja_id = ? ORDER BY ordem ASC, id ASC");
$stmt->execute([$lojaId]);
$banners = $stmt->fetchAll();

// Nav bar data
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

$pageTitle = 'Banners Promocionais';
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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/banners"><i class="bi bi-card-image"></i> Banners</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/configuracoes"><i class="bi bi-gear"></i> Configurações</a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-6">
            <h1 class="h3 mb-0"><i class="bi bi-card-image me-2"></i>Banners Promocionais</h1>
            <p class="text-muted mt-1 mb-0">Gerencie os banners da vitrine da sua loja</p>
        </div>
        <div class="col-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBanner">
                <i class="bi bi-plus-circle me-1"></i> Novo Banner
            </button>
        </div>
    </div>

    <!-- Current Banners -->
    <?php if (empty($banners)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-card-image" style="font-size: 4rem; color: #CCC;"></i>
                <h5 class="mt-3 text-muted">Nenhum banner cadastrado</h5>
                <p class="text-muted">Adicione banners promocionais para destacar ofertas na sua loja.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBanner">
                    <i class="bi bi-plus-circle me-1"></i> Criar Primeiro Banner
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($banners as $banner): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm <?php echo !$banner['ativo'] ? 'opacity-50' : ''; ?>">
                        <div class="row g-0 align-items-center">
                            <div class="col-md-8">
                                <img src="<?php echo e($banner['imagem_url']); ?>"
                                     alt="<?php echo e($banner['titulo']); ?>"
                                     class="img-fluid rounded-start"
                                     style="width:100%; height:180px; object-fit:cover;">
                            </div>
                            <div class="col-md-4">
                                <div class="card-body">
                                    <h5 class="card-title mb-1"><?php echo e($banner['titulo'] ?: 'Sem título'); ?></h5>
                                    <p class="text-muted small mb-2">Ordem: <?php echo $banner['ordem']; ?></p>

                                    <?php if ($banner['ativo']): ?>
                                        <span class="badge bg-success mb-3">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary mb-3">Inativo</span>
                                    <?php endif; ?>

                                    <?php if ($banner['link_url']): ?>
                                        <p class="small text-muted mb-2"><i class="bi bi-link-45deg"></i> <?php echo e(substr($banner['link_url'], 0, 40)); ?></p>
                                    <?php endif; ?>

                                    <div class="d-flex gap-2">
                                        <form method="POST">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="banner_id" value="<?php echo $banner['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?php echo $banner['ativo'] ? 'Desativar' : 'Ativar'; ?>">
                                                <i class="bi bi-<?php echo $banner['ativo'] ? 'eye-slash' : 'eye'; ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Remover este banner?')">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="banner_id" value="<?php echo $banner['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add Banner -->
<div class="modal fade" id="modalBanner" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-card-image me-2"></i>Novo Banner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Imagem do Banner *</label>
                        <input type="file" class="form-control" name="imagem" accept="image/*" required>
                        <small class="text-muted">Recomendado: 1200x300px. JPG ou PNG.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Título</label>
                        <input type="text" class="form-control" name="titulo" placeholder="Ex: Promoção de Verão">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Link (opcional)</label>
                            <input type="text" class="form-control" name="link_url" placeholder="Ex: /produtos?destaque=1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ordem</label>
                            <input type="number" class="form-control" name="ordem" value="0" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Salvar Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
