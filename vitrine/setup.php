<?php
/**
 * Vitrine Online - Setup & Diagnostic Tool
 * Tests database connection, creates directories, updates test credentials
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$diagnostics = [];
$errors = [];
$warnings = [];

// Test database connection
try {
    $db = getDB();
    $diagnostics[] = [
        'name' => 'Conexão com Banco de Dados',
        'status' => 'success',
        'message' => 'Conectado com sucesso'
    ];

    // Get table counts
    $tables = [
        'users' => 'Usuários',
        'lojas' => 'Lojas',
        'produtos' => 'Produtos',
        'categorias' => 'Categorias',
        'pedidos' => 'Pedidos',
        'item_pedidos' => 'Itens de Pedidos',
        'cupons' => 'Cupons',
        'favoritos' => 'Favoritos',
        'avaliacoes' => 'Avaliações',
        'mensagens' => 'Mensagens',
        'plataforma_configs' => 'Configurações da Plataforma'
    ];

    $tableCounts = [];
    foreach ($tables as $table => $label) {
        try {
            $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            $tableCounts[$label] = $result['count'] ?? 0;
        } catch (Exception $e) {
            $tableCounts[$label] = 'Erro ao contar';
        }
    }

    $diagnostics[] = [
        'name' => 'Tabelas do Banco de Dados',
        'status' => 'info',
        'message' => 'Contagem de registros',
        'data' => $tableCounts
    ];

    // Update test user passwords
    $testUsers = [
        'admin@vitrine.com' => 'admin123',
        'tech@vitrine.com' => 'loja123',
        'moda@vitrine.com' => 'loja123'
    ];

    $updatedUsers = [];
    foreach ($testUsers as $email => $newPassword) {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare('UPDATE users SET password = ? WHERE email = ?');
            $result = $stmt->execute([$hashedPassword, $email]);

            if ($result) {
                $updatedUsers[] = "$email (senha: $newPassword)";
            }
        } catch (Exception $e) {
            $warnings[] = "Não foi possível atualizar senha de $email";
        }
    }

    if (!empty($updatedUsers)) {
        $diagnostics[] = [
            'name' => 'Contas de Teste',
            'status' => 'success',
            'message' => 'Senhas atualizadas com sucesso',
            'data' => $updatedUsers
        ];
    }

} catch (Exception $e) {
    $errors[] = [
        'name' => 'Conexão com Banco de Dados',
        'message' => 'Erro: ' . $e->getMessage()
    ];
}

// Check directories
$directories = [
    'uploads',
    'logs'
];

foreach ($directories as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (!is_dir($path)) {
        if (mkdir($path, 0755, true)) {
            $diagnostics[] = [
                'name' => "Diretório: $dir",
                'status' => 'success',
                'message' => 'Criado com sucesso'
            ];
        } else {
            $errors[] = [
                'name' => "Diretório: $dir",
                'message' => 'Não foi possível criar o diretório'
            ];
        }
    } else {
        $diagnostics[] = [
            'name' => "Diretório: $dir",
            'status' => 'success',
            'message' => 'Já existe'
        ];
    }
}

// Check file permissions
$diagnostics[] = [
    'name' => 'Permissões de Arquivo',
    'status' => 'info',
    'message' => 'Verifique se uploads/ e logs/ são writable'
];

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vitrine Online - Setup & Diagnóstico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }

        .container {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 3rem;
        }

        h1 {
            color: #667eea;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        .diagnostic-item {
            border-left: 4px solid #ddd;
            padding: 1.5rem;
            margin-bottom: 1rem;
            background: #f9f9f9;
            border-radius: 0.5rem;
        }

        .diagnostic-item.success {
            border-left-color: #10b981;
            background: #f0fdf4;
        }

        .diagnostic-item.error {
            border-left-color: #ef4444;
            background: #fef2f2;
        }

        .diagnostic-item.warning {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }

        .diagnostic-item.info {
            border-left-color: #3b82f6;
            background: #eff6ff;
        }

        .diagnostic-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .diagnostic-message {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-badge.success {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.error {
            background: #fee2e2;
            color: #7f1d1d;
        }

        .status-badge.warning {
            background: #fef3c7;
            color: #78350f;
        }

        .status-badge.info {
            background: #dbeafe;
            color: #1e3a8a;
        }

        .data-list {
            margin-top: 0.75rem;
            padding-left: 1.5rem;
        }

        .data-list li {
            color: #555;
            margin-bottom: 0.25rem;
            font-size: 0.95rem;
        }

        .data-table {
            margin-top: 1rem;
            font-size: 0.95rem;
        }

        .data-table td {
            padding: 0.5rem;
            border-bottom: 1px solid #eee;
        }

        .data-table td:first-child {
            font-weight: 500;
            color: #333;
        }

        .data-table td:last-child {
            text-align: right;
            color: #667eea;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <i class="bi bi-tools"></i> Vitrine Online - Setup & Diagnóstico
        </h1>

        <?php if (!empty($errors)): ?>
            <div class="mt-4">
                <h3 class="text-danger mb-3"><i class="bi bi-exclamation-circle"></i> Erros Encontrados</h3>
                <?php foreach ($errors as $error): ?>
                    <div class="diagnostic-item error">
                        <div class="diagnostic-title">
                            <i class="bi bi-x-circle"></i>
                            <?php echo htmlspecialchars($error['name']); ?>
                        </div>
                        <div class="diagnostic-message"><?php echo htmlspecialchars($error['message']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($warnings)): ?>
            <div class="mt-4">
                <h3 class="text-warning mb-3"><i class="bi bi-exclamation-triangle"></i> Avisos</h3>
                <?php foreach ($warnings as $warning): ?>
                    <div class="alert alert-warning mb-2" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($warning); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <h3 class="mb-3"><i class="bi bi-check-circle"></i> Diagnóstico</h3>
            <?php foreach ($diagnostics as $diag): ?>
                <div class="diagnostic-item <?php echo $diag['status']; ?>">
                    <div class="diagnostic-title">
                        <?php if ($diag['status'] === 'success'): ?>
                            <i class="bi bi-check-circle"></i>
                        <?php elseif ($diag['status'] === 'error'): ?>
                            <i class="bi bi-x-circle"></i>
                        <?php elseif ($diag['status'] === 'warning'): ?>
                            <i class="bi bi-exclamation-triangle"></i>
                        <?php else: ?>
                            <i class="bi bi-info-circle"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($diag['name']); ?>
                        <span class="status-badge <?php echo $diag['status']; ?>" style="margin-left: auto;">
                            <?php echo ucfirst($diag['status']); ?>
                        </span>
                    </div>
                    <div class="diagnostic-message"><?php echo htmlspecialchars($diag['message']); ?></div>

                    <?php if (!empty($diag['data']) && is_array($diag['data'])): ?>
                        <?php if (isset($diag['data'][0]) && is_string($diag['data'][0])): ?>
                            <!-- Simple list -->
                            <ul class="data-list">
                                <?php foreach ($diag['data'] as $item): ?>
                                    <li><?php echo htmlspecialchars($item); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <!-- Table format -->
                            <table class="data-table w-100">
                                <tbody>
                                    <?php foreach ($diag['data'] as $key => $value): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($key); ?></td>
                                            <td><?php echo is_numeric($value) ? number_format($value, 0, ',', '.') : htmlspecialchars($value); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-5 pt-4 border-top">
            <div class="alert alert-info mb-3" role="alert">
                <i class="bi bi-info-circle"></i>
                <strong>Próximos passos:</strong>
                <ul class="mb-0 mt-2">
                    <li>Verificar credenciais do banco de dados em <code>config.php</code></li>
                    <li>Garantir que os diretórios <code>uploads/</code> e <code>logs/</code> têm permissão de escrita</li>
                    <li>Remover este arquivo <code>setup.php</code> do servidor em produção</li>
                    <li>Usar <code>.htaccess</code> para proteger diretórios sensíveis</li>
                    <li>Configurar as tabelas do banco de dados com o schema fornecido</li>
                </ul>
            </div>

            <div class="text-center mt-4">
                <a href="<?php echo SITE_URL; ?>/" class="btn btn-primary btn-lg">
                    <i class="bi bi-arrow-right"></i> Ir para Home
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
