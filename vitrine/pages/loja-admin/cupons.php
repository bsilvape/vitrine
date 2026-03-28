<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
            $desconto_percent = floatval($_POST['desconto_percent'] ?? 0);
            $validade = $_POST['validade'] ?? null;

            if ($codigo && $desconto_percent > 0) {
                $db = getDB();
                $stmt = $db->prepare("INSERT INTO cupons (loja_id, codigo, desconto_percent, ativo, validade) VALUES (?, ?, ?, 1, ?)");
                $stmt->execute([$lojaId, $codigo, $desconto_percent, $validade]);
            }
            redirect('/loja-admin/cupons');
        } elseif ($_POST['action'] === 'toggle_ativo') {
            $cupomId = (int)$_POST['cupom_id'];
            $db = getDB();
            $stmt = $db->prepare("UPDATE cupons SET ativo = NOT ativo WHERE id = ? AND loja_id = ?");
            $stmt->execute([$cupomId, $lojaId]);
            redirect('/loja-admin/cupons');
        } elseif ($_POST['action'] === 'delete') {
            $cupomId = (int)$_POST['cupom_id'];
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM cupons WHERE id = ? AND loja_id = ?");
            $stmt->execute([$cupomId, $lojaId]);
            redirect('/loja-admin/cupons');
        }
    }
}

$pageTitle = 'Cupons';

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
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/cupons"><i class="bi bi-tag"></i> Cupons</a>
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

<div class="container-fluid py-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0">Cupons de Desconto</h1>
        </div>
    </div>

    <!-- Add Coupon Form -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-0">Novo Cupom</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="codigo" class="form-label">Código *</label>
                        <input type="text" class="form-control" id="codigo" name="codigo" placeholder="Ex: PROMO10" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="desconto_percent" class="form-label">Desconto (%) *</label>
                        <input type="number" class="form-control" id="desconto_percent" name="desconto_percent" step="0.01" min="0" max="100" placeholder="Ex: 10" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="validade" class="form-label">Validade</label>
                        <input type="date" class="form-control" id="validade" name="validade">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Adicionar Cupom
                </button>
            </form>
        </div>
    </div>

    <!-- Coupons List -->
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Desconto</th>
                        <th>Validade</th>
                        <th>Status</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody id="cuponBody">
                    <tr>
                        <td colspan="5" class="text-center py-3 text-muted">Carregando...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Exclusão</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Tem certeza que deseja excluir este cupom?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="cupom_id" id="deleteCupomId" value="">
                    <button type="submit" class="btn btn-danger">Deletar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadCupons();
});

function loadCupons() {
    fetch('../../api/loja-admin/cupons-list.php', {
        method: 'GET',
        headers: {'Content-Type': 'application/json'}
    })
    .then(response => response.json())
    .then(data => {
        const tbody = document.getElementById('cuponBody');
        tbody.innerHTML = '';

        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Nenhum cupom encontrado</td></tr>';
            return;
        }

        data.forEach(cupom => {
            const validade = cupom.validade ? new Date(cupom.validade).toLocaleDateString('pt-BR') : 'Sem prazo';
            const isValid = !cupom.validade || new Date(cupom.validade) > new Date();
            const validadeClass = isValid ? '' : ' text-danger';

            const row = `
                <tr>
                    <td><strong>${cupom.codigo}</strong></td>
                    <td>${cupom.desconto_percent}%</td>
                    <td><span class="${validadeClass}">${validade}</span></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="toggle_ativo">
                            <input type="hidden" name="cupom_id" value="${cupom.id}">
                            <button type="submit" class="btn btn-sm ${cupom.ativo ? 'btn-success' : 'btn-secondary'}">
                                ${cupom.ativo ? 'Ativo' : 'Inativo'}
                            </button>
                        </form>
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(${cupom.id})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    })
    .catch(error => console.error('Erro:', error));
}

function confirmDelete(cupomId) {
    document.getElementById('deleteCupomId').value = cupomId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
