<?php
/**
 * Mercado Pago Webhook - Recebe notificações de pagamento
 * Confirma automaticamente pagamentos aprovados
 *
 * Configure no painel do Mercado Pago:
 * URL: https://seudominio.com/vitrine/api/mercadopago-webhook.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

// Log para debug (pode remover em produção)
$logFile = __DIR__ . '/../uploads/mp_webhook.log';

// Lê a notificação
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['type'])) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit;
}

// Só processa notificações de pagamento
if ($input['type'] !== 'payment') {
    http_response_code(200);
    echo json_encode(['status' => 'ignored', 'type' => $input['type']]);
    exit;
}

$paymentId = $input['data']['id'] ?? null;
if (!$paymentId) {
    http_response_code(200);
    echo json_encode(['status' => 'no_payment_id']);
    exit;
}

// Busca token do Mercado Pago
$db = getDB();
$configStmt = $db->query("SELECT mercado_pago_token FROM plataforma_configs LIMIT 1");
$config = $configStmt ? $configStmt->fetch() : null;
$accessToken = $config['mercado_pago_token'] ?? '';

if (!$accessToken) {
    http_response_code(200);
    echo json_encode(['status' => 'no_token']);
    exit;
}

// Consulta o pagamento na API do Mercado Pago
$ch = curl_init("https://api.mercadopago.com/v1/payments/{$paymentId}");
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $accessToken
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$response) {
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - Erro ao consultar payment {$paymentId}: HTTP {$httpCode}\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode(['status' => 'api_error']);
    exit;
}

$payment = json_decode($response, true);
$status = $payment['status'] ?? '';
$externalRef = $payment['external_reference'] ?? '';

// Extrai pagamento_id e loja_id do external_reference (formato: pag_123_loja_456)
preg_match('/pag_(\d+)_loja_(\d+)/', $externalRef, $matches);
$pagamentoId = $matches[1] ?? 0;
$lojaId = $matches[2] ?? 0;

if (!$pagamentoId) {
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - external_reference inválido: {$externalRef}\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode(['status' => 'invalid_reference']);
    exit;
}

// Log
@file_put_contents($logFile, date('Y-m-d H:i:s') . " - Payment {$paymentId} | Status: {$status} | Ref: {$externalRef}\n", FILE_APPEND);

// Se aprovado, marca como PAGO
if ($status === 'approved') {
    $formaPagamento = 'MERCADO_PAGO';
    $metodo = $payment['payment_method_id'] ?? '';
    if (stripos($metodo, 'pix') !== false) $formaPagamento = 'PIX (MP)';
    elseif (stripos($metodo, 'bolbradesco') !== false || stripos($metodo, 'boleto') !== false) $formaPagamento = 'BOLETO (MP)';
    elseif ($payment['payment_type_id'] === 'credit_card') $formaPagamento = 'CARTÃO (MP)';
    elseif ($payment['payment_type_id'] === 'debit_card') $formaPagamento = 'DÉBITO (MP)';

    $stmt = $db->prepare("
        UPDATE pagamentos_plano
        SET status = 'PAGO',
            data_pagamento = NOW(),
            forma_pagamento = ?,
            referencia = ?,
            observacao = ?
        WHERE id = ? AND loja_id = ? AND status = 'PENDENTE'
    ");
    $stmt->execute([
        $formaPagamento,
        'MP#' . $paymentId,
        'Pagamento confirmado automaticamente via Mercado Pago',
        $pagamentoId,
        $lojaId
    ]);

    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - CONFIRMADO pag_id={$pagamentoId} via {$formaPagamento}\n", FILE_APPEND);
}

http_response_code(200);
echo json_encode(['status' => 'processed', 'payment_status' => $status]);
