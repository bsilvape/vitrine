<?php
/**
 * Mercado Pago Checkout Pro - Gera link de pagamento
 * Usa a API v1 do Mercado Pago com cURL (sem Composer/SDK)
 *
 * Endpoint: POST /api/mercadopago-checkout.php
 * Body JSON: { pagamento_id, valor, descricao, loja_id }
 * Retorna: { checkout_url } ou { error }
 */

header('Content-Type: application/json');

// Bootstrap mínimo
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verifica se o usuário está logado
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

// Lê o body JSON
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos']);
    exit;
}

$pagamentoId = (int)($input['pagamento_id'] ?? 0);
$valor = floatval($input['valor'] ?? 0);
$descricao = trim($input['descricao'] ?? 'Assinatura Vitrine Online');
$lojaId = (int)($input['loja_id'] ?? 0);

if ($pagamentoId <= 0 || $valor <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Pagamento ou valor inválido']);
    exit;
}

// Busca token do Mercado Pago nas configs da plataforma
$db = getDB();
$configStmt = $db->query("SELECT mercado_pago_token FROM plataforma_configs LIMIT 1");
$config = $configStmt ? $configStmt->fetch() : null;
$accessToken = $config['mercado_pago_token'] ?? '';

if (!$accessToken) {
    http_response_code(500);
    echo json_encode(['error' => 'Mercado Pago não configurado. Contate o administrador.']);
    exit;
}

// Verifica que o pagamento pertence à loja do usuário
$user = currentUser();
$userLojaId = $user['loja_id'] ?? 0;

if ($lojaId > 0 && $userLojaId != $lojaId) {
    http_response_code(403);
    echo json_encode(['error' => 'Sem permissão para este pagamento']);
    exit;
}

$checkStmt = $db->prepare("SELECT id, status FROM pagamentos_plano WHERE id = ? AND loja_id = ? AND status = 'PENDENTE'");
$checkStmt->execute([$pagamentoId, $lojaId]);
$pagamento = $checkStmt->fetch();

if (!$pagamento) {
    http_response_code(404);
    echo json_encode(['error' => 'Cobrança não encontrada ou já paga']);
    exit;
}

// URL base do site
$siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'];

// Monta a preference do Mercado Pago (Checkout Pro)
$preference = [
    'items' => [
        [
            'id' => 'assinatura-' . $pagamentoId,
            'title' => $descricao,
            'quantity' => 1,
            'currency_id' => 'BRL',
            'unit_price' => (float)$valor
        ]
    ],
    'external_reference' => 'pag_' . $pagamentoId . '_loja_' . $lojaId,
    'back_urls' => [
        'success' => $siteUrl . '/vitrine/loja-admin/financeiro?status=sucesso',
        'failure' => $siteUrl . '/vitrine/loja-admin/financeiro?status=falha',
        'pending' => $siteUrl . '/vitrine/loja-admin/financeiro?status=pendente'
    ],
    'auto_return' => 'approved',
    'notification_url' => $siteUrl . '/vitrine/api/mercadopago-webhook.php',
    'statement_descriptor' => 'VITRINE ONLINE',
    'payment_methods' => [
        'installments' => 1
    ]
];

// Chama a API do Mercado Pago via cURL
$ch = curl_init('https://api.mercadopago.com/checkout/preferences');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($preference),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro de conexão com Mercado Pago']);
    exit;
}

$data = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300 && isset($data['init_point'])) {
    // Salva a referência do MP no pagamento
    $updateStmt = $db->prepare("UPDATE pagamentos_plano SET referencia = ?, observacao = 'Link MP gerado' WHERE id = ?");
    $updateStmt->execute(['mp_pref_' . ($data['id'] ?? ''), $pagamentoId]);

    echo json_encode([
        'checkout_url' => $data['init_point'],
        'sandbox_url' => $data['sandbox_init_point'] ?? null,
        'preference_id' => $data['id'] ?? null
    ]);
} else {
    http_response_code(500);
    $errorMsg = $data['message'] ?? 'Erro ao criar preferência no Mercado Pago';
    echo json_encode(['error' => $errorMsg]);
}
