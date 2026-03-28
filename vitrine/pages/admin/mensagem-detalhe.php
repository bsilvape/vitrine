<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('ADMIN');

$db = getDB();
$adminId = $_SESSION['user_id'];
$messageId = (int)($_GET['id'] ?? 0);

if ($messageId === 0) {
    redirect('/admin/mensagens');
}

// POST: Mark as read or send reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();

    if ($_POST['action'] === 'mark_read') {
        $stmt = $db->prepare("UPDATE mensagens SET lida = 1 WHERE id = ?");
        $stmt->execute([$messageId]);
        setFlash('success', 'Mensagem marcada como lida!');
        redirect('/admin/mensagem-detalhe?id=' . $messageId);
    }

    if ($_POST['action'] === 'reply') {
        $conteudo = trim($_POST['conteudo'] ?? '');

        if (empty($conteudo)) {
            setFlash('error', 'Conteúdo da resposta é obrigatório!');
            redirect('/admin/mensagem-detalhe?id=' . $messageId);
        }

        // Get original message to reply to the sender
        $origStmt = $db->prepare("SELECT remetente_id, loja_id, assunto FROM mensagens WHERE id = ?");
        $origStmt->execute([$messageId]);
        $original = $origStmt->fetch(PDO::FETCH_ASSOC);

        if (!$original) {
            setFlash('error', 'Mensagem original não encontrada!');
            redirect('/admin/mensagens');
        }

        $replyAssunto = strpos($original['assunto'], 'Re:') === 0 ? $original['assunto'] : 'Re: ' . $original['assunto'];

        $stmt = $db->prepare("
            INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at)
            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$adminId, $original['remetente_id'], $original['loja_id'], $replyAssunto, $conteudo]);

        setFlash('success', 'Resposta enviada com sucesso!');
        redirect('/admin/mensagem-detalhe?id=' . $messageId);
    }
}

// Get message
$messageStmt = $db->prepare("
    SELECT m.id, m.remetente_id, m.destinatario_id, m.assunto, m.conteudo, m.lida, m.created_at,
           r.nome as remetente_nome, d.nome as destinatario_nome, l.nome as loja_nome
    FROM mensagens m
    JOIN users r ON m.remetente_id = r.id
    JOIN users d ON m.destinatario_id = d.id
    LEFT JOIN lojas l ON m.loja_id = l.id
    WHERE m.id = ?
");
$messageStmt->execute([$messageId]);
$message = $messageStmt->fetch(PDO::FETCH_ASSOC);

if (!$message) {
    redirect('/admin/mensagens');
}

// Mark as read if admin is viewing it
if ($message['destinatario_id'] == $adminId && !$message['lida']) {
    $markStmt = $db->prepare("UPDATE mensagens SET lida = 1 WHERE id = ?");
    $markStmt->execute([$messageId]);
    $message['lida'] = 1;
}

$pageTitle = $message['assunto'];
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
    <a href="<?php echo SITE_URL; ?>/admin/mensagens" class="btn btn-secondary mb-3">
        <i class="bi bi-arrow-left"></i> Voltar
    </a>

    <div class="card mb-3">
        <div class="card-header bg-light">
            <div class="row">
                <div class="col-md-8">
                    <h5 class="mb-0"><?php echo e($message['assunto']); ?></h5>
                    <small class="text-muted">
                        De: <?php echo e($message['remetente_nome']); ?> |
                        Para: <?php echo e($message['destinatario_nome']); ?> |
                        Loja: <?php echo e($message['loja_nome'] ?? '-'); ?>
                    </small>
                </div>
                <div class="col-md-4 text-end">
                    <small class="text-muted"><?php echo formatDateTime($message['created_at']); ?></small>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="message-content mb-4" style="border: 1px solid #dee2e6; padding: 15px; border-radius: 4px; background-color: #f8f9fa;">
                <?php echo nl2br(e($message['conteudo'])); ?>
            </div>
        </div>
    </div>

    <!-- Reply Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Responder</h5>
        </div>
        <form method="POST" class="card-body">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="reply">

            <div class="mb-3">
                <label class="form-label">Sua Resposta</label>
                <textarea name="conteudo" class="form-control" rows="5" required></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send"></i> Enviar Resposta
                </button>
                <a href="<?php echo SITE_URL; ?>/admin/mensagens" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
