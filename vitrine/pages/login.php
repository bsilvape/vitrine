<?php
$pageTitle = 'Login - Vitrine Online';

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        http_response_code(403);
        die('CSRF token invalid');
    }

    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';

    if (login($email, $senha)) {
        setFlash('success', 'Login realizado com sucesso!');

        // Check if there's a redirect URL saved (e.g. from checkout)
        $redirectTo = $_SESSION['redirect_after_login'] ?? '';
        unset($_SESSION['redirect_after_login']);

        if ($redirectTo) {
            redirect($redirectTo);
        }

        // Default redirect based on role
        $role = $_SESSION['user_role'] ?? '';
        if ($role === 'ADMIN') {
            redirect('/admin/dashboard');
        } elseif ($role === 'LOJA_ADMIN') {
            redirect('/loja-admin/dashboard');
        } else {
            redirect('/');
        }
    } else {
        setFlash('danger', 'Email ou senha inválidos.');
    }
}

include __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="mb-4 text-center">Login</h2>

                <form method="POST">
                    <?php echo csrfField(); ?>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required value="<?php echo old('email'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" class="form-control" name="senha" required>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="lembrar" name="lembrar">
                        <label class="form-check-label" for="lembrar">
                            Lembrar minha senha
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="bi bi-box-arrow-in-right"></i> Fazer Login
                    </button>
                </form>

                <hr class="my-3">

                <p class="text-center text-muted mb-0">
                    Não tem conta? <a href="<?php echo SITE_URL; ?>/registro" class="text-decoration-none fw-bold">Registrar aqui</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
