<?php
/**
 * Mercado Pago Checkout Pro - Pagamento de pedido para a LOJA
 * Redireciona o cliente para o checkout do Mercado Pago da loja
 *
 * GET /api/loja-mercadopago-checkout.php?pedido_id=123
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirect('/login');
}

$pedidoId = (int)($_GET['pedido_id'] ?? 0);
$user = currentUser();
$db = getDB();

if (!$pedidoId) {
    setFlash('error', 'Pedido inválido.');
    redirect('/cliente/pedidos');
}

// Get order info
$pedStmt = $db->prepare("SELECT p.*, l.nome as loja_nome, l.mercado_pago_token FROM pedidos p JOIN lojas l ON p.loja_id = l.id WHERE p.id = ? AND p.user_id = ?");
$pedStmt->execute([$pedidoId, $user['id']]);
$pedido = $pedStmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    setFlash('error', 'Pedido não encontrado.');
    redirect('/cliente/pedidos');
}

$accessToken = $pedido['mercado_pago_token'] ?? '';
if (!$accessToken) {
    setFlash('warning', 'Esta loja não aceita pagamento via Mercado Pago. Utilize PIX ou combine com o vendedor.');
    redirect('/cliente/pedido/' . $pedidoId);
}

// Get order items
$itemsStmt = $db->prepare("
    SELECT ip.quantidade, ip.preco_unitario, pr.nome
    FROM item_pedidos ip
    JOIN produtos pr ON ip.produto_id = pr.id
    WHERE ip.pedido_id = ?
");
$itemsStmt->execute([$pedidoId]);
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Build MP items
$mpItems = [];
foreach ($items as $item) {
    $mpItems[] = [
        'title' => $item['nome'],
        'quantity' => (int)$item['quantidade'],
        'currency_id' => 'BRL',
        'unit_price' => (float)$item['preco_unitario']
    ];
}

// URL base
$siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'];

$preference = [
    'items' => $mpItems,
    'external_reference' => 'pedido_' . $pedidoId . '_loja_' . $pedido['loja_id'],
    'payer' => [
        'name' => $user['nome'],
        'email' => $user['email']
    ],
    'back_urls' => [
        'success' => $siteUrl . '/vitrine/cliente/pedido/' . $pedidoId . '?mp=sucesso',
        'failure' => $siteUrl . '/vitrine/cliente/pedido/' . $pedidoId . '?mp=falha',
        'pending' => $siteUrl . '/vitrine/cliente/pedido/' . $pedidoId . '?mp=pendente'
    ],
    'auto_return' => 'approved',
    'notification_url' => $siteUrl . '/vitrine/api/loja-mercadopago-webhook.php',
    'statement_descriptor' => mb_substr($pedido['loja_nome'], 0, 22)
];

// Call Mercado Pago API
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
curl_close($ch);

$data = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300 && isset($data['init_point'])) {
    // Save MP preference on order
    $db->prepare("UPDATE pedidos SET observacao = CONCAT(COALESCE(observacao,''), ' | MP Pref: " . ($data['id'] ?? '') . "') WHERE id = ?")
       ->execute([$pedidoId]);

    // Redirect to Mercado Pago checkout
    header('Location: ' . $data['init_point']);
    exit;
} else {
    setFlash('error', 'Não foi possível gerar o link de pagamento. Tente pagar via PIX ou combine com o vendedor.');
    redirect('/cliente/pedido/' . $pedidoId);
}
