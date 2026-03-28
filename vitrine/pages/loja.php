<?php
$db = getDB();
$lojaSlug = $_GET['slug'] ?? null;

if (!$lojaSlug) {
    redirect('/');
}

// Try by slug first, fallback to ID for backward compatibility
if (ctype_digit($lojaSlug)) {
    $stmt = $db->prepare('SELECT * FROM lojas WHERE id = ? AND ativo = 1');
    $stmt->execute([$lojaSlug]);
    $loja = $stmt->fetch();
    // Redirect to slug URL if found by ID
    if ($loja && !empty($loja['slug'])) {
        redirect('/loja/' . $loja['slug']);
    }
} else {
    $stmt = $db->prepare('SELECT * FROM lojas WHERE slug = ? AND ativo = 1');
    $stmt->execute([$lojaSlug]);
    $loja = $stmt->fetch();
}

if (!$loja) {
    setFlash('danger', 'Loja não encontrada.');
    redirect('/');
}

$loja_id = $loja['id'];
$loja_slug = $loja['slug'];

$pageTitle = e($loja['nome']) . ' - Vitrine Online';
include __DIR__ . '/../templates/header.php';

// Get banners
try {
    $stmt = $db->prepare('SELECT * FROM banners WHERE loja_id = ? AND ativo = 1 ORDER BY ordem ASC LIMIT 5');
    $stmt->execute([$loja_id]);
    $banners = $stmt->fetchAll();
} catch (Exception $e) {
    $banners = [];
}

// Get categories that have products in this store
$stmt = $db->prepare("
    SELECT c.id, c.nome, c.icone, COUNT(p.id) as total
    FROM categorias c
    JOIN produtos p ON c.id = p.categoria_id AND p.loja_id = ? AND p.ativo = 1
    GROUP BY c.id
    ORDER BY total DESC
");
$stmt->execute([$loja_id]);
$categorias = $stmt->fetchAll();

// Filter by category
$catFilter = (int)($_GET['categoria'] ?? 0);
$busca = trim($_GET['busca'] ?? '');

$sql = 'SELECT p.*, c.nome as categoria_nome FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.loja_id = ? AND p.ativo = 1';
$params = [$loja_id];

if ($catFilter > 0) {
    $sql .= ' AND p.categoria_id = ?';
    $params[] = $catFilter;
}
if ($busca) {
    $sql .= ' AND (p.nome LIKE ? OR p.descricao LIKE ?)';
    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
}

$sql .= ' ORDER BY p.destaque DESC, p.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll();

// Store stats
$stmt = $db->prepare("SELECT COUNT(*) FROM produtos WHERE loja_id = ? AND ativo = 1");
$stmt->execute([$loja_id]);
$totalProdutos = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT AVG(a.nota) FROM avaliacoes a JOIN produtos p ON a.produto_id = p.id WHERE p.loja_id = ?");
$stmt->execute([$loja_id]);
$mediaAvaliacao = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(DISTINCT a.id) FROM avaliacoes a JOIN produtos p ON a.produto_id = p.id WHERE p.loja_id = ?");
$stmt->execute([$loja_id]);
$totalAvaliacoes = $stmt->fetchColumn();
?>

<style>
    .store-banner-carousel .carousel-item img {
        width: 100%;
        height: 280px;
        object-fit: cover;
        border-radius: 0.75rem;
    }

    .store-header-card {
        background: #FFFFFF;
        border-radius: 0.75rem;
        border: 1px solid var(--gray-border);
        box-shadow: var(--card-shadow);
    }

    .store-logo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 3px solid var(--accent-color);
        object-fit: cover;
    }

    .store-logo-placeholder {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: var(--navbar-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-color);
        font-size: 2rem;
        font-weight: 800;
        border: 3px solid var(--accent-color);
    }

    .category-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 1rem;
        border-radius: 2rem;
        font-size: 0.85rem;
        font-weight: 500;
        border: 1px solid var(--gray-border);
        background: #FFFFFF;
        color: var(--text-dark);
        text-decoration: none;
        transition: all 0.2s;
    }

    .category-chip:hover, .category-chip.active {
        background: var(--navbar-bg);
        color: #FFFFFF;
        border-color: var(--navbar-bg);
        text-decoration: none;
    }

    .category-chip .chip-count {
        background: rgba(0,0,0,0.1);
        padding: 0.1rem 0.4rem;
        border-radius: 1rem;
        font-size: 0.75rem;
    }

    .category-chip.active .chip-count {
        background: rgba(255,255,255,0.2);
    }

    .store-search-bar {
        max-width: 350px;
    }

    .product-grid-card {
        border: 1px solid var(--gray-border);
        border-radius: 0.5rem;
        overflow: hidden;
        transition: all 0.2s;
        background: #FFFFFF;
        height: 100%;
    }

    .product-grid-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }

    .product-grid-img {
        width: 100%;
        height: 200px;
        object-fit: contain;
        padding: 1rem;
        background: #FAFAFA;
    }

    .store-info-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.8rem;
        color: var(--text-medium);
    }

    @media (max-width: 768px) {
        .store-banner-carousel .carousel-item img {
            height: 160px;
        }
    }
