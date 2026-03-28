<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();

// Get filter parameter
$roleFilter = $_GET['role'] ?? '';

// Build query
$query = "
    SELECT u.id, u.nome, u.email, u.role, u.created_at,
           l.nome as loja_nome
    FROM users u
    LEFT JOIN lojas l ON u.loja_id = l.id
    WHERE 1=1
";

$params = [];

if (!empty($roleFilter)) {
    $query .= " AND u.role = ?";
    $params[] = $roleFilter;
}

$query .= " ORDER BY u.created_at DESC";

$usersStmt = $db->prepare($query);
$usersStmt->execute($params);
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique roles for filter
$rolesStmt = $db->prepare("SELECT DISTINCT role FROM users ORDER BY role");
$rolesStmt->execute();
$roles = $rolesStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Usuários';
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
            <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/usuarios">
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
    <h1 class="mb-4">Usuários</h1>

    <!-- Filter Tabs -->
    <div class="mb-3">
        <a href="<?php echo SITE_URL; ?>/admin/usuarios" class="btn <?php echo empty($roleFilter) ? 'btn-primary' : 'btn-outline-primary'; ?> btn-sm">
            Todos
        </a>
        <?php foreach ($roles as $role): ?>
            <a href="<?php echo SITE_URL; ?>/admin/usuarios?role=<?php echo urlencode($role); ?>"
               class="btn <?php echo $roleFilter === $role ? 'btn-primary' : 'btn-outline-primary'; ?> btn-sm">
                <?php echo e($role); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Loja</th>
                        <th>Criado em</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo e($user['nome']); ?></td>
                            <td><?php echo e($user['email']); ?></td>
                            <td>
                                <?php
                                $badgeClass = match($user['role']) {
                                    'ADMIN' => 'bg-danger',
                                    'LOJA_ADMIN' => 'bg-warning',
                                    'CLIENT' => 'bg-info',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php echo e($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo e($user['loja_nome'] ?? '-'); ?></td>
                            <td><?php echo formatDate($user['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
