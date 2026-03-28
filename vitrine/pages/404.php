<?php
$pageTitle = 'Página não encontrada - Vitrine Online';
include __DIR__ . '/../templates/header.php';
?>

<div class="text-center py-5">
    <div style="font-size: 80px; margin-bottom: 1rem;">
        <i class="bi bi-exclamation-triangle text-warning"></i>
    </div>

    <h1 class="display-4 fw-bold mb-3">404</h1>
    <h2 class="h4 text-muted mb-4">Página não encontrada</h2>

    <p class="lead text-muted mb-4">
        Desculpe, a página que você está procurando não existe ou foi removida.
    </p>

    <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="<?php echo SITE_URL; ?>/" class="btn btn-primary">
            <i class="bi bi-house"></i> Voltar para Home
        </a>
        <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-outline-primary">
            <i class="bi bi-bag"></i> Ver Produtos
        </a>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