</style>

<!-- Banners Carousel -->
<?php if (!empty($banners)): ?>
<div class="store-banner-carousel mb-4">
    <div id="storeBannerCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach ($banners as $i => $b): ?>
                <button type="button" data-bs-target="#storeBannerCarousel" data-bs-slide-to="<?php echo $i; ?>" <?php echo $i === 0 ? 'class="active"' : ''; ?>></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($banners as $i => $banner): ?>
                <div class="carousel-item <?php echo $i === 0 ? 'active' : ''; ?>">
                    <?php if ($banner['link_url']): ?>
                        <a href="<?php echo e($banner['link_url']); ?>">
                    <?php endif; ?>
                        <img src="<?php echo e($banner['imagem_url']); ?>" alt="<?php echo e($banner['titulo']); ?>">
                    <?php if ($banner['link_url']): ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($banners) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#storeBannerCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#storeBannerCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
        <?php endif; ?>
    </div>
</div>
<?php elseif ($loja['banner_url']): ?>
<div class="mb-4">
    <img src="<?php echo SITE_URL . e($loja['banner_url']); ?>" alt="<?php echo e($loja['nome']); ?>"
         style="width:100%; height:280px; object-fit:cover; border-radius:0.75rem;">
</div>
<?php endif; ?>

<!-- Store Header -->
<div class="store-header-card p-4 mb-4">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <?php if ($loja['logo_url']): ?>
            <img src="<?php echo SITE_URL . e($loja['logo_url']); ?>" alt="Logo" class="store-logo">
        <?php else: ?>
            <div class="store-logo-placeholder">
                <?php echo strtoupper(substr($loja['nome'], 0, 1)); ?>
            </div>
        <?php endif; ?>

        <div class="flex-grow-1">
            <h1 class="h3 mb-1"><?php echo e($loja['nome']); ?></h1>
            <?php if ($loja['descricao']): ?>
                <p class="text-muted mb-2" style="font-size:0.9rem;"><?php echo e(substr($loja['descricao'], 0, 150)); ?></p>
            <?php endif; ?>
            <div class="d-flex gap-3 flex-wrap">
                <span class="store-info-badge">
                    <i class="bi bi-box-seam" style="color:var(--accent-color)"></i>
                    <?php echo $totalProdutos; ?> produtos
                </span>
                <?php if ($mediaAvaliacao): ?>
                    <span class="store-info-badge">
                        <i class="bi bi-star-fill" style="color:var(--accent-color)"></i>
                        <?php echo number_format($mediaAvaliacao, 1); ?> (<?php echo $totalAvaliacoes; ?> avaliações)
                    </span>
                <?php endif; ?>
                <?php if ($loja['cidade']): ?>
                    <span class="store-info-badge">
                        <i class="bi bi-geo-alt"></i>
                        <?php echo e($loja['cidade']); ?>/<?php echo e($loja['estado']); ?>
                    </span>
                <?php endif; ?>
                <div class="d-flex gap-1">
                    <?php if ($loja['aceita_pix']): ?><span class="badge" style="background:var(--navbar-secondary); font-size:0.7rem;">PIX</span><?php endif; ?>
                    <?php if ($loja['aceita_cartao']): ?><span class="badge bg-info" style="font-size:0.7rem;">Cartão</span><?php endif; ?>
                    <?php if ($loja['aceita_boleto']): ?><span class="badge bg-secondary" style="font-size:0.7rem;">Boleto</span><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 flex-shrink-0">
            <?php if ($loja['telefone']): ?>
                <a href="tel:<?php echo e($loja['telefone']); ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-telephone"></i> Ligar
                </a>
            <?php endif; ?>
            <?php if ($loja['email']): ?>
                <a href="mailto:<?php echo e($loja['email']); ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-envelope"></i> Email
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Categories + Search -->
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja_slug); ?>"
           class="category-chip <?php echo !$catFilter ? 'active' : ''; ?>">
            Todos <span class="chip-count"><?php echo $totalProdutos; ?></span>
        </a>
        <?php foreach ($categorias as $cat): ?>
            <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja_slug); ?>?categoria=<?php echo $cat['id']; ?>"
               class="category-chip <?php echo $catFilter == $cat['id'] ? 'active' : ''; ?>">
                <?php if ($cat['icone']): ?><i class="<?php echo e($cat['icone']); ?>"></i><?php endif; ?>
                <?php echo e($cat['nome']); ?>
                <span class="chip-count"><?php echo $cat['total']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form action="<?php echo SITE_URL; ?>/loja/<?php echo e($loja_slug); ?>" method="GET" class="store-search-bar">
        <?php if ($catFilter): ?>
            <input type="hidden" name="categoria" value="<?php echo $catFilter; ?>">
        <?php endif; ?>
        <div class="input-group">
            <input type="text" name="busca" class="form-control" placeholder="Buscar nesta loja..." value="<?php echo e($busca); ?>">
            <button class="btn btn-search" type="submit" style="background:var(--accent-color); border:none; color:var(--text-dark);">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>
