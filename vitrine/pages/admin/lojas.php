<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();

// POST: Toggle loja ativo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_ativo') {
    verifyCsrf();
    $lojaId = (int)$_POST['loja_id'];

    $stmt = $db->prepare("UPDATE lojas SET ativo = NOT ativo WHERE id = ?");
    $stmt->execute([$lojaId]);

    setFlash('success', 'Loja atualizada com sucesso!');
    redirect('/admin/lojas');
}

// POST: Add new loja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_loja') {
    verifyCsrf();

    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $emailAdmin = trim($_POST['email_admin'] ?? '');
    $senhaAdmin = $_POST['senha_admin'] ?? '';

    if (empty($nome) || empty($emailAdmin) || empty($senhaAdmin)) {
        setFlash('error', 'Nome, email e senha são obrigatórios!');
        redirect('/admin/lojas');
    }

    $slug = strtolower(str_replace(' ', '-', $nome));
    $hashedPassword = password_hash($senhaAdmin, PASSWORD_BCRYPT);

    try {
        $db->beginTransaction();

        // Create loja
        $lojaStmt = $db->prepare("INSERT INTO lojas (nome, slug, descricao, ativo, created_at) VALUES (?, ?, ?, 1, NOW())");
        $lojaStmt->execute([$nome, $slug, $descricao]);
        $lojaId = $db->lastInsertId();

        // Create LOJA_ADMIN user
        $userStmt = $db->prepare("INSERT INTO users (nome, email, password, role, loja_id, ativo, created_at) VALUES (?, ?, ?, 'LOJA_ADMIN', ?, 1, NOW())");
        $userStmt->execute([$nome, $emailAdmin, $hashedPassword, $lojaId]);

        $db->commit();
        setFlash('success', 'Loja criada com sucesso!');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Erro ao criar loja: ' . $e->getMessage());
    }
    redirect('/admin/lojas');
}

// Get all lojas with product count
$lojasStmt = $db->prepare("
    SELECT l.id, l.nome, l.ativo, l.created_at,
           COUNT(p.id) as total_produtos
    FROM lojas l
    LEFT JOIN produtos p ON l.id = p.loja_id
    GROUP BY l.id
    ORDER BY l.created_at DESC
");
$lojasStmt->execute();
$lojas = $lojasStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Lojas';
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
            <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/lojas">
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
            <a class="nav-link" href="<?php echo SITE_URL; ?>/admin/configuracoes">
                <i class="bi bi-gear"></i> Config
            </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Lojas</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLojaModal">
            <i class="bi bi-plus-circle"></i> Nova Loja
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Status</th>
                        <th>Produtos</th>
                        <th>Criada em</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lojas as $loja): ?>
                        <tr>
                            <td><?php echo e($loja['nome']); ?></td>
                            <td>
                                <span class="badge <?php echo $loja['ativo'] ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $loja['ativo'] ? 'Ativa' : 'Inativa'; ?>
                                </span>
                            </td>
                            <td><?php echo $loja['total_produtos']; ?></td>
                            <td><?php echo formatDate($loja['created_at']); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="toggle_ativo">
                                    <input type="hidden" name="loja_id" value="<?php echo $loja['id']; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $loja['ativo'] ? 'btn-warning' : 'btn-success'; ?>">
                                        <i class="bi bi-toggle<?php echo $loja['ativo'] ? '-on' : '-off'; ?>"></i>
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

<!-- Modal: Add Nova Loja -->
<div class="modal fade" id="addLojaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nova Loja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_loja">

                    <div class="mb-3">
                        <label class="form-label">Nome da Loja</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descrição</label>
                        <textarea name="descricao" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email do Admin</label>
                        <input type="email" name="email_admin" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Senha do Admin</label>
                        <input type="password" name="senha_admin" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Criar Loja</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
