<?php
/**
 * Helper Functions
 * Formatting, cart, flash messages, CSRF, uploads
 */

require_once __DIR__ . '/db.php';

/**
 * Format money to Brazilian Real format
 */
function formatMoney($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/**
 * Format date
 */
function formatDate($date) {
    if (!$date) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date('d/m/Y', $timestamp);
}

/**
 * Format date and time
 */
function formatDateTime($date) {
    if (!$date) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date('d/m/Y H:i', $timestamp);
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate CSRF token
 */
function csrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get CSRF field for forms
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/**
 * Verify CSRF token
 */
function verifyCsrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== csrfToken()) {
        setFlash('danger', 'Token de segurança inválido.');
        return false;
    }
    return true;
}

/**
 * Get shopping cart from session
 */
function getCart() {
    return $_SESSION['cart'] ?? [];
}

/**
 * Add item to cart
 */
function addToCart($produto_id, $quantidade = 1) {
    $db = getDB();

    // Get product info
    $stmt = $db->prepare('
        SELECT id, nome, preco, imagem_url, loja_id
        FROM produtos
        WHERE id = ? AND ativo = 1
    ');
    $stmt->execute([$produto_id]);
    $produto = $stmt->fetch();

    if (!$produto) {
        return false;
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Check if item already in cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['produto_id'] == $produto_id) {
            $item['quantidade'] += $quantidade;
            $found = true;
            break;
        }
    }

    if (!$found) {
        $_SESSION['cart'][] = [
            'produto_id' => $produto['id'],
            'nome' => $produto['nome'],
            'preco' => $produto['preco'],
            'imagem_url' => $produto['imagem_url'],
            'loja_id' => $produto['loja_id'],
            'quantidade' => $quantidade
        ];
    }

    return true;
}

/**
 * Remove item from cart
 */
function removeFromCart($produto_id) {
    if (!isset($_SESSION['cart'])) {
        return;
    }

    $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($produto_id) {
        return $item['produto_id'] != $produto_id;
    });
}

/**
 * Update cart item quantity
 */
function updateCartQty($produto_id, $quantidade) {
    if (!isset($_SESSION['cart'])) {
        return;
    }

    foreach ($_SESSION['cart'] as &$item) {
        if ($item['produto_id'] == $produto_id) {
            if ($quantidade <= 0) {
                removeFromCart($produto_id);
            } else {
                $item['quantidade'] = $quantidade;
            }
            break;
        }
    }
}

/**
 * Clear shopping cart
 */
function clearCart() {
    unset($_SESSION['cart']);
}

/**
 * Get cart total
 */
function cartTotal() {
    $total = 0;
    $cart = getCart();

    foreach ($cart as $item) {
        $total += $item['preco'] * $item['quantidade'];
    }

    return $total;
}

/**
 * Get cart item count
 */
function cartCount() {
    $count = 0;
    $cart = getCart();

    foreach ($cart as $item) {
        $count += $item['quantidade'];
    }

    return $count;
}

/**
 * Upload image file
 */
function uploadImage($file) {
    if (!isset($file['tmp_name']) || !$file['tmp_name']) {
        return null;
    }

    // Validate file
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
        return null;
    }

    // Create uploads directory if needed
    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0755, true);
    }

    // Generate unique filename
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $filepath = UPLOADS_DIR . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return UPLOADS_URL . $filename;
    }

    return null;
}

/**
 * HTML escape output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 */
function redirect($path) {
    header('Location: ' . SITE_URL . $path);
    exit;
}

/**
 * Get old form value (for repopulating forms)
 */
function old($field, $default = '') {
    if (isset($_POST[$field])) {
        return e($_POST[$field]);
    }
    return $default;
}

/**
 * Generate Bootstrap badge for order status
 */
function statusBadge($status) {
    $classes = [
        'PENDENTE' => 'bg-warning',
        'CONFIRMADO' => 'bg-info',
        'PROCESSANDO' => 'bg-primary',
        'ENVIADO' => 'bg-light text-dark',
        'ENTREGUE' => 'bg-success',
        'CANCELADO' => 'bg-danger'
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . $status . '</span>';
}

/**
 * Generate URL-safe slug
 */
function slugify($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = preg_replace('/[^\p{L}\p{N}]+/u', '-', $string);
    $string = trim($string, '-');
    return $string;
}