</div>

<?php if ($busca): ?>
    <div class="mb-3">
        <small class="text-muted">
            <?php echo count($produtos); ?> resultado(s) para "<strong><?php echo e($busca); ?></strong>"
            <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja_slug); ?>" class="ms-2">Limpar</a>
        </small>
    </div>
<?php endif; ?>

<!-- Products Grid -->
<?php if (empty($produtos)): ?>
    <div class="text-center py-5">
        <i class="bi bi-search" style="font-size: 3rem; color: #CCC;"></i>
        <h5 class="mt-3 text-muted">Nenhum produto encontrado</h5>
        <p class="text-muted">Tente buscar por outro termo ou categoria.</p>
        <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($loja_slug); ?>" class="btn btn-outline-primary">Ver todos os produtos</a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($produtos as $produto): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-grid-card">
                    <a href="<?php echo SITE_URL; ?>/produto/<?php echo $produto['id']; ?>">
                        <?php if ($produto['imagem_url']): ?>
                            <img src="<?php echo e($produto['imagem_url']); ?>" class="product-grid-img" alt="<?php echo e($produto['nome']); ?>">
                        <?php else: ?>
                            <div class="product-grid-img d-flex align-items-center justify-content-center">
                                <i class="bi bi-image" style="font-size: 2.5rem; color: #CCC;"></i>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="p-3">
                        <?php if ($produto['destaque']): ?>
                            <span class="badge" style="background: var(--accent-color); color: var(--navbar-bg); font-size: 0.7rem; margin-bottom: 0.3rem;">Destaque</span>
                        <?php endif; ?>

                        <h6 class="mb-1" style="font-size: 0.9rem; line-height: 1.3;">
                            <a href="<?php echo SITE_URL; ?>/produto/<?php echo $produto['id']; ?>" class="text-dark text-decoration-none">
                                <?php echo e(substr($produto['nome'], 0, 60)); ?>
                            </a>
                        </h6>

                        <?php if ($produto['categoria_nome']): ?>
                            <small class="text-muted d-block mb-2"><?php echo e($produto['categoria_nome']); ?></small>
                        <?php endif; ?>

                        <?php if ($produto['preco_promocional'] && $produto['preco_promocional'] < $produto['preco']): ?>
                            <div class="price-original" style="font-size:0.75rem"><?php echo formatMoney($produto['preco']); ?></div>
                            <div class="price" style="font-size:1.2rem"><?php echo formatMoney($produto['preco_promocional']); ?></div>
                        <?php else: ?>
                            <div class="price" style="font-size:1.2rem"><?php echo formatMoney($produto['preco']); ?></div>
                        <?php endif; ?>

                        <?php if ($produto['estoque'] <= 3 && $produto['estoque'] > 0): ?>
                            <small class="text-danger"><i class="bi bi-exclamation-triangle"></i> Últimas unidades!</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../templates/footer.php'; ?>
