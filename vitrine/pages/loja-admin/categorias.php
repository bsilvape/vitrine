<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

$db = getDB();

// POST: Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();

    if ($_POST['action'] === 'add') {
        $nome = trim($_POST['nome'] ?? '');
        $icone = trim($_POST['icone'] ?? '');

        if (!empty($nome)) {
            // Check if category already exists
            $stmt = $db->prepare("SELECT id FROM categorias WHERE nome = ?");
            $stmt->execute([$nome]);
            if (!$stmt->fetch()) {
                $stmt = $db->prepare("INSERT INTO categorias (nome, icone) VALUES (?, ?)");
                $stmt->execute([$nome, $icone]);
                setFlash('success', 'Categoria criada com sucesso!');
            } else {
                setFlash('warning', 'Esta categoria já existe.');
            }
        } else {
            setFlash('danger', 'Nome da categoria é obrigatório.');
        }
        redirect('/loja-admin/categorias');
    }
}

// Get categories with product count FOR THIS STORE
$stmt = $db->prepare("
    SELECT c.id, c.nome, c.icone,
           COUNT(p.id) as meus_produtos,
           (SELECT COUNT(*) FROM produtos WHERE categoria_id = c.id) as total_produtos
    FROM categorias c
    LEFT JOIN produtos p ON c.id = p.categoria_id AND p.loja_id = ?
    GROUP BY c.id
    ORDER BY meus_produtos DESC, c.nome ASC
");
$stmt->execute([$lojaId]);
$categorias = $stmt->fetchAll();

// Nav bar data
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

$pageTitle = 'Categorias';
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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/categorias"><i class="bi bi-tags"></i> Categorias</a>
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

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-6">
            <h1 class="h3 mb-0"><i class="bi bi-tags me-2"></i>Categorias</h1>
            <p class="text-muted mt-1 mb-0">Crie e visualize categorias para organizar seus produtos</p>
        </div>
        <div class="col-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                <i class="bi bi-plus-circle me-1"></i> Nova Categoria
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:60px">Ícone</th>
                        <th>Categoria</th>
                        <th>Meus Produtos</th>
                        <th>Total Plataforma</th>
                        <th style="width:120px">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categorias)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-tags" style="font-size:2rem"></i>
                                <p class="mt-2 mb-0">Nenhuma categoria encontrada. Crie a primeira!</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td>
                                    <?php if ($cat['icone']): ?>
                                        <i class="<?php echo e($cat['icone']); ?>" style="font-size: 1.3rem; color: var(--accent-color);"></i>
                                    <?php else: ?>
                                        <i class="bi bi-folder" style="font-size: 1.3rem; color: #CCC;"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold"><?php echo e($cat['nome']); ?></td>
                                <td>
                                    <?php if ($cat['meus_produtos'] > 0): ?>
                                        <span class="badge bg-success"><?php echo $cat['meus_produtos']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="text-muted"><?php echo $cat['total_produtos']; ?></span></td>
                                <td>
                                    <a href="<?php echo SITE_URL; ?>/loja-admin/produtos?categoria=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-box"></i> Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Nova Categoria -->
<div class="modal fade" id="modalCategoria" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-tags me-2"></i>Nova Categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome da Categoria *</label>
                        <input type="text" class="form-control" name="nome" required placeholder="Ex: Roupas Femininas">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ícone (Bootstrap Icons)</label>
                        <input type="text" class="form-control" name="icone" placeholder="Ex: bi bi-handbag">
                        <small class="text-muted">Opcional. Veja os ícones em <a href="https://icons.getbootstrap.com/" target="_blank">icons.getbootstrap.com</a></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Criar Categoria</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
