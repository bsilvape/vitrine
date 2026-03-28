<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();
$adminId = $_SESSION['user_id'];

// POST: Send new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    verifyCsrf();

    $lojaId = (int)($_POST['loja_id'] ?? 0);
    $assunto = trim($_POST['assunto'] ?? '');
    $conteudo = trim($_POST['conteudo'] ?? '');

    if (empty($lojaId) || empty($assunto) || empty($conteudo)) {
        setFlash('error', 'Loja, assunto e conteúdo são obrigatórios!');
        redirect('/admin/mensagens');
    }

    // Get loja admin user
    $lojaUserStmt = $db->prepare("SELECT id FROM users WHERE loja_id = ? AND role = 'LOJA_ADMIN' LIMIT 1");
    $lojaUserStmt->execute([$lojaId]);
    $lojaUser = $lojaUserStmt->fetch(PDO::FETCH_ASSOC);

    if (!$lojaUser) {
        setFlash('error', 'Admin da loja não encontrado!');
        redirect('/admin/mensagens');
    }

    $stmt = $db->prepare("
        INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at)
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");
    $stmt->execute([$adminId, $lojaUser['id'], $lojaId, $assunto, $conteudo]);

    setFlash('success', 'Mensagem enviada com sucesso!');
    redirect('/admin/mensagens');
}

// Get messages for this admin (received or sent)
$messagesStmt = $db->prepare("
    SELECT m.id, m.remetente_id, m.destinatario_id, m.assunto, m.conteudo, m.lida, m.created_at,
           r.nome as remetente_nome, d.nome as destinatario_nome, l.nome as loja_nome
    FROM mensagens m
    JOIN users r ON m.remetente_id = r.id
    JOIN users d ON m.destinatario_id = d.id
    LEFT JOIN lojas l ON m.loja_id = l.id
    WHERE m.remetente_id = ? OR m.destinatario_id = ?
    ORDER BY m.created_at DESC
");
$messagesStmt->execute([$adminId, $adminId]);
$messages = $messagesStmt->fetchAll(PDO::FETCH_ASSOC);

// Get all lojas for select
$lojasStmt = $db->prepare("SELECT id, nome FROM lojas WHERE ativo = 1 ORDER BY nome");
$lojasStmt->execute();
$lojas = $lojasStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Mensagens';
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
            <a class="nav-link active" href="<?php echo SITE_URL; ?>/admin/mensagens">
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
        <h1>Mensagens</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
            <i class="bi bi-plus-circle"></i> Nova Mensagem
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th></th>
                        <th>De</th>
                        <th>Para</th>
                        <th>Loja</th>
                        <th>Assunto</th>
                        <th>Data</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $msg): ?>
                        <tr <?php echo !$msg['lida'] && $msg['destinatario_id'] == $adminId ? 'class="table-light fw-bold"' : ''; ?>>
                            <td>
                                <?php if (!$msg['lida'] && $msg['destinatario_id'] == $adminId): ?>
                                    <i class="bi bi-dot text-primary"></i>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($msg['remetente_nome']); ?></td>
                            <td><?php echo e($msg['destinatario_nome']); ?></td>
                            <td><?php echo e($msg['loja_nome'] ?? '-'); ?></td>
                            <td><?php echo e($msg['assunto']); ?></td>
                            <td><?php echo formatDateTime($msg['created_at']); ?></td>
                            <td>
                                <a href="<?php echo SITE_URL; ?>/admin/mensagem-detalhe?id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Send New Message -->
<div class="modal fade" id="sendMessageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nova Mensagem</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="send_message">

                    <div class="mb-3">
                        <label class="form-label">Loja</label>
                        <select name="loja_id" class="form-select" required>
                            <option value="">Selecione uma loja...</option>
                            <?php foreach ($lojas as $loja): ?>
                                <option value="<?php echo $loja['id']; ?>"><?php echo e($loja['nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Assunto</label>
                        <input type="text" name="assunto" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Mensagem</label>
                        <textarea name="conteudo" class="form-control" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar Mensagem</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
