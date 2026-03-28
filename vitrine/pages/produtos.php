<?php
$pageTitle = 'Produtos - Vitrine Online';
include __DIR__ . '/../templates/header.php';

$db = getDB();

// Filters
$catFilter = (int)($_GET['categoria'] ?? 0);
$lojaFilter = (int)($_GET['loja'] ?? 0);
$destaque = (int)($_GET['destaque'] ?? 0);
$busca = trim($_GET['busca'] ?? '');
$ordem = $_GET['ordem'] ?? 'recentes';

// Build query
$sql = 'SELECT p.*, l.nome as loja_nome, l.id as loja_id_ref, l.slug as loja_slug, c.nome as categoria_nome
        FROM produtos p
        JOIN lojas l ON p.loja_id = l.id AND l.ativo = 1
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.ativo = 1';
$params = [];

if ($catFilter > 0) {
    $sql .= ' AND p.categoria_id = ?';
    $params[] = $catFilter;
}
if ($lojaFilter > 0) {
    $sql .= ' AND p.loja_id = ?';
    $params[] = $lojaFilter;
}
if ($destaque) {
    $sql .= ' AND p.destaque = 1';
}
if ($busca) {
    $sql .= ' AND (p.nome LIKE ? OR p.descricao LIKE ? OR l.nome LIKE ?)';
    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
}

switch ($ordem) {
    case 'preco_asc':
        $sql .= ' ORDER BY COALESCE(p.preco_promocional, p.preco) ASC';
        break;
    case 'preco_desc':
        $sql .= ' ORDER BY COALESCE(p.preco_promocional, p.preco) DESC';
        break;
    case 'nome':
        $sql .= ' ORDER BY p.nome ASC';
        break;
    default:
        $sql .= ' ORDER BY p.destaque DESC, p.created_at DESC';
}

$sql .= ' LIMIT 60';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll();

// Get categories for filter
$categorias = $db->query('SELECT c.id, c.nome, c.icone, COUNT(p.id) as total FROM categorias c JOIN produtos p ON c.id = p.categoria_id AND p.ativo = 1 GROUP BY c.id ORDER BY total DESC')->fetchAll();

// Get stores for filter
$lojas = $db->query('SELECT l.id, l.nome, COUNT(p.id) as total FROM lojas l JOIN produtos p ON l.id = p.loja_id AND p.ativo = 1 WHERE l.ativo = 1 GROUP BY l.id ORDER BY total DESC LIMIT 20')->fetchAll();

// Build current filter URL
$filterBase = SITE_URL . '/produtos?';
$currentFilters = [];
if ($catFilter) $currentFilters['categoria'] = $catFilter;
if ($lojaFilter) $currentFilters['loja'] = $lojaFilter;
if ($destaque) $currentFilters['destaque'] = 1;
if ($busca) $currentFilters['busca'] = $busca;
if ($ordem !== 'recentes') $currentFilters['ordem'] = $ordem;
?>

<style>
    .filter-sidebar .filter-title {
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--text-dark);
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--accent-color);
    }

    .filter-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.4rem 0;
        color: var(--text-dark);
        text-decoration: none;
        font-size: 0.88rem;
        transition: color 0.2s;
    }

    .filter-link:hover, .filter-link.active {
        color: var(--accent-color);
        text-decoration: none;
    }

    .filter-link.active {
        font-weight: 700;
    }

    .filter-link .count {
        color: var(--text-light);
        font-size: 0.8rem;
    }

    .results-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #FFFFFF;
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        border: 1px solid var(--gray-border);
        margin-bottom: 1rem;
    }

    .produto-card-grid {
        border: 1px solid var(--gray-border);
        border-radius: 0.5rem;
        overflow: hidden;
        transition: all 0.2s;
        background: #FFFFFF;
        height: 100%;
    }

    .produto-card-grid:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }

    .produto-card-img {
        width: 100%;
        height: 200px;
        object-fit: contain;
        padding: 0.75rem;
        background: #FAFAFA;
    }
</style>

