<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];
$userId = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    redirect('/loja-admin/mensagens');
}

$mensagemId = (int)$_GET['id'];

// POST handler - Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    $conteudo = trim($_POST['conteudo'] ?? '');

    if ($conteudo) {
        $db = getDB();
        // Get original message info
        $stmt = $db->prepare("SELECT remetente_id FROM mensagens WHERE id = ? AND loja_id = ?");
        $stmt->execute([$mensagemId, $lojaId]);
        $original = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($original) {
            $stmt = $db->prepare("INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
            $stmt->execute([$userId, $original['remetente_id'], $lojaId, 'Re: Nova resposta', $conteudo]);
        }
    }
    redirect('/loja-admin/mensagem-detalhe?id=' . $mensagemId);
}

// Load message
$db = getDB();
$stmt = $db->prepare("SELECT m.*, u.nome as remetente FROM mensagens m JOIN users u ON m.remetente_id = u.id WHERE m.id = ? AND m.loja_id = ?");
$stmt->execute([$mensagemId, $lojaId]);
$mensagem = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mensagem) {
    redirect('/loja-admin/mensagens');
}

// Mark as read
if (!$mensagem['lida']) {
    $stmt = $db->prepare("UPDATE mensagens SET lida = 1 WHERE id = ?");
    $stmt->execute([$mensagemId]);
}

$pageTitle = 'Mensagem';

// Nav bar data
$db = getDB();
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/mensagens">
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

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-6">
            <h1 class="h3 mb-0"><?php echo htmlspecialchars($mensagem['assunto']); ?></h1>
        </div>
        <div class="col-6 text-end">
            <a href="mensagens.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    <div class="row gap-3">
        <!-- Message -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($mensagem['remetente']); ?></h5>
                            <p class="text-muted small mb-0"><?php echo date('d/m/Y H:i', strtotime($mensagem['created_at'])); ?></p>
                        </div>
                        <span class="badge bg-info">Recebida</span>
                    </div>
                </div>
                <div class="card-body">
                    <p><?php echo nl2br(htmlspecialchars($mensagem['conteudo'])); ?></p>
                </div>
            </div>

            <!-- Reply Form -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Responder</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="reply">
                        <div class="mb-3">
                            <label for="conteudo" class="form-label">Sua Resposta *</label>
                            <textarea class="form-control" id="conteudo" name="conteudo" rows="6" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> Enviar Resposta
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Informações</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-1">De</p>
                    <p class="mb-3"><?php echo htmlspecialchars($mensagem['remetente']); ?></p>

                    <p class="text-muted small mb-1">Data</p>
                    <p class="mb-3"><?php echo date('d/m/Y H:i', strtotime($mensagem['created_at'])); ?></p>

                    <p class="text-muted small mb-1">Assunto</p>
                    <p class="mb-0"><?php echo htmlspecialchars($mensagem['assunto']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
