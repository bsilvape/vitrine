<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'Vitrine Online - Marketplace'); ?></title>

    <!-- Bootstrap 5.3.3 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons 1.11.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navbar-bg: #131921;
            --navbar-secondary: #232F3E;
            --accent-color: #FF9900;
            --accent-hover: #E88B00;
            --accent-light: #FFF3E0;
            --price-color: #B12704;
            --price-deal: #CC0C39;
            --success-color: #067D62;
            --gray-light: #F5F5F5;
            --gray-border: #DDD;
            --text-dark: #0F1111;
            --text-medium: #565959;
            --text-light: #767676;
            --link-color: #007185;
            --link-hover: #C7511F;
            --card-shadow: 0 2px 5px rgba(0,0,0,0.08);
        }

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            background-color: #EAEDED;
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* Typography */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 700;
            color: var(--text-dark);
        }

        p {
            color: var(--text-medium);
            margin-bottom: 1rem;
        }

        a {
            color: var(--link-color);
            text-decoration: none;
        }

        a:hover {
            color: var(--link-hover);
            text-decoration: underline;
        }

        /* ===== NAVBAR ===== */
        .navbar-main {
            background: var(--navbar-bg);
            padding: 0.6rem 0;
            position: sticky;
            top: 0;
            z-index: 1050;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            color: #FFFFFF !important;
            letter-spacing: -0.5px;
            text-decoration: none;
        }

        .navbar-brand:hover {
            color: var(--accent-color) !important;
            text-decoration: none;
        }

        .navbar-brand i {
            color: var(--accent-color);
        }

        .nav-top-link {
            color: #FFFFFF !important;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.5rem 0.75rem;
            border-radius: 0.25rem;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .nav-top-link:hover {
            border-color: #FFFFFF;
            text-decoration: none;
        }

        .nav-top-link .nav-small {
            font-size: 0.72rem;
            color: #CCC;
            display: block;
            line-height: 1;
        }

        .nav-top-link .nav-bold {
            font-weight: 700;
            font-size: 0.9rem;
            display: block;
            line-height: 1.2;
        }

        /* Cart icon */
        .cart-nav {
            position: relative;
            color: #FFFFFF !important;
            font-size: 1.6rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .cart-nav:hover {
            color: var(--accent-color) !important;
            text-decoration: none;
        }

        .cart-badge {
            background: var(--accent-color);
            color: var(--navbar-bg);
            font-weight: 800;
            font-size: 0.75rem;
            padding: 0.15rem 0.45rem;
            border-radius: 50%;
            position: absolute;
            top: -6px;
            right: -4px;
        }

        .cart-text {
            font-size: 0.85rem;
            font-weight: 700;
            color: #FFFFFF;
        }

        /* Secondary nav bar */
        .navbar-secondary {
            background: var(--navbar-secondary);
            padding: 0;
        }

        .navbar-secondary .nav-link {
            color: #FFFFFF !important;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 0.5rem 0.8rem;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }

        .navbar-secondary .nav-link:hover {
            border-color: #FFFFFF;
        }

        /* Search bar */
        .search-bar {
            flex: 1;
            max-width: 600px;
        }

        .search-bar .input-group {
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .search-bar .form-control {
            border: none;
            padding: 0.65rem 1rem;
            font-size: 0.95rem;
            border-radius: 0.5rem 0 0 0.5rem;
        }

        .search-bar .form-control:focus {
            box-shadow: none;
            border-color: var(--accent-color);
        }

        .search-bar .btn-search {
            background: var(--accent-color);
            border: none;
            padding: 0 1rem;
            color: var(--text-dark);
            border-radius: 0 0.5rem 0.5rem 0;
        }

        .search-bar .btn-search:hover {
            background: var(--accent-hover);
        }

        /* ===== BUTTONS ===== */
        .btn-primary {
            background: linear-gradient(to bottom, #F7DFA5, #F0C14B);
            border: 1px solid #A88734;
            color: var(--text-dark) !important;
            font-weight: 600;
            padding: 0.55rem 1.3rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            box-shadow: 0 1px 0 rgba(255,255,255,.4) inset;
        }

        .btn-primary:hover {
            background: linear-gradient(to bottom, #F5D78E, #EEB933);
            border-color: #8C6D1F;
            color: var(--text-dark) !important;
            transform: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        .btn-primary:active {
            background: #F0C14B;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2) inset;
        }

        .btn-outline-primary {
            color: var(--text-dark);
            border: 1px solid #888C8C;
            background: #FFFFFF;
            font-weight: 500;
            border-radius: 0.5rem;
        }

        .btn-outline-primary:hover {
            background: #F7F8F8;
            border-color: #8C8C8C;
            color: var(--text-dark);
        }

        .btn-accent {
            background: var(--accent-color);
            border: none;
            color: var(--text-dark);
            font-weight: 700;
            padding: 0.6rem 1.5rem;
            border-radius: 0.5rem;
        }

        .btn-accent:hover {
            background: var(--accent-hover);
            color: var(--text-dark);
        }

        .btn-sm {
            font-weight: 500;
            padding: 0.35rem 0.75rem;
            font-size: 0.85rem;
        }

        /* ===== CARDS ===== */
        .card {
            border: 1px solid var(--gray-border);
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            background: #FFFFFF;
            box-shadow: var(--card-shadow);
        }

        .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }

        .card-body {
            padding: 1.25rem;
        }

        .card-title {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.95rem;
        }

        .card-title a {
            color: var(--link-color);
        }

        .card-title a:hover {
            color: var(--link-hover);
            text-decoration: underline;
        }

        /* ===== FORMS ===== */
        .form-control,
        .form-select {
            border: 1px solid #A6A6A6;
            border-radius: 0.35rem;
            padding: 0.6rem 0.75rem;
            transition: all 0.15s ease;
            font-size: 0.95rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.07) inset;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255,153,0,0.2);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.35rem;
            font-size: 0.9rem;
        }

        /* ===== ALERTS ===== */
        .alert {
            border: none;
            border-radius: 0.5rem;
            border-left: 4px solid;
            animation: slideIn 0.3s ease-out;
        }

        .alert-success {
            background: #F0FAF0;
            border-color: var(--success-color);
            color: #065F46;
        }

        .alert-danger, .alert-error {
            background: #FEF2F2;
            border-color: #CC0C39;
            color: #7F1D1D;
        }

        .alert-warning {
            background: var(--accent-light);
            border-color: var(--accent-color);
            color: #78350F;
        }

        .alert-info {
            background: #EFF6FF;
            border-color: var(--link-color);
            color: #1E3A8A;
        }

        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* ===== BADGES ===== */
        .badge {
            font-weight: 600;
            padding: 0.35rem 0.7rem;
            border-radius: 0.25rem;
            font-size: 0.78rem;
        }

        /* ===== PRODUCT IMAGE ===== */
        .product-image {
            width: 100%;
            height: 250px;
            object-fit: contain;
            border-radius: 0;
            transition: transform 0.3s ease;
            padding: 1rem;
            background: #FFFFFF;
        }

        .product-image:hover {
            transform: scale(1.05);
        }

        /* ===== PRICING ===== */
        .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--price-color);
        }

        .price-symbol {
            font-size: 0.85rem;
            vertical-align: super;
        }

        .price-original {
            font-size: 0.85rem;
            color: var(--text-light);
            text-decoration: line-through;
        }

        .price-deal {
            color: var(--price-deal);
            font-weight: 700;
            font-size: 0.9rem;
        }

        /* ===== AVATAR ===== */
        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--navbar-bg);
            font-weight: 800;
            font-size: 0.9rem;
        }

        /* ===== DROPDOWN ===== */
        .dropdown-menu {
            border: 1px solid var(--gray-border);
            border-radius: 0.5rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            padding: 0.5rem 0;
        }

        .dropdown-item {
            padding: 0.6rem 1rem;
            color: var(--text-dark);
            font-size: 0.9rem;
            transition: all 0.15s ease;
        }

        .dropdown-item:hover,
        .dropdown-item.active {
            background: var(--gray-light);
            color: var(--link-hover);
        }

        /* ===== MAIN CONTENT ===== */
        main {
            min-height: calc(100vh - 200px);
            padding: 1.5rem 0;
        }

        main > .container-lg {
            /* Wrap content sections in white cards */
        }

        .content-section {
            background: #FFFFFF;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
        }

        /* ===== TABLES ===== */
        .table {
            border-collapse: collapse;
        }

        .table thead {
            background: var(--gray-light);
        }

        .table th {
            border: none;
            padding: 0.85rem 1rem;
            font-weight: 700;
            color: var(--text-dark);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .table td {
            padding: 0.85rem 1rem;
            border-top: 1px solid var(--gray-border);
            vertical-align: middle;
        }

        /* ===== PAGINATION ===== */
        .pagination {
            gap: 0.2rem;
        }

        .page-link {
            border: 1px solid #DDD;
            color: var(--text-dark);
            border-radius: 0.35rem;
            font-size: 0.9rem;
        }

        .page-link:hover {
            background: var(--gray-light);
            border-color: #AAA;
        }

        .page-item.active .page-link {
            background: var(--accent-color);
            border-color: var(--accent-hover);
            color: var(--text-dark);
        }

        /* ===== ADMIN NAV ===== */
        .admin-nav .nav-pills .nav-link {
            color: var(--text-medium) !important;
            font-weight: 500;
            font-size: 0.9rem;
            border-radius: 2rem;
            padding: 0.45rem 1rem;
        }

        .admin-nav .nav-pills .nav-link.active {
            background: var(--navbar-bg) !important;
            color: #FFFFFF !important;
        }

        .admin-nav .nav-pills .nav-link:hover:not(.active) {
            background: var(--gray-light);
            color: var(--text-dark) !important;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .navbar-main {
                padding: 0.5rem 0;
            }

            .navbar-brand {
                font-size: 1.25rem;
            }

            .search-bar {
                max-width: 100%;
                margin: 0.5rem 0;
            }

            .product-image {
                height: 180px;
            }

            h1 { font-size: 1.5rem; }
            h2 { font-size: 1.25rem; }

            main {
                padding: 0.75rem 0;
            }

            .nav-top-link .nav-small {
                display: none;
            }
        }

        /* ===== UTILITIES ===== */
        .text-muted {
            color: var(--text-light) !important;
        }

        .border-top {
            border-top: 1px solid var(--gray-border) !important;
        }

        .border-bottom {
            border-bottom: 1px solid var(--gray-border) !important;
        }

        .shadow-sm {
            box-shadow: var(--card-shadow) !important;
        }

        .bg-light {
            background: var(--gray-light) !important;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-dark);
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent-color);
            margin-bottom: 1rem;
            display: inline-block;
        }

        /* Star ratings */
        .star-rating {
            color: var(--accent-color);
        }
    </style>
