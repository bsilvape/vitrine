<?php
$pageTitle = 'Criar Minha Loja - Vitrine Online';
$isLandingPage = true;

// Handle registration POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../includes/auth.php';

    if (!verifyCsrf()) {
        http_response_code(403);
        die('CSRF token invalid');
    }

    // User data
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $senha_confirm = $_POST['senha_confirm'] ?? '';
    $telefone = trim($_POST['telefone'] ?? '');

    // Store data
    $loja_nome = trim($_POST['loja_nome'] ?? '');
    $loja_descricao = trim($_POST['loja_descricao'] ?? '');
    $loja_telefone = trim($_POST['loja_telefone'] ?? '');
    $loja_cep = trim($_POST['loja_cep'] ?? '');
    $loja_endereco = trim($_POST['loja_endereco'] ?? '');
    $loja_bairro = trim($_POST['loja_bairro'] ?? '');
    $loja_cidade = trim($_POST['loja_cidade'] ?? '');
    $loja_estado = trim($_POST['loja_estado'] ?? '');

    // Validate
    $errors = [];
    if (empty($nome)) $errors[] = 'Nome é obrigatório';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email válido é obrigatório';
    if (empty($senha) || strlen($senha) < 6) $errors[] = 'Senha deve ter pelo menos 6 caracteres';
    if ($senha !== $senha_confirm) $errors[] = 'As senhas não conferem';
    if (empty($loja_nome)) $errors[] = 'Nome da loja é obrigatório';

    if (!empty($errors)) {
        setFlash('danger', implode('<br>', $errors));
    } else {
        $result = registerLoja(
            $nome, $email, $senha, $telefone,
            $loja_nome, $loja_descricao, $loja_telefone,
            $loja_cep, $loja_endereco, $loja_bairro, $loja_cidade, $loja_estado
        );

        if ($result['success']) {
            // Auto-login after registration
            login($email, $senha);
            setFlash('success', 'Loja criada com sucesso! Configure os detalhes da sua loja abaixo.');
            redirect('/loja-admin/configuracoes');
        } else {
            setFlash('danger', $result['message']);
        }
    }
}

include __DIR__ . '/../templates/header.php';
?>

<style>
    .registro-loja-page {
        background: linear-gradient(135deg, var(--navbar-bg) 0%, var(--navbar-secondary) 100%);
        min-height: calc(100vh - 70px);
        padding: 2.5rem 0 4rem;
    }

    .registro-card {
        background: #FFFFFF;
        border-radius: 1rem;
        box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        overflow: hidden;
    }

    .registro-sidebar {
        background: var(--navbar-bg);
        color: #FFFFFF;
        padding: 2.5rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .registro-sidebar h2 {
        color: #FFFFFF;
        font-weight: 800;
        font-size: 1.8rem;
        margin-bottom: 1rem;
    }

    .registro-sidebar .accent {
        color: var(--accent-color);
    }

    .registro-sidebar p {
        color: #AAA;
        font-size: 0.95rem;
    }

    .benefit-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        margin-bottom: 1.25rem;
    }

    .benefit-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.5rem;
        background: rgba(255,153,0,0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-color);
        flex-shrink: 0;
        font-size: 1rem;
    }

    .benefit-text strong {
        display: block;
        color: #FFFFFF;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .benefit-text span {
        color: #888;
        font-size: 0.8rem;
    }

    .registro-form {
        padding: 2.5rem;
    }

    .step-indicator {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 2rem;
    }

    .step-dot {
        flex: 1;
        height: 4px;
        border-radius: 2px;
        background: #E0E0E0;
        transition: background 0.3s;
    }

    .step-dot.active {
        background: var(--accent-color);
    }

    .form-section-title {
        font-weight: 700;
        font-size: 1rem;
        color: var(--text-dark);
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--accent-color);
        display: inline-block;
    }

    .btn-criar-loja {
        background: var(--accent-color);
        border: none;
        color: var(--navbar-bg);
        font-weight: 800;
        font-size: 1.05rem;
        padding: 0.75rem;
        border-radius: 0.5rem;
        transition: all 0.3s;
    }

    .btn-criar-loja:hover {
        background: var(--accent-hover);
        color: var(--navbar-bg);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(255,153,0,0.3);
    }

    @media (max-width: 991px) {
        .registro-sidebar {
            padding: 2rem;
        }
    }
</style>

