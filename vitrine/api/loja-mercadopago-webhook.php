<?php
/**
 * Mercado Pago Webhook - Pagamentos de Pedidos (Loja)
 * Confirma automaticamente pedidos pagos via Mercado Pago
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

$logFile = __DIR__ . '/../uploads/mp_loja_webhook.log';
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || ($input['type'] ?? '') !== 'payment') {
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit;
}

$paymentId = $input['data']['id'] ?? null;
if (!$paymentId) {
    http_response_code(200);
    exit;
}

$db = getDB();

// We need to figure out which store's token to use
// First, let's try to get the payment info with a generic approach
// The external_reference contains: pedido_123_loja_456
// We'll query all stores with MP tokens and try each one

$lojasStmt = $db->query("SELECT id, mercado_pago_token FROM lojas WHERE mercado_pago_token IS NOT NULL AND mercado_pago_token != ''");
$lojas = $lojasStmt->fetchAll(PDO::FETCH_ASSOC);

$payment = null;
$matchedLojaId = null;

foreach ($lojas as $loja) {
    $ch = curl_init("https://api.mercadopago.com/v1/payments/{$paymentId}");
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $loja['mercado_pago_token']],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $payment = json_decode($response, true);
        $matchedLojaId = $loja['id'];
        break;
    }
}

if (!$payment) {
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - Payment {$paymentId} not found in any store\n", FILE_APPEND);
    http_response_code(200);
    exit;
}

$status = $payment['status'] ?? '';
$externalRef = $payment['external_reference'] ?? '';

preg_match('/pedido_(\d+)_loja_(\d+)/', $externalRef, $matches);
$pedidoId = $matches[1] ?? 0;
$lojaId = $matches[2] ?? 0;

@file_put_contents($logFile, date('Y-m-d H:i:s') . " - Payment {$paymentId} | Status: {$status} | Pedido: {$pedidoId} | Loja: {$lojaId}\n", FILE_APPEND);

if ($status === 'approved' && $pedidoId > 0) {
    $formaPag = 'MERCADO_PAGO';
    $metodo = $payment['payment_method_id'] ?? '';
    if (stripos($metodo, 'pix') !== false) $formaPag = 'PIX (MP)';
    elseif (stripos($metodo, 'bol') !== false) $formaPag = 'BOLETO (MP)';
    elseif ($payment['payment_type_id'] === 'credit_card') $formaPag = 'CARTÃO (MP)';
    elseif ($payment['payment_type_id'] === 'debit_card') $formaPag = 'DÉBITO (MP)';

    $stmt = $db->prepare("UPDATE pedidos SET status = 'CONFIRMADO', forma_pagamento = ? WHERE id = ? AND loja_id = ? AND status = 'PENDENTE'");
    $stmt->execute([$formaPag, $pedidoId, $lojaId]);

    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - CONFIRMADO pedido {$pedidoId} via {$formaPag}\n", FILE_APPEND);
}

http_response_code(200);
echo json_encode(['status' => 'processed']);
