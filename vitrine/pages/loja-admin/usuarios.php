<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');

$db = getDB();
$user = currentUser();
$lojaId = $user['loja_id'];

// Info da loja
$lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$lojaStmt->execute([$lojaId]);
$loja = $lojaStmt->fetch();

// POST: Adicionar usuário à loja (LOJA_ADMIN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();

    if ($_POST['action'] === 'add_user') {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $telefone = trim($_POST['telefone'] ?? '');
        $role = $_POST['role'] ?? 'LOJA_ADMIN';

        // Só permite criar LOJA_ADMIN para sua própria loja
        if (!in_array($role, ['LOJA_ADMIN'])) {
            $role = 'LOJA_ADMIN';
        }

        if (empty($nome) || empty($email) || empty($senha)) {
            setFlash('danger', 'Nome, email e senha são obrigatórios.');
            redirect('/loja-admin/usuarios');
        }

        // Verificar se email já existe
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            setFlash('danger', 'Este email já está cadastrado.');
            redirect('/loja-admin/usuarios');
        }

        $hashedPassword = password_hash($senha, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (nome, email, password, telefone, role, loja_id, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->execute([$nome, $email, $hashedPassword, $telefone, $role, $lojaId]);

        setFlash('success', 'Usuário adicionado com sucesso!');
        redirect('/loja-admin/usuarios');
    }

    if ($_POST['action'] === 'toggle_ativo') {
        $userId = (int)$_POST['user_id'];
        // Só permite alterar usuários da própria loja (não pode desativar a si mesmo)
        if ($userId != $user['id']) {
            $stmt = $db->prepare("UPDATE users SET ativo = NOT ativo WHERE id = ? AND loja_id = ?");
            $stmt->execute([$userId, $lojaId]);
            setFlash('success', 'Status do usuário atualizado.');
        } else {
            setFlash('danger', 'Você não pode desativar sua própria conta.');
        }
        redirect('/loja-admin/usuarios');
    }
}

// Buscar usuários da loja (LOJA_ADMIN)
$usuariosStmt = $db->prepare("
    SELECT id, nome, email, telefone, role, ativo, created_at
    FROM users
    WHERE loja_id = ?
    ORDER BY created_at DESC
");
$usuariosStmt->execute([$lojaId]);
$usuarios = $usuariosStmt->fetchAll();

// Buscar clientes que compraram na loja
$clientesStmt = $db->prepare("
    SELECT u.id, u.nome, u.email, u.telefone, u.cidade, u.estado,
           COUNT(DISTINCT p.id) as total_pedidos,
           COALESCE(SUM(p.valor_total), 0) as total_gasto,
           MAX(p.created_at) as ultima_compra
    FROM users u
    JOIN pedidos p ON u.id = p.user_id AND p.loja_id = ?
    WHERE u.role = 'CLIENTE'
    GROUP BY u.id
    ORDER BY total_gasto DESC
");
$clientesStmt->execute([$lojaId]);
$clientes = $clientesStmt->fetchAll();

// Mensagens não lidas (para nav badge)
$msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $msgStmt->fetch()['total'];

$pageTitle = 'Usuários da Loja';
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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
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
    <h2 class="mb-4">Usuários da Loja</h2>

    <!-- Tabs: Equipe / Clientes -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabEquipe" type="button">
                <i class="bi bi-person-badge me-1"></i> Equipe da Loja
                <span class="badge bg-dark ms-1"><?php echo count($usuarios); ?></span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabClientes" type="button">
                <i class="bi bi-people me-1"></i> Clientes
                <span class="badge bg-dark ms-1"><?php echo count($clientes); ?></span>
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Tab: Equipe da Loja -->
        <div class="tab-pane fade show active" id="tabEquipe">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-muted mb-0">Usuários com acesso ao painel da loja</p>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-plus-circle"></i> Novo Usuário
                </button>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Status</th>
                                <th>Desde</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Nenhum usuário encontrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $u): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($u['nome']); ?></strong>
                                            <?php if ($u['id'] == $user['id']): ?>
                                                <span class="badge bg-info ms-1">Você</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?php echo e($u['email']); ?></small></td>
                                        <td><small><?php echo e($u['telefone'] ?? '-'); ?></small></td>
                                        <td>
                                            <span class="badge <?php echo $u['ativo'] ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo $u['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo formatDate($u['created_at']); ?></small></td>
                                        <td>
                                            <?php if ($u['id'] != $user['id']): ?>
                                                <form method="POST" style="display: inline;">
                                                    <?php echo csrfField(); ?>
                                                    <input type="hidden" name="action" value="toggle_ativo">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm <?php echo $u['ativo'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $u['ativo'] ? 'Desativar' : 'Ativar'; ?>">
                                                        <i class="bi bi-toggle-<?php echo $u['ativo'] ? 'on' : 'off'; ?>"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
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

        <!-- Tab: Clientes -->
        <div class="tab-pane fade" id="tabClientes">
            <p class="text-muted mb-3">Clientes que já compraram na sua loja</p>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Cidade/UF</th>
                                <th>Pedidos</th>
                                <th class="text-end">Total Gasto</th>
                                <th>Última Compra</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientes)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Nenhum cliente ainda. Os clientes aparecerão aqui quando fizerem compras na sua loja.</td></tr>
                            <?php else: ?>
                                <?php foreach ($clientes as $c): ?>
                                    <tr>
                                        <td><strong><?php echo e($c['nome']); ?></strong></td>
                                        <td><small><?php echo e($c['email']); ?></small></td>
                                        <td><small><?php echo e($c['telefone'] ?? '-'); ?></small></td>
                                        <td><small><?php echo e(($c['cidade'] ?? '') . '/' . ($c['estado'] ?? '')); ?></small></td>
                                        <td>
                                            <span class="badge bg-dark"><?php echo $c['total_pedidos']; ?></span>
                                        </td>
                                        <td class="text-end fw-bold"><?php echo formatMoney($c['total_gasto']); ?></td>
                                        <td><small><?php echo formatDate($c['ultima_compra']); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Adicionar Usuário -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Novo Usuário da Loja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_user">
                    <input type="hidden" name="role" value="LOJA_ADMIN">

                    <div class="mb-3">
                        <label class="form-label">Nome Completo</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                        <small class="text-muted">Este email será usado para login</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" name="senha" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefone</label>
                        <input type="text" name="telefone" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Criar Usuário</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
