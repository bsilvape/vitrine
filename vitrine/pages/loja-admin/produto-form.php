<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
requireRole('LOJA_ADMIN');
$lojaId = $_SESSION['user_loja_id'];

$produto = null;
$editMode = false;

// POST handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $categoria_id = (int)($_POST['categoria_id'] ?? 0);
    $preco = floatval($_POST['preco'] ?? 0);
    $preco_promocional = floatval($_POST['preco_promocional'] ?? 0);
    $estoque = (int)($_POST['estoque'] ?? 0);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $destaque = isset($_POST['destaque']) ? 1 : 0;

    if (!$nome || $preco <= 0) {
        $error = "Nome e preço são obrigatórios e o preço deve ser maior que zero.";
    } else {
        $db = getDB();
        $imagem_url = null;

        // Handle file upload
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/produtos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['imagem']['name']);
            $filePath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $filePath)) {
                $imagem_url = '/uploads/produtos/' . $fileName;
            }
        }

        if (isset($_GET['id'])) {
            // Update
            $produtoId = (int)$_GET['id'];
            if ($imagem_url) {
                $stmt = $db->prepare("UPDATE produtos SET nome = ?, descricao = ?, categoria_id = ?, preco = ?, preco_promocional = ?, estoque = ?, imagem_url = ?, ativo = ?, destaque = ? WHERE id = ? AND loja_id = ?");
                $stmt->execute([$nome, $descricao, $categoria_id, $preco, $preco_promocional, $estoque, $imagem_url, $ativo, $destaque, $produtoId, $lojaId]);
            } else {
                $stmt = $db->prepare("UPDATE produtos SET nome = ?, descricao = ?, categoria_id = ?, preco = ?, preco_promocional = ?, estoque = ?, ativo = ?, destaque = ? WHERE id = ? AND loja_id = ?");
                $stmt->execute([$nome, $descricao, $categoria_id, $preco, $preco_promocional, $estoque, $ativo, $destaque, $produtoId, $lojaId]);
            }
        } else {
            // Insert
            $stmt = $db->prepare("INSERT INTO produtos (nome, descricao, categoria_id, preco, preco_promocional, estoque, imagem_url, ativo, destaque, loja_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nome, $descricao, $categoria_id, $preco, $preco_promocional, $estoque, $imagem_url, $ativo, $destaque, $lojaId]);
        }
        redirect('/loja-admin/produtos');
    }
}

// Load product if editing
if (isset($_GET['id'])) {
    $produtoId = (int)$_GET['id'];
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM produtos WHERE id = ? AND loja_id = ?");
    $stmt->execute([$produtoId, $lojaId]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);
    $editMode = $produto !== false;
    if (!$editMode) {
        redirect('/loja-admin/produtos');
    }
}

$pageTitle = $editMode ? 'Editar Produto' : 'Novo Produto';

// Nav bar data
$db = getDB();
$user = currentUser();
$_lojaStmt = $db->prepare("SELECT nome FROM lojas WHERE id = ?");
$_lojaStmt->execute([$lojaId]);
$loja = $_lojaStmt->fetch();
$_msgStmt = $db->prepare("SELECT COUNT(*) as total FROM mensagens WHERE destinatario_id = ? AND lida = 0");
$_msgStmt->execute([$user['id']]);
$mensagensNaoLidas = $_msgStmt->fetch()['total'];

include __DIR__ . '/../../templates/header.php';
?>


<!-- Loja-Admin Nav Bar -->
<div class="admin-nav bg-white border-bottom mb-4 py-2">
    <div class="container-fluid">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold me-3" style="color: var(--navbar-bg); font-size: 1.1rem;">
                <i class="bi bi-shop me-1" style="color: var(--accent-color)"></i>
                <?php echo e($loja['nome'] ?? 'Minha Loja'); ?>
            </span>
            <div class="nav nav-pills gap-1">
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a class="nav-link active" href="<?php echo SITE_URL; ?>/loja-admin/produtos"><i class="bi bi-box"></i> Produtos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/categorias"><i class="bi bi-tags"></i> Categorias</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/pedidos"><i class="bi bi-bag-check"></i> Pedidos</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/cupons"><i class="bi bi-tag"></i> Cupons</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/financeiro"><i class="bi bi-cash-coin"></i> Financeiro</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/usuarios"><i class="bi bi-people"></i> Usuários</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/mensagens">
                    <i class="bi bi-chat-dots"></i> Mensagens
                    <?php if ($mensagensNaoLidas > 0): ?>
                        <span class="badge bg-danger"><?php echo $mensagensNaoLidas; ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/banners"><i class="bi bi-card-image"></i> Banners</a>
                <a class="nav-link" href="<?php echo SITE_URL; ?>/loja-admin/configuracoes"><i class="bi bi-gear"></i> Configurações</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0"><?php echo $editMode ? 'Editar Produto' : 'Novo Produto'; ?></h1>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card border-0 shadow-sm p-4">
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="nome" class="form-label">Nome do Produto *</label>
                <input type="text" class="form-control" id="nome" name="nome" required value="<?php echo htmlspecialchars($produto['nome'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label for="categoria_id" class="form-label">Categoria</label>
                <select class="form-select" id="categoria_id" name="categoria_id">
                    <option value="0">Selecione uma categoria</option>
                    <?php
                    $db = getDB();
                    $stmt = $db->query("SELECT id, nome FROM categorias ORDER BY nome");
                    while ($cat = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($produto) && $produto['categoria_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nome']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label for="descricao" class="form-label">Descrição</label>
            <textarea class="form-control" id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($produto['descricao'] ?? ''); ?></textarea>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label for="preco" class="form-label">Preço *</label>
                <input type="number" class="form-control" id="preco" name="preco" step="0.01" required value="<?php echo $produto['preco'] ?? ''; ?>">
            </div>
            <div class="col-md-3">
                <label for="preco_promocional" class="form-label">Preço Promocional</label>
                <input type="number" class="form-control" id="preco_promocional" name="preco_promocional" step="0.01" value="<?php echo $produto['preco_promocional'] ?? ''; ?>">
            </div>
            <div class="col-md-3">
                <label for="estoque" class="form-label">Estoque</label>
                <input type="number" class="form-control" id="estoque" name="estoque" min="0" value="<?php echo $produto['estoque'] ?? '0'; ?>">
            </div>
        </div>

        <div class="mb-3">
            <label for="imagem" class="form-label">Imagem do Produto</label>
            <?php if (isset($produto) && $produto['imagem_url']): ?>
                <div class="mb-2">
                    <img src="<?php echo htmlspecialchars($produto['imagem_url']); ?>" alt="Imagem atual" style="max-width: 200px; max-height: 200px; border-radius: 4px;">
                </div>
            <?php endif; ?>
            <input type="file" class="form-control" id="imagem" name="imagem" accept="image/*">
            <small class="text-muted">Formatos aceitos: JPG, PNG, GIF. Tamanho máximo: 5MB</small>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ativo" name="ativo" <?php echo (!isset($produto) || $produto['ativo']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="ativo">
                        Produto Ativo
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="destaque" name="destaque" <?php echo (isset($produto) && $produto['destaque']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="destaque">
                        Destaque na Loja
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle"></i> <?php echo $editMode ? 'Atualizar' : 'Criar'; ?>
            </button>
            <a href="produtos.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