</head>
<body>
    <!-- Top Navbar (Dark) -->
    <nav class="navbar-main">
        <div class="container-lg d-flex align-items-center gap-3">
            <!-- Brand -->
            <a class="navbar-brand d-flex align-items-center gap-2 flex-shrink-0" href="<?php echo SITE_URL; ?>/">
                <i class="bi bi-shop"></i> Vitrine Online
            </a>

            <!-- Search Bar (hide for admin) -->
            <?php if (!isAdmin()): ?>
            <div class="search-bar d-none d-md-block">
                <form action="<?php echo SITE_URL; ?>/produtos" method="GET">
                    <div class="input-group">
                        <input type="text" name="busca" class="form-control" placeholder="Buscar produtos, lojas e categorias..." value="<?php echo e($_GET['busca'] ?? ''); ?>">
                        <button class="btn btn-search" type="submit">
                            <i class="bi bi-search fs-5"></i>
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Right Nav Items -->
            <div class="d-flex align-items-center gap-1 ms-auto flex-shrink-0">
                <?php if (isLoggedIn()):
                    $user = currentUser();
                ?>
                    <div class="dropdown">
                        <a class="nav-top-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static">
                            <div>
                                <span class="nav-small">Olá, <?php echo e($user['nome']); ?></span>
                                <span class="nav-bold">Conta e Listas <i class="bi bi-caret-down-fill" style="font-size:0.6rem"></i></span>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (isAdmin()): ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/admin"><i class="bi bi-speedometer2 me-2"></i>Painel Admin</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php elseif (isLojaAdmin()): ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/loja-admin"><i class="bi bi-speedometer2 me-2"></i>Minha Loja</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/cliente/pedidos"><i class="bi bi-list-check me-2"></i>Meus Pedidos</a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/cliente/favoritos"><i class="bi bi-heart me-2"></i>Favoritos</a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/cliente/perfil"><i class="bi bi-person me-2"></i>Perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>/logout"><i class="bi bi-box-arrow-right me-2"></i>Sair</a></li>
                        </ul>
                    </div>

                    <?php if (!isAdmin()): ?>
                    <a class="nav-top-link d-none d-lg-flex" href="<?php echo SITE_URL; ?>/cliente/pedidos">
                        <div>
                            <span class="nav-small">Devoluções</span>
                            <span class="nav-bold">e Pedidos</span>
                        </div>
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a class="nav-top-link" href="<?php echo SITE_URL; ?>/login">
                        <div>
                            <span class="nav-small">Faça seu login</span>
                            <span class="nav-bold">Conta e Listas</span>
                        </div>
                    </a>
                <?php endif; ?>

                <!-- Cart (hide for admin) -->
                <?php if (!isAdmin()): ?>
                <a class="cart-nav ms-2" href="<?php echo SITE_URL; ?>/carrinho">
                    <i class="bi bi-cart3"></i>
                    <?php if (cartCount() > 0): ?>
                        <span class="cart-badge"><?php echo cartCount(); ?></span>
                    <?php endif; ?>
                    <span class="cart-text d-none d-lg-inline">Carrinho</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile Search (hide for admin) -->
        <?php if (!isAdmin()): ?>
        <div class="container-lg d-md-none mt-2">
            <form action="<?php echo SITE_URL; ?>/produtos" method="GET">
                <div class="input-group">
                    <input type="text" name="busca" class="form-control" placeholder="Buscar..." value="<?php echo e($_GET['busca'] ?? ''); ?>">
                    <button class="btn btn-search" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </nav>

    <!-- Secondary Nav -->
    <?php if (empty($isLandingPage) && !isAdmin()): ?>
    <nav class="navbar-secondary">
        <div class="container-lg">
            <div class="d-flex flex-wrap gap-0">
                <a class="nav-link" href="<?php echo SITE_URL; ?>/produtos"><i class="bi bi-grid me-1"></i> Todos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/produtos?destaque=1"><i class="bi bi-star me-1"></i> Destaques</a>
                <?php
                    // Get categories for nav
                    try {
                        $catStmt = getDB()->query('SELECT id, nome FROM categorias ORDER BY nome LIMIT 6');
                        $navCats = $catStmt->fetchAll();
                        foreach ($navCats as $cat):
                ?>
                    <a class="nav-link" href="<?php echo SITE_URL; ?>/produtos?categoria=<?php echo $cat['id']; ?>"><?php echo e($cat['nome']); ?></a>
                <?php
                        endforeach;
                    } catch (Exception $e) { /* silently skip */ }
                ?>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Flash Messages -->
    <?php $flash = getFlash(); ?>
    <?php if ($flash): ?>
        <div class="container-lg mt-3">
            <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
                <?php echo e($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="<?php echo empty($isLandingPage) ? (isAdmin() ? '' : 'container-lg') : ''; ?>">
