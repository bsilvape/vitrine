<?php
$pageTitle = 'Vitrine Online - Crie sua Loja Virtual';
$isLandingPage = true;
include __DIR__ . '/../templates/header.php';

// Get platform stats
try {
    $db = getDB();
    $totalLojas = $db->query("SELECT COUNT(*) FROM lojas WHERE ativo = 1")->fetchColumn();
    $totalProdutos = $db->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn();
    $totalPedidos = $db->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
    $totalClientes = $db->query("SELECT COUNT(*) FROM users WHERE role = 'CLIENTE'")->fetchColumn();
} catch (Exception $e) {
    $totalLojas = 0;
    $totalProdutos = 0;
    $totalPedidos = 0;
    $totalClientes = 0;
}
?>

<style>
    /* Landing page specific styles */
    .landing-hero {
        background: linear-gradient(135deg, var(--navbar-bg) 0%, var(--navbar-secondary) 60%, #37475A 100%);
        color: #FFFFFF;
        padding: 5rem 0 4rem;
        position: relative;
        overflow: hidden;
    }

    .landing-hero::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23FF9900' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        opacity: 0.5;
    }

    .landing-hero h1 {
        font-size: 3rem;
        font-weight: 800;
        color: #FFFFFF;
        line-height: 1.15;
    }

    .landing-hero .accent {
        color: var(--accent-color);
    }

    .landing-hero p.lead {
        font-size: 1.25rem;
        color: #CCC;
        max-width: 550px;
    }

    .hero-cta {
        background: var(--accent-color);
        color: var(--navbar-bg) !important;
        font-weight: 800;
        font-size: 1.15rem;
        padding: 0.85rem 2.5rem;
        border-radius: 0.6rem;
        border: none;
        text-decoration: none !important;
        display: inline-block;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(255,153,0,0.3);
    }

    .hero-cta:hover {
        background: var(--accent-hover);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255,153,0,0.4);
    }

    .hero-cta-outline {
        border: 2px solid #FFFFFF;
        color: #FFFFFF !important;
        font-weight: 700;
        font-size: 1.05rem;
        padding: 0.8rem 2rem;
        border-radius: 0.6rem;
        text-decoration: none !important;
        display: inline-block;
        transition: all 0.3s ease;
        background: transparent;
    }

    .hero-cta-outline:hover {
        background: rgba(255,255,255,0.1);
        transform: translateY(-2px);
    }

    .hero-image {
        position: relative;
        z-index: 1;
    }

    .hero-mockup {
        background: #FFFFFF;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        transform: perspective(800px) rotateY(-5deg);
    }

    .hero-mockup-bar {
        display: flex;
        gap: 0.4rem;
        margin-bottom: 1rem;
    }

    .hero-mockup-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    /* Stats Section */
    .stats-section {
        background: #FFFFFF;
        padding: 3rem 0;
        border-bottom: 3px solid var(--accent-color);
    }

    .stat-item {
        text-align: center;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--navbar-bg);
        line-height: 1;
    }

    .stat-label {
        font-size: 0.9rem;
        color: var(--text-medium);
        font-weight: 500;
        margin-top: 0.35rem;
    }

    /* Features Section */
    .features-section {
        padding: 5rem 0;
        background: #EAEDED;
    }

    .feature-card {
        background: #FFFFFF;
        border-radius: 1rem;
        padding: 2rem;
        height: 100%;
        border: 1px solid var(--gray-border);
        transition: all 0.3s ease;
        text-align: center;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0,0,0,0.1);
    }

    .feature-icon {
        width: 70px;
        height: 70px;
        border-radius: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.25rem;
        font-size: 1.8rem;
    }

    .feature-card h5 {
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.75rem;
    }

    .feature-card p {
        font-size: 0.9rem;
        color: var(--text-medium);
        margin-bottom: 0;
    }

    /* Plans Section */
    .plans-section {
        padding: 5rem 0;
        background: #FFFFFF;
    }

    .section-label {
        color: var(--accent-color);
        font-weight: 700;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        margin-bottom: 0.5rem;
    }

    .section-heading {
        font-size: 2.2rem;
        font-weight: 800;
        color: var(--text-dark);
        margin-bottom: 0.75rem;
    }

    .section-subheading {
        font-size: 1.05rem;
        color: var(--text-medium);
        max-width: 600px;
        margin: 0 auto 3rem;
    }

    .plan-card {
        background: #FFFFFF;
        border: 2px solid var(--gray-border);
        border-radius: 1rem;
        padding: 2.5rem 2rem;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .plan-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 40px rgba(0,0,0,0.12);
    }

    .plan-card.featured {
        border-color: var(--accent-color);
        box-shadow: 0 8px 30px rgba(255,153,0,0.15);
    }

    .plan-badge {
        position: absolute;
        top: -14px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--accent-color);
        color: var(--navbar-bg);
        font-weight: 800;
        font-size: 0.8rem;
        padding: 0.35rem 1.5rem;
        border-radius: 2rem;
        white-space: nowrap;
    }

    .plan-name {
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
    }

    .plan-price {
        font-size: 3rem;
        font-weight: 800;
        color: var(--navbar-bg);
        line-height: 1;
        margin-bottom: 0.25rem;
    }

    .plan-price small {
        font-size: 1rem;
        font-weight: 500;
        color: var(--text-medium);
    }

    .plan-price .currency {
        font-size: 1.5rem;
        vertical-align: super;
    }

    .plan-desc {
        font-size: 0.9rem;
        color: var(--text-medium);
        margin-bottom: 1.5rem;
    }

    .plan-features {
        list-style: none;
        padding: 0;
        margin: 0 0 2rem;
        text-align: left;
        flex-grow: 1;
    }

    .plan-features li {
        padding: 0.5rem 0;
        font-size: 0.9rem;
        color: var(--text-dark);
        border-bottom: 1px solid #F0F0F0;
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .plan-features li:last-child {
        border-bottom: none;
    }

    .plan-features .bi-check-circle-fill {
        color: var(--success-color);
        font-size: 1rem;
        flex-shrink: 0;
    }

    .plan-features .bi-x-circle {
        color: #CCC;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .plan-btn {
        width: 100%;
        padding: 0.75rem;
        font-weight: 700;
        font-size: 1rem;
        border-radius: 0.5rem;
    }

    .plan-btn-featured {
        background: var(--accent-color);
        border: none;
        color: var(--navbar-bg);
    }

    .plan-btn-featured:hover {
        background: var(--accent-hover);
        color: var(--navbar-bg);
    }

    /* How it Works */
    .how-section {
        padding: 5rem 0;
        background: var(--navbar-bg);
        color: #FFFFFF;
    }

    .how-section .section-heading {
        color: #FFFFFF;
    }

    .how-step {
        text-align: center;
        padding: 1.5rem;
    }

    .how-step-number {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--accent-color);
        color: var(--navbar-bg);
        font-weight: 800;
        font-size: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.25rem;
    }

    .how-step h5 {
        color: #FFFFFF;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .how-step p {
        color: #AAA;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    /* Testimonials */
    .testimonials-section {
        padding: 5rem 0;
        background: #EAEDED;
    }

    .testimonial-card {
        background: #FFFFFF;
        border-radius: 1rem;
        padding: 2rem;
        height: 100%;
        border: 1px solid var(--gray-border);
    }

    .testimonial-stars {
        color: var(--accent-color);
        margin-bottom: 0.75rem;
    }

    .testimonial-text {
        font-size: 0.95rem;
        color: var(--text-dark);
        font-style: italic;
        margin-bottom: 1.25rem;
        line-height: 1.6;
    }

    .testimonial-author {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .testimonial-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: var(--navbar-secondary);
        color: var(--accent-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1rem;
    }

    .testimonial-name {
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--text-dark);
    }

    .testimonial-role {
        font-size: 0.8rem;
        color: var(--text-light);
    }

    /* CTA Final */
    .cta-section {
        padding: 5rem 0;
        background: linear-gradient(135deg, var(--accent-color) 0%, #E88B00 100%);
        text-align: center;
    }

    .cta-section h2 {
        color: var(--navbar-bg);
        font-size: 2.2rem;
        font-weight: 800;
    }

    .cta-section p {
        color: rgba(0,0,0,0.7);
        font-size: 1.1rem;
        max-width: 500px;
        margin: 0 auto 2rem;
    }

    .cta-btn-dark {
        background: var(--navbar-bg);
        color: #FFFFFF !important;
        font-weight: 800;
        font-size: 1.15rem;
        padding: 0.85rem 2.5rem;
        border-radius: 0.6rem;
        border: none;
        text-decoration: none !important;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .cta-btn-dark:hover {
        background: var(--navbar-secondary);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
    }

    /* FAQ Section */
    .faq-section {
        padding: 5rem 0;
        background: #FFFFFF;
    }

    .faq-section .accordion-button {
        font-weight: 600;
        color: var(--text-dark);
        font-size: 1rem;
    }

    .faq-section .accordion-button:not(.collapsed) {
        background: var(--accent-light);
        color: var(--text-dark);
    }

    .faq-section .accordion-button:focus {
        box-shadow: none;
        border-color: var(--accent-color);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .landing-hero { padding: 3rem 0 2.5rem; }
        .landing-hero h1 { font-size: 2rem; }
        .stat-number { font-size: 1.8rem; }
        .section-heading { font-size: 1.6rem; }
        .plan-price { font-size: 2.2rem; }
        .hero-mockup { display: none; }
    }
</style>

<!-- ==================== HERO ==================== -->
<section class="landing-hero">
    <div class="container-lg">
        <div class="row align-items-center">
            <div class="col-lg-6" style="position:relative; z-index:1;">
                <h1>Crie sua <span class="accent">Loja Virtual</span> e venda online hoje mesmo</h1>
                <p class="lead mt-3 mb-4">
                    A plataforma completa para você abrir sua loja, gerenciar produtos, receber pedidos e crescer no digital. Sem complicação.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?php echo SITE_URL; ?>/registro-loja" class="hero-cta">
                        <i class="bi bi-rocket-takeoff me-2"></i>Criar Minha Loja Grátis
                    </a>
                    <a href="#planos" class="hero-cta-outline">
                        <i class="bi bi-tag me-1"></i>Ver Planos
                    </a>
                </div>
                <div class="mt-4 d-flex gap-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill" style="color: var(--accent-color)"></i>
                        <small style="color:#CCC">Sem taxa de adesão</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill" style="color: var(--accent-color)"></i>
                        <small style="color:#CCC">Suporte incluso</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill" style="color: var(--accent-color)"></i>
                        <small style="color:#CCC">Cancele quando quiser</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block hero-image">
                <div class="hero-mockup">
                    <div class="hero-mockup-bar">
                        <span class="hero-mockup-dot" style="background:#FF5F56"></span>
                        <span class="hero-mockup-dot" style="background:#FFBD2E"></span>
                        <span class="hero-mockup-dot" style="background:#27C93F"></span>
                    </div>
                    <div style="background: var(--navbar-bg); border-radius:0.5rem; padding:1rem; margin-bottom:0.75rem;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shop" style="color:var(--accent-color); font-size:1.2rem"></i>
                            <span style="color:#FFF; font-weight:700;">Minha Loja Online</span>
                            <div class="ms-auto" style="background:var(--accent-color); border-radius:0.25rem; padding:0.15rem 0.5rem;">
                                <small style="font-weight:700; color:var(--navbar-bg)"><i class="bi bi-search"></i></small>
                            </div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <div style="background:#F5F5F5; border-radius:0.5rem; padding:0.75rem; text-align:center;">
                                <div style="width:100%; height:50px; background:#E0E0E0; border-radius:0.3rem; margin-bottom:0.5rem;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image" style="color:#AAA;font-size:1.2rem"></i></div>
                                <div style="height:8px; background:#DDD; border-radius:4px; width:80%; margin:0 auto 0.3rem"></div>
                                <div style="height:8px; background:var(--accent-color); border-radius:4px; width:50%; margin:0 auto"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background:#F5F5F5; border-radius:0.5rem; padding:0.75rem; text-align:center;">
                                <div style="width:100%; height:50px; background:#E0E0E0; border-radius:0.3rem; margin-bottom:0.5rem;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image" style="color:#AAA;font-size:1.2rem"></i></div>
                                <div style="height:8px; background:#DDD; border-radius:4px; width:70%; margin:0 auto 0.3rem"></div>
                                <div style="height:8px; background:var(--accent-color); border-radius:4px; width:45%; margin:0 auto"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background:#F5F5F5; border-radius:0.5rem; padding:0.75rem; text-align:center;">
                                <div style="width:100%; height:50px; background:#E0E0E0; border-radius:0.3rem; margin-bottom:0.5rem;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image" style="color:#AAA;font-size:1.2rem"></i></div>
                                <div style="height:8px; background:#DDD; border-radius:4px; width:75%; margin:0 auto 0.3rem"></div>
                                <div style="height:8px; background:var(--accent-color); border-radius:4px; width:55%; margin:0 auto"></div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 d-flex gap-2 align-items-center" style="background:#F9F9F9; border-radius:0.5rem; padding:0.6rem;">
                        <i class="bi bi-graph-up-arrow" style="color:var(--success-color); font-size:1.2rem"></i>
                        <div>
                            <div style="font-weight:700; font-size:0.8rem; color:var(--text-dark)">Vendas Hoje</div>
                            <div style="font-weight:800; font-size:1.1rem; color:var(--success-color)">R$ 2.450,00</div>
                        </div>
                        <div class="ms-auto">
                            <span style="background:#E8F5E9; color:var(--success-color); font-size:0.75rem; font-weight:700; padding:0.2rem 0.5rem; border-radius:0.25rem;">+23%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== STATS ==================== -->
<section class="stats-section">
    <div class="container-lg">
        <div class="row g-4">
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $totalLojas ?: '50'; ?>+</div>
                    <div class="stat-label">Lojas Ativas</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $totalProdutos ?: '500'; ?>+</div>
                    <div class="stat-label">Produtos Cadastrados</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $totalPedidos ?: '1.000'; ?>+</div>
                    <div class="stat-label">Pedidos Realizados</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $totalClientes ?: '2.000'; ?>+</div>
                    <div class="stat-label">Clientes Satisfeitos</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== FEATURES ==================== -->
<section class="features-section">
    <div class="container-lg">
        <div class="text-center mb-5">
            <div class="section-label">Por que escolher a Vitrine Online?</div>
            <h2 class="section-heading">Tudo que sua loja precisa em um só lugar</h2>
            <p class="section-subheading">Ferramentas profissionais para você vender online sem precisar de equipe de TI</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #FFF3E0; color: var(--accent-color);">
                        <i class="bi bi-shop"></i>
                    </div>
                    <h5>Loja Personalizada</h5>
                    <p>Sua loja com identidade própria dentro do marketplace. Configure nome, logo, descrição e comece a vender.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #E8F5E9; color: var(--success-color);">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <h5>Gestão de Produtos</h5>
                    <p>Cadastre produtos com fotos, preços, promoções, controle de estoque e categorias organizadas.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #E3F2FD; color: #1565C0;">
                        <i class="bi bi-bag-check"></i>
                    </div>
                    <h5>Pedidos e Vendas</h5>
                    <p>Receba pedidos em tempo real, acompanhe status, gerencie entregas e controle seu faturamento.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #FCE4EC; color: #C62828;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <h5>Dashboard Completo</h5>
                    <p>Painel com KPIs, gráficos de vendas, produtos mais vendidos e relatórios para tomar decisões.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #F3E5F5; color: #7B1FA2;">
                        <i class="bi bi-people"></i>
                    </div>
                    <h5>Gestão de Equipe</h5>
                    <p>Adicione colaboradores à sua loja, gerencie acessos e veja os clientes que compraram de você.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" style="background: #E0F2F1; color: #00695C;">
                        <i class="bi bi-tag"></i>
                    </div>
                    <h5>Cupons de Desconto</h5>
                    <p>Crie cupons promocionais, defina percentuais de desconto e validade para atrair mais clientes.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== HOW IT WORKS ==================== -->
<section class="how-section">
    <div class="container-lg">
        <div class="text-center mb-5">
            <div class="section-label" style="color: var(--accent-color);">Como funciona?</div>
            <h2 class="section-heading">Comece a vender em 3 passos simples</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="how-step">
                    <div class="how-step-number">1</div>
                    <h5>Crie sua Conta</h5>
                    <p>Faça seu cadastro gratuito e escolha o plano ideal para seu negócio. Sem burocracia.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="how-step">
                    <div class="how-step-number">2</div>
                    <h5>Configure sua Loja</h5>
                    <p>Personalize sua loja, cadastre seus produtos com fotos e preços. Tudo pelo painel intuitivo.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="how-step">
                    <div class="how-step-number">3</div>
                    <h5>Comece a Vender</h5>
                    <p>Sua loja fica visível para milhares de clientes. Receba pedidos e acompanhe suas vendas.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== PLANS ==================== -->
<section class="plans-section" id="planos">
    <div class="container-lg">
        <div class="text-center mb-5">
            <div class="section-label">Planos e Preços</div>
            <h2 class="section-heading">Escolha o plano ideal para seu negócio</h2>
            <p class="section-subheading">Comece gratuitamente e faça upgrade quando precisar. Sem surpresas na fatura.</p>
        </div>
        <div class="row g-4 justify-content-center">
            <!-- Plano Grátis -->
            <div class="col-md-6 col-lg-4">
                <div class="plan-card">
                    <div class="plan-name">Starter</div>
                    <div class="plan-price">
                        <span class="currency">R$</span>0
                        <small>/mês</small>
                    </div>
                    <div class="plan-desc">Ideal para quem está começando</div>
                    <ul class="plan-features">
                        <li><i class="bi bi-check-circle-fill"></i> Até 20 produtos</li>
                        <li><i class="bi bi-check-circle-fill"></i> Painel de gestão básico</li>
                        <li><i class="bi bi-check-circle-fill"></i> Receber pedidos online</li>
                        <li><i class="bi bi-check-circle-fill"></i> 1 usuário administrador</li>
                        <li><i class="bi bi-check-circle-fill"></i> Suporte por mensagens</li>
                        <li><i class="bi bi-x-circle"></i> <span style="color:var(--text-light)">Cupons de desconto</span></li>
                        <li><i class="bi bi-x-circle"></i> <span style="color:var(--text-light)">Dashboard avançado</span></li>
                        <li><i class="bi bi-x-circle"></i> <span style="color:var(--text-light)">Loja em destaque</span></li>
                    </ul>
                    <a href="<?php echo SITE_URL; ?>/registro-loja" class="btn btn-outline-primary plan-btn">Começar Grátis</a>
                </div>
            </div>

            <!-- Plano Pro -->
            <div class="col-md-6 col-lg-4">
                <div class="plan-card featured">
                    <div class="plan-badge">Mais Popular</div>
                    <div class="plan-name">Profissional</div>
                    <div class="plan-price">
                        <span class="currency">R$</span>79
                        <small>/mês</small>
                    </div>
                    <div class="plan-desc">Para lojas que querem crescer</div>
                    <ul class="plan-features">
                        <li><i class="bi bi-check-circle-fill"></i> Produtos ilimitados</li>
                        <li><i class="bi bi-check-circle-fill"></i> Dashboard completo com gráficos</li>
                        <li><i class="bi bi-check-circle-fill"></i> Cupons de desconto</li>
                        <li><i class="bi bi-check-circle-fill"></i> Até 5 usuários administradores</li>
                        <li><i class="bi bi-check-circle-fill"></i> Gestão de equipe e clientes</li>
                        <li><i class="bi bi-check-circle-fill"></i> Relatórios de vendas</li>
                        <li><i class="bi bi-check-circle-fill"></i> Suporte prioritário</li>
                        <li><i class="bi bi-x-circle"></i> <span style="color:var(--text-light)">Loja em destaque</span></li>
                    </ul>
                    <a href="<?php echo SITE_URL; ?>/registro-loja" class="btn plan-btn plan-btn-featured">Assinar Agora</a>
                </div>
            </div>

            <!-- Plano Enterprise -->
            <div class="col-md-6 col-lg-4">
                <div class="plan-card">
                    <div class="plan-name">Enterprise</div>
                    <div class="plan-price">
                        <span class="currency">R$</span>199
                        <small>/mês</small>
                    </div>
                    <div class="plan-desc">Para grandes operações</div>
                    <ul class="plan-features">
                        <li><i class="bi bi-check-circle-fill"></i> Tudo do plano Profissional</li>
                        <li><i class="bi bi-check-circle-fill"></i> Usuários ilimitados</li>
                        <li><i class="bi bi-check-circle-fill"></i> Loja em destaque na plataforma</li>
                        <li><i class="bi bi-check-circle-fill"></i> API de integração</li>
                        <li><i class="bi bi-check-circle-fill"></i> Relatórios personalizados</li>
                        <li><i class="bi bi-check-circle-fill"></i> Gerente de conta dedicado</li>
                        <li><i class="bi bi-check-circle-fill"></i> Suporte 24/7</li>
                        <li><i class="bi bi-check-circle-fill"></i> Taxa de comissão reduzida</li>
                    </ul>
                    <a href="<?php echo SITE_URL; ?>/registro-loja" class="btn btn-outline-primary plan-btn">Falar com Consultor</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== TESTIMONIALS ==================== -->
<section class="testimonials-section">
    <div class="container-lg">
        <div class="text-center mb-5">
            <div class="section-label">Depoimentos</div>
            <h2 class="section-heading">O que nossos lojistas dizem</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div class="testimonial-text">
                        "Montar minha loja foi muito mais fácil do que eu imaginava. Em menos de uma hora já tinha meus produtos cadastrados e vendendo!"
                    </div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">MF</div>
                        <div>
                            <div class="testimonial-name">Maria Fernanda</div>
                            <div class="testimonial-role">Dona da Loja MF Acessórios</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div class="testimonial-text">
                        "O dashboard com gráficos me ajuda muito a entender minhas vendas. O suporte é excelente e o sistema muito estável."
                    </div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">RS</div>
                        <div>
                            <div class="testimonial-name">Ricardo Santos</div>
                            <div class="testimonial-role">Proprietário da TechBrasil</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-half"></i>
                    </div>
                    <div class="testimonial-text">
                        "Consegui triplicar minhas vendas depois que entrei na Vitrine Online. Os cupons de desconto são ótimos para atrair clientes."
                    </div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">AL</div>
                        <div>
                            <div class="testimonial-name">Ana Luiza</div>
                            <div class="testimonial-role">Fundadora da Casa & Conforto</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== FAQ ==================== -->
<section class="faq-section">
    <div class="container-lg">
        <div class="text-center mb-5">
            <div class="section-label">Dúvidas Frequentes</div>
            <h2 class="section-heading">Perguntas e Respostas</h2>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item border-0 border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Preciso pagar algo para começar?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Não! Nosso plano Starter é totalmente gratuito. Você pode cadastrar até 20 produtos e começar a vender sem pagar nada. Quando sentir necessidade, faça upgrade para um plano pago.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Qual a taxa de comissão sobre vendas?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                A comissão padrão é de 10% sobre cada venda. No plano Enterprise, a taxa é reduzida para 5%. Essa taxa cobre os custos de infraestrutura, segurança e suporte da plataforma.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Posso ter mais de um administrador na minha loja?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Sim! No plano Starter você tem 1 admin. No Profissional até 5 e no Enterprise é ilimitado. Cada admin pode gerenciar produtos, pedidos e cupons.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                Como recebo os pagamentos?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Atualmente os pedidos são processados pelo sistema e o pagamento é combinado diretamente entre lojista e cliente (PIX, transferência ou na entrega). Integração com gateways de pagamento em breve!
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                Posso cancelar meu plano a qualquer momento?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Sim, sem multa e sem burocracia. Se cancelar um plano pago, sua loja volta automaticamente para o plano Starter gratuito mantendo seus dados.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== CTA FINAL ==================== -->
<section class="cta-section">
    <div class="container-lg">
        <h2>Pronto para vender online?</h2>
        <p>Junte-se a centenas de lojistas que já estão crescendo com a Vitrine Online.</p>
        <a href="<?php echo SITE_URL; ?>/registro-loja" class="cta-btn-dark">
            <i class="bi bi-rocket-takeoff me-2"></i>Criar Minha Loja Agora
        </a>
    </div>
</section>

<?php include __DIR__ . '/../templates/footer.php'; ?>
