<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();

// POST: Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_categoria') {
    verifyCsrf();

    $nome = trim($_POST['nome'] ?? '');
    $icone = trim($_POST['icone'] ?? '');

    if (empty($nome)) {
        setFlash('error', 'Nome é obrigatório!');
        redirect('/admin/categorias');
    }

    $stmt = $db->prepare("INSERT INTO categorias (nome, icone) VALUES (?, ?)");
    $stmt->execute([$nome, $icone]);

    setFlash('success', 'Categoria criada com sucesso!');
    redirect('/admin/categorias');
}

// POST: Edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_categoria') {
    verifyCsrf();

    $id = (int)$_POST['categoria_id'];
    $nome = trim($_POST['nome'] ?? '');
    $icone = trim($_POST['icone'] ?? '');

    if (empty($nome)) {
        setFlash('error', 'Nome é obrigatório!');
        redirect('/admin/categorias');
    }

    $stmt = $db->prepare("UPDATE categorias SET nome = ?, icone = ? WHERE id = ?");
    $stmt->execute([$nome, $icone, $id]);

    setFlash('success', 'Categoria atualizada com sucesso!');
    redirect('/admin/categorias');
}

// POST: Delete category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_categoria') {
    verifyCsrf();

    $id = (int)$_POST['categoria_id'];

    $stmt = $db->prepare("DELETE FROM categorias WHERE id = ?");
    $stmt->execute([$id]);

    setFlash('success', 'Categoria deletada com sucesso!');
    redirect('/admin/categorias');
}

// Get all categories with product count
$categoriasStmt = $db->prepare("
    SELECT c.id, c.nome, c.icone,
           COUNT(p.id) as total_produtos
    FROM categorias c
    LEFT JOIN produtos p ON c.id = p.categoria_id
    GROUP BY c.id
    ORDER BY c.nome ASC
");
$categoriasStmt->execute();
$categorias = $categoriasStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Categorias';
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
            <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/categorias">
                <i class="bi bi-tags"></i> Categorias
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
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/configuracoes">
                <i class="bi bi-gear"></i> Config
            </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Categorias</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoriaModal">
            <i class="bi bi-plus-circle"></i> Nova Categoria
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ícone</th>
                        <th>Nome</th>
                        <th>Produtos</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                        <tr>
                            <td>
                                <?php if ($cat['icone']): ?>
                                    <i class="<?php echo e($cat['icone']); ?>" style="font-size: 1.5rem;"></i>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($cat['nome']); ?></td>
                            <td><?php echo $cat['total_produtos']; ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#editCategoriaModal"
                                    onclick="editCategoria(<?php echo $cat['id']; ?>, '<?php echo e($cat['nome']); ?>', '<?php echo e($cat['icone']); ?>')">
                                    <i class="bi bi-pencil"></i> Editar
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza?')">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_categoria">
                                    <input type="hidden" name="categoria_id" value="<?php echo $cat['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i> Deletar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Nova Categoria -->
<div class="modal fade" id="addCategoriaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nova Categoria</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_categoria">

                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Classe Ícone Bootstrap</label>
                        <input type="text" name="icone" class="form-control" placeholder="ex: bi bi-shopping-bag">
                        <small class="text-muted">Veja <a href="https://icons.getbootstrap.com/" target="_blank">Bootstrap Icons</a></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Criar Categoria</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Categoria -->
<div class="modal fade" id="editCategoriaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Categoria</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="edit_categoria">
                    <input type="hidden" name="categoria_id" id="editCategoriaId">

                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome" id="editCategoriaNome" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Classe Ícone Bootstrap</label>
                        <input type="text" name="icone" id="editCategoriaIcone" class="form-control" placeholder="ex: bi bi-shopping-bag">
                        <small class="text-muted">Veja <a href="https://icons.getbootstrap.com/" target="_blank">Bootstrap Icons</a></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Atualizar Categoria</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategoria(id, nome, icone) {
    document.getElementById('editCategoriaId').value = id;
    document.getElementById('editCategoriaNome').value = nome;
    document.getElementById('editCategoriaIcone').value = icone;
}
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