<section class="registro-loja-page">
    <div class="container-lg">
        <div class="registro-card">
            <div class="row g-0">
                <!-- Left sidebar -->
                <div class="col-lg-5 registro-sidebar">
                    <div>
                        <h2>Abra sua <span class="accent">Loja Virtual</span> agora</h2>
                        <p class="mb-4">Preencha os dados ao lado e comece a vender online em minutos.</p>

                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                            <div class="benefit-text">
                                <strong>Ativação Instantânea</strong>
                                <span>Sua loja fica online imediatamente</span>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="bi bi-shield-check"></i></div>
                            <div class="benefit-text">
                                <strong>Plataforma Segura</strong>
                                <span>Dados protegidos e sistema estável</span>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="bi bi-graph-up-arrow"></i></div>
                            <div class="benefit-text">
                                <strong>Dashboard Completo</strong>
                                <span>Gráficos, KPIs e relatórios de vendas</span>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="bi bi-headset"></i></div>
                            <div class="benefit-text">
                                <strong>Suporte Dedicado</strong>
                                <span>Equipe pronta para ajudar você</span>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="bi bi-wallet2"></i></div>
                            <div class="benefit-text">
                                <strong>Comece Grátis</strong>
                                <span>Plano Starter sem custo. Upgrade quando quiser.</span>
                            </div>
                        </div>

                        <hr style="border-color: #333; margin: 1.5rem 0;">
                        <p class="mb-0" style="font-size: 0.85rem; color: #666;">
                            Já tem uma conta? <a href="<?php echo SITE_URL; ?>/login" style="color: var(--accent-color); font-weight: 700;">Fazer login</a>
                        </p>
                    </div>
                </div>

                <!-- Right form -->
                <div class="col-lg-7 registro-form">
                    <div class="step-indicator">
                        <div class="step-dot active"></div>
                        <div class="step-dot active"></div>
                    </div>

                    <form method="POST" id="formRegistroLoja">
                        <?php echo csrfField(); ?>

                        <!-- Section: Your Data -->
                        <div class="mb-4">
                            <div class="form-section-title">
                                <i class="bi bi-person me-1"></i> Seus Dados
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nome Completo *</label>
                                    <input type="text" class="form-control" name="nome" required value="<?php echo e($_POST['nome'] ?? ''); ?>" placeholder="Seu nome">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telefone</label>
                                    <input type="tel" class="form-control" name="telefone" value="<?php echo e($_POST['telefone'] ?? ''); ?>" placeholder="(00) 00000-0000">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" required value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="seu@email.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Senha *</label>
                                    <input type="password" class="form-control" name="senha" required minlength="6" placeholder="Mínimo 6 caracteres">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirmar Senha *</label>
                                    <input type="password" class="form-control" name="senha_confirm" required placeholder="Repita a senha">
                                </div>
                            </div>
                        </div>

                        <!-- Section: Store Data -->
                        <div class="mb-4">
                            <div class="form-section-title">
                                <i class="bi bi-shop me-1"></i> Dados da Loja
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Nome da Loja *</label>
                                    <input type="text" class="form-control" name="loja_nome" required value="<?php echo e($_POST['loja_nome'] ?? ''); ?>" placeholder="Ex: Minha Loja Virtual">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Descrição da Loja</label>
                                    <textarea class="form-control" name="loja_descricao" rows="2" placeholder="Descreva brevemente sua loja e o que você vende..."><?php echo e($_POST['loja_descricao'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Telefone da Loja</label>
                                    <input type="tel" class="form-control" name="loja_telefone" value="<?php echo e($_POST['loja_telefone'] ?? ''); ?>" placeholder="(00) 00000-0000">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">CEP</label>
                                    <input type="text" class="form-control" id="cep" name="loja_cep" value="<?php echo e($_POST['loja_cep'] ?? ''); ?>" placeholder="00000-000">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Endereço</label>
                                    <input type="text" class="form-control" id="endereco" name="loja_endereco" value="<?php echo e($_POST['loja_endereco'] ?? ''); ?>" placeholder="Rua, número">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Bairro</label>
                                    <input type="text" class="form-control" id="bairro" name="loja_bairro" value="<?php echo e($_POST['loja_bairro'] ?? ''); ?>">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Cidade</label>
                                    <input type="text" class="form-control" id="cidade" name="loja_cidade" value="<?php echo e($_POST['loja_cidade'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Estado</label>
                                    <input type="text" class="form-control" id="estado" name="loja_estado" maxlength="2" value="<?php echo e($_POST['loja_estado'] ?? ''); ?>" placeholder="UF">
                                </div>
                            </div>
                        </div>

                        <!-- Terms -->
                        <div class="form-check mb-4">
                            <input type="checkbox" class="form-check-input" id="termos" required>
                            <label class="form-check-label" for="termos" style="font-size: 0.85rem; color: var(--text-medium);">
                                Li e concordo com os <a href="#" style="color: var(--link-color);">Termos de Uso</a> e <a href="#" style="color: var(--link-color);">Política de Privacidade</a>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-criar-loja w-100">
                            <i class="bi bi-rocket-takeoff me-2"></i>Criar Minha Loja Grátis
                        </button>

                        <p class="text-center mt-3 mb-0" style="font-size: 0.85rem; color: var(--text-light);">
                            <i class="bi bi-shield-lock me-1"></i>
                            Seus dados estão seguros. Não compartilhamos com terceiros.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../templates/footer.php'; ?>
