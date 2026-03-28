<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];
$userId = $_SESSION['user_id'];

// POST handler - Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    $assunto = trim($_POST['assunto'] ?? '');
    $conteudo = trim($_POST['conteudo'] ?? '');
    $destinatario_id = (int)($_POST['destinatario_id'] ?? 0);

    if ($assunto && $conteudo && $destinatario_id > 0) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $destinatario_id, $lojaId, $assunto, $conteudo]);
    }
    redirect('/loja-admin/mensagens');
}

$pageTitle = 'Mensagens';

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

<div class="container-fluid py-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0">Mensagens</h1>
        </div>
    </div>

    <div class="row gap-3">
        <!-- Send Message Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Nova Mensagem</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="send">
                        <div class="mb-3">
                            <label for="destinatario_id" class="form-label">Para</label>
                            <select class="form-select" id="destinatario_id" name="destinatario_id" required>
                                <option value="">Selecione um destinatário</option>
                                <?php
                                $db = getDB();
                                $stmt = $db->query("SELECT id, nome FROM users WHERE role = 'ADMIN' ORDER BY nome");
                                while ($user = $stmt->fetch(PDO::FETCH_ASSOC)):
                                ?>
                                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['nome']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="assunto" class="form-label">Assunto *</label>
                            <input type="text" class="form-control" id="assunto" name="assunto" required>
                        </div>
                        <div class="mb-3">
                            <label for="conteudo" class="form-label">Mensagem *</label>
                            <textarea class="form-control" id="conteudo" name="conteudo" rows="6" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send"></i> Enviar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Messages List -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0">Minhas Mensagens</h5>
                </div>
                <div class="list-group list-group-flush" id="mensagensBody">
                    <div class="list-group-item text-center text-muted py-3">Carregando...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadMensagens();
});

function loadMensagens() {
    fetch('../../api/loja-admin/mensagens-list.php', {
        method: 'GET',
        headers: {'Content-Type': 'application/json'}
    })
    .then(response => response.json())
    .then(data => {
        const container = document.getElementById('mensagensBody');
        container.innerHTML = '';

        if (data.length === 0) {
            container.innerHTML = '<div class="list-group-item text-center text-muted py-3">Nenhuma mensagem</div>';
            return;
        }

        data.forEach(msg => {
            const lido = msg.lida ? '' : ' fw-bold';
            const notificacao = msg.lida ? '' : '<i class="bi bi-dot text-primary ms-2"></i>';
            const data_str = new Date(msg.created_at).toLocaleDateString('pt-BR');

            const item = `
                <a href="<?php echo SITE_URL; ?>/loja-admin/mensagem-detalhe?id=${msg.id}" class="list-group-item list-group-item-action${lido}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${msg.assunto}${notificacao}</h6>
                            <p class="mb-1 text-muted small">${msg.remetente}</p>
                            <p class="mb-0 text-muted" style="font-size: 0.85rem;">${msg.conteudo.substring(0, 60)}...</p>
                        </div>
                        <span class="text-muted small">${data_str}</span>
                    </div>
                </a>
            `;
            container.innerHTML += item;
        });
    })
    .catch(error => console.error('Erro:', error));
}
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
