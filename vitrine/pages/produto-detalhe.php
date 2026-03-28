<?php
$pageTitle = 'Produto - Vitrine Online';
include __DIR__ . '/../templates/header.php';

$db = getDB();
$produto_id = $_GET['id'] ?? null;

if (!$produto_id) {
    redirect('/produtos');
}

$stmt = $db->prepare('SELECT p.*, l.nome as loja_nome FROM produtos p JOIN lojas l ON p.loja_id = l.id WHERE p.id = ? AND p.ativo = 1');
$stmt->execute([$produto_id]);
$produto = $stmt->fetch();

if (!$produto) {
    setFlash('danger', 'Produto não encontrado.');
    redirect('/produtos');
}

// Check if user favorited this product
$favorited = false;
if (isLoggedIn()) {
    $user = currentUser();
    $stmt = $db->prepare('SELECT id FROM favoritos WHERE user_id = ? AND produto_id = ?');
    $stmt->execute([$user['id'], $produto_id]);
    $favorited = (bool)$stmt->fetch();
}

// Get ratings
$stmt = $db->prepare('SELECT AVG(nota) as media, COUNT(*) as total FROM avaliacoes WHERE produto_id = ?');
$stmt->execute([$produto_id]);
$avaliacao = $stmt->fetch();
?>

<div class="row g-4 mb-5">
    <div class="col-md-6">
        <?php if ($produto['imagem_url']): ?>
            <img src="<?php echo e($produto['imagem_url']); ?>" class="img-fluid rounded" alt="<?php echo e($produto['nome']); ?>" style="width: 100%; height: auto;">
        <?php else: ?>
            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 400px;">
                <i class="bi bi-image" style="font-size: 4rem; color: #ccc;"></i>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-6">
        <small class="text-muted d-block mb-2"><?php echo e($produto['loja_nome']); ?></small>
        <h1 class="mb-3"><?php echo e($produto['nome']); ?></h1>

        <div class="mb-3">
            <?php if ($avaliacao['total'] > 0): ?>
                <div class="d-flex align-items-center gap-2">
                    <div class="text-warning">
                        <?php for ($i = 0; $i < round($avaliacao['media']); $i++): ?>
                            <i class="bi bi-star-fill"></i>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted"><?php echo number_format($avaliacao['media'], 1); ?> (<?php echo $avaliacao['total']; ?> avaliações)</small>
                </div>
            <?php endif; ?>
        </div>

        <div class="mb-4">
            <?php if ($produto['preco_promocional']): ?>
                <div style="font-size: 0.95rem; color: #999; text-decoration: line-through;">
                    <?php echo formatMoney($produto['preco']); ?>
                </div>
                <div style="font-size: 2rem; font-weight: 700; color: #4F46E5; margin-bottom: 0.5rem;">
                    <?php echo formatMoney($produto['preco_promocional']); ?>
                </div>
                <span class="badge bg-success">Oferta!</span>
            <?php else: ?>
                <div style="font-size: 2rem; font-weight: 700; color: #4F46E5;">
                    <?php echo formatMoney($produto['preco']); ?>
                </div>
            <?php endif; ?>
        </div>

        <p class="text-muted mb-4"><?php echo nl2br(e($produto['descricao'])); ?></p>

        <div class="alert alert-info mb-4">
            <i class="bi bi-box"></i> Estoque: <strong><?php echo $produto['estoque']; ?> unidades</strong>
        </div>

        <?php if ($produto['estoque'] > 0): ?>
            <form method="POST" action="<?php echo SITE_URL; ?>/carrinho/adicionar">
                <?php echo csrfField(); ?>
                <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Quantidade</label>
                    <input type="number" class="form-control" name="quantidade" value="1" min="1" max="<?php echo $produto['estoque']; ?>">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                        <i class="bi bi-cart-plus"></i> Adicionar ao Carrinho
                    </button>
                    <?php if (isLoggedIn()): ?>
                        <form method="POST" action="<?php echo SITE_URL; ?>/favorito/toggle" class="d-inline">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-heart<?php echo $favorited ? '-fill' : ''; ?>"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> Este produto está fora de estoque.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