<div class="row g-4">
    <!-- Sidebar Filters -->
    <div class="col-lg-3 d-none d-lg-block">
        <div class="filter-sidebar">
            <!-- Categories -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="filter-title"><i class="bi bi-tags me-1"></i> Categorias</div>
                    <a href="<?php echo SITE_URL; ?>/produtos?<?php echo http_build_query(array_diff_key($currentFilters, ['categoria' => ''])); ?>"
                       class="filter-link <?php echo !$catFilter ? 'active' : ''; ?>">
                        Todas <span class="count"><?php echo count($produtos); ?></span>
                    </a>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="<?php echo SITE_URL; ?>/produtos?<?php echo http_build_query(array_merge($currentFilters, ['categoria' => $cat['id']])); ?>"
                           class="filter-link <?php echo $catFilter == $cat['id'] ? 'active' : ''; ?>">
                            <?php if ($cat['icone']): ?><i class="<?php echo e($cat['icone']); ?> me-1"></i><?php endif; ?>
                            <?php echo e($cat['nome']); ?>
                            <span class="count"><?php echo $cat['total']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Stores -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="filter-title"><i class="bi bi-shop me-1"></i> Lojas</div>
                    <a href="<?php echo SITE_URL; ?>/produtos?<?php echo http_build_query(array_diff_key($currentFilters, ['loja' => ''])); ?>"
                       class="filter-link <?php echo !$lojaFilter ? 'active' : ''; ?>">
                        Todas
                    </a>
                    <?php foreach ($lojas as $l): ?>
                        <a href="<?php echo SITE_URL; ?>/produtos?<?php echo http_build_query(array_merge($currentFilters, ['loja' => $l['id']])); ?>"
                           class="filter-link <?php echo $lojaFilter == $l['id'] ? 'active' : ''; ?>">
                            <?php echo e($l['nome']); ?>
                            <span class="count"><?php echo $l['total']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Quick filters -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="filter-title"><i class="bi bi-funnel me-1"></i> Filtros</div>
                    <a href="<?php echo SITE_URL; ?>/produtos?<?php echo http_build_query(array_merge($currentFilters, ['destaque' => 1])); ?>"
                       class="filter-link <?php echo $destaque ? 'active' : ''; ?>">
                        <span><i class="bi bi-star-fill me-1" style="color:var(--accent-color)"></i> Destaques</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Products -->
    <div class="col-lg-9">
        <?php if ($busca): ?>
            <div class="mb-3">
                <h5>Resultados para "<strong><?php echo e($busca); ?></strong>"</h5>
                <small class="text-muted"><?php echo count($produtos); ?> produto(s) encontrado(s)</small>
            </div>
        <?php else: ?>
            <h1 class="h4 mb-3">
                <?php if ($catFilter): ?>
                    <?php foreach ($categorias as $c) { if ($c['id'] == $catFilter) echo e($c['nome']); } ?>
                <?php elseif ($destaque): ?>
                    Produtos em Destaque
                <?php else: ?>
                    Todos os Produtos
                <?php endif; ?>
            </h1>
        <?php endif; ?>

        <!-- Results bar -->
        <div class="results-bar">
            <small class="text-muted"><?php echo count($produtos); ?> produto(s)</small>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted d-none d-md-inline">Ordenar:</small>
                <select class="form-select form-select-sm" style="width:auto;" onchange="window.location.href=this.value">
                    <?php
                    $ordens = [
                        'recentes' => 'Mais Recentes',
                        'preco_asc' => 'Menor Preço',
                        'preco_desc' => 'Maior Preço',
                        'nome' => 'Nome A-Z',
                    ];
                    foreach ($ordens as $key => $label):
                        $url = SITE_URL . '/produtos?' . http_build_query(array_merge($currentFilters, ['ordem' => $key]));
                    ?>
                        <option value="<?php echo $url; ?>" <?php echo $ordem === $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if (empty($produtos)): ?>
            <div class="text-center py-5">
                <i class="bi bi-search" style="font-size: 3rem; color: #CCC;"></i>
                <h5 class="mt-3 text-muted">Nenhum produto encontrado</h5>
                <p class="text-muted">Tente outros filtros ou termos de busca.</p>
                <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-outline-primary">Ver todos os produtos</a>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($produtos as $produto): ?>
                    <div class="col-6 col-md-4">
                        <div class="produto-card-grid">
                            <a href="<?php echo SITE_URL; ?>/produto/<?php echo $produto['id']; ?>">
                                <?php if ($produto['imagem_url']): ?>
                                    <img src="<?php echo e($produto['imagem_url']); ?>" class="produto-card-img" alt="<?php echo e($produto['nome']); ?>">
                                <?php else: ?>
                                    <div class="produto-card-img d-flex align-items-center justify-content-center">
                                        <i class="bi bi-image" style="font-size: 2.5rem; color: #CCC;"></i>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="p-3">
                                <?php if ($produto['destaque']): ?>
                                    <span class="badge mb-1" style="background:var(--accent-color); color:var(--navbar-bg); font-size:0.7rem">Destaque</span>
                                <?php endif; ?>

                                <h6 style="font-size:0.88rem; line-height:1.3; margin-bottom:0.3rem;">
                                    <a href="<?php echo SITE_URL; ?>/produto/<?php echo $produto['id']; ?>" class="text-dark text-decoration-none">
                                        <?php echo e(substr($produto['nome'], 0, 55)); ?>
                                    </a>
                                </h6>

                                <a href="<?php echo SITE_URL; ?>/loja/<?php echo e($produto['loja_slug']); ?>" class="text-muted text-decoration-none" style="font-size:0.78rem;">
                                    <?php echo e($produto['loja_nome']); ?>
                                </a>

                                <div class="mt-2">
                                    <?php if ($produto['preco_promocional'] && $produto['preco_promocional'] < $produto['preco']): ?>
                                        <div class="price-original" style="font-size:0.75rem"><?php echo formatMoney($produto['preco']); ?></div>
                                        <div class="price" style="font-size:1.15rem"><?php echo formatMoney($produto['preco_promocional']); ?></div>
                                    <?php else: ?>
                                        <div class="price" style="font-size:1.15rem"><?php echo formatMoney($produto['preco']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
