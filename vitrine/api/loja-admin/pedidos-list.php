<?php
/**
 * API: Lista pedidos da loja (loja-admin)
 * GET /api/loja-admin/pedidos-list.php?status=PENDENTE
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Require LOJA_ADMIN role
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'LOJA_ADMIN') {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

$lojaId = $_SESSION['user_loja_id'] ?? null;

if (!$lojaId) {
    echo json_encode([]);
    exit;
}

$db = getDB();

$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT p.id, p.status, p.valor_total, p.forma_pagamento, p.created_at,
           u.nome AS cliente
    FROM pedidos p
    LEFT JOIN users u ON u.id = p.user_id
    WHERE p.loja_id = ?
";
$params = [$lojaId];

if (!empty($statusFilter)) {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY p.created_at DESC LIMIT 100";

try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($pedidos);
} catch (Exception $e) {
    error_log('pedidos-list API error: ' . $e->getMessage());
    echo json_encode([]);
}
