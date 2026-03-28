<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireLogin();
$userId = $_SESSION['user_id'];

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'remove') {
            $produtoId = (int)$_POST['produto_id'];
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM favoritos WHERE user_id = ? AND produto_id = ?");
            $stmt->execute([$userId, $produtoId]);
            redirect('/cliente/favoritos');
        }
    }
}

$pageTitle = 'Produtos Favoritos';
include __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0">
                <i class="bi bi-heart-fill text-danger"></i> Produtos Favoritos
            </h1>
        </div>
    </div>

    <div id="favoritosGrid" class="row g-3">
        <div class="col-12 text-center py-3 text-muted">Carregando...</div>
    </div>
</div>

<!-- Remove Modal -->
<div class="modal fade" id="removeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Remover dos Favoritos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Deseja remover este produto dos favoritos?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="produto_id" id="removeProdutoId" value="">
                    <button type="submit" class="btn btn-danger">Remover</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadFavoritos();
});

function loadFavoritos() {
    fetch('../../api/cliente/favoritos-list.php', {
        method: 'GET',
        headers: {'Content-Type': 'application/json'}
    })
    .then(response => response.json())
    .then(data => {
        const grid = document.getElementById('favoritosGrid');
        grid.innerHTML = '';

        if (data.length === 0) {
            grid.innerHTML = `
                <div class="col-12 text-center py-5">
                    <i class="bi bi-heart" style="font-size: 3rem; color: #ddd;"></i>
                    <p class="text-muted mt-3">Você ainda não tem produtos favoritos</p>
                    <a href="../../" class="btn btn-primary mt-2">
                        <i class="bi bi-bag-plus"></i> Começar Compras
                    </a>
                </div>
            `;
            return;
        }

        data.forEach(produto => {
            const precoDisplay = produto.preco_promocional && produto.preco_promocional < produto.preco
                ? `<del class="text-muted">R$ ${formatCurrency(produto.preco)}</del> <strong class="text-danger">R$ ${formatCurrency(produto.preco_promocional)}</strong>`
                : `<strong>R$ ${formatCurrency(produto.preco)}</strong>`;

            const imgHtml = produto.imagem_url
                ? `<img src="${produto.imagem_url}" alt="${produto.nome}" class="card-img-top" style="height: 250px; object-fit: cover;">`
                : `<div style="height: 250px; background-color: #e9ecef; display: flex; align-items: center; justify-content: center; color: #999;"><i class="bi bi-image" style="font-size: 3rem;"></i></div>`;

            const card = `
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 hover-card">
                        ${imgHtml}
                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title">${produto.nome}</h6>
                            <p class="card-text text-muted small flex-grow-1">${produto.descricao ? produto.descricao.substring(0, 60) + '...' : ''}</p>
                            <div class="mb-3">
                                ${precoDisplay}
                            </div>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addToCart(${produto.id})">
                                    <i class="bi bi-cart-plus"></i> Adicionar ao Carrinho
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmRemove(${produto.id})">
                                    <i class="bi bi-trash"></i> Remover
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            grid.innerHTML += card;
        });
    })
    .catch(error => console.error('Erro:', error));
}

function formatCurrency(value) {
    return parseFloat(value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function addToCart(produtoId) {
    alert('Adicionar ao carrinho: ' + produtoId);
}

function confirmRemove(produtoId) {
    document.getElementById('removeProdutoId').value = produtoId;
    new bootstrap.Modal(document.getElementById('removeModal')).show();
}
</script>

<style>
.hover-card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.hover-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15) !important;
}
</style>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
