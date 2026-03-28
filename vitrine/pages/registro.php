<?php
$pageTitle = 'Registrar - Vitrine Online';

// Handle registration POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        http_response_code(403);
        die('CSRF token invalid');
    }

    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $cep = $_POST['cep'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $cidade = $_POST['cidade'] ?? '';
    $estado = $_POST['estado'] ?? '';

    if (empty($nome) || empty($email) || empty($senha)) {
        setFlash('danger', 'Preencha todos os campos obrigatórios.');
    } else {
        $result = register($nome, $email, $senha, $telefone, $cep, $endereco, $cidade, $estado);
        if ($result['success']) {
            setFlash('success', $result['message']);
            redirect('/login');
        } else {
            setFlash('danger', $result['message']);
        }
    }
}

include __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="mb-4 text-center">Criar Conta</h2>

                <form method="POST">
                    <?php echo csrfField(); ?>

                    <div class="mb-3">
                        <label class="form-label">Nome Completo *</label>
                        <input type="text" class="form-control" name="nome" required value="<?php echo old('nome'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" required value="<?php echo old('email'); ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Senha *</label>
                            <input type="password" class="form-control" name="senha" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telefone</label>
                            <input type="tel" class="form-control" name="telefone" value="<?php echo old('telefone'); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">CEP</label>
                        <input type="text" class="form-control" id="cep" name="cep" placeholder="12345-678" value="<?php echo old('cep'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Endereço</label>
                        <input type="text" class="form-control" id="endereco" name="endereco" value="<?php echo old('endereco'); ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cidade</label>
                            <input type="text" class="form-control" id="cidade" name="cidade" value="<?php echo old('cidade'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Estado</label>
                            <input type="text" class="form-control" id="estado" name="estado" maxlength="2" value="<?php echo old('estado'); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="bi bi-person-plus"></i> Criar Conta
                    </button>
                </form>

                <hr class="my-3">

                <p class="text-center text-muted mb-0">
                    Já tem conta? <a href="<?php echo SITE_URL; ?>/login" class="text-decoration-none fw-bold">Fazer login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
