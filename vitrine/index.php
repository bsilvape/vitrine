<?php
/**
 * Vitrine Online - Main Router
 * All requests go through this file
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Get the route
$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';

// Handle POST actions before rendering
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrf()) {
        http_response_code(403);
        die('CSRF token invalid');
    }

    // Add to cart
    if ($route === 'carrinho/adicionar') {
        $produto_id = $_POST['produto_id'] ?? null;
        $quantidade = (int)($_POST['quantidade'] ?? 1);

        if ($produto_id && addToCart($produto_id, $quantidade)) {
            setFlash('success', 'Produto adicionado ao carrinho!');
        } else {
            setFlash('danger', 'Erro ao adicionar produto ao carrinho.');
        }

        redirect('/carrinho');
    }

    // Remove from cart
    if (preg_match('/^carrinho\/remover\/(\d+)$/', $route, $matches)) {
        removeFromCart($matches[1]);
        setFlash('success', 'Produto removido do carrinho.');
        redirect('/carrinho');
    }

    // Toggle favorite
    if ($route === 'favorito/toggle') {
        requireLogin();

        $produto_id = $_POST['produto_id'] ?? null;
        $db = getDB();

        if ($produto_id) {
            $user = currentUser();

            // Check if already favorited
            $stmt = $db->prepare('SELECT id FROM favoritos WHERE user_id = ? AND produto_id = ?');
            $stmt->execute([$user['id'], $produto_id]);

            if ($stmt->fetch()) {
                $stmt = $db->prepare('DELETE FROM favoritos WHERE user_id = ? AND produto_id = ?');
                $stmt->execute([$user['id'], $produto_id]);
            } else {
                $stmt = $db->prepare('INSERT INTO favoritos (user_id, produto_id) VALUES (?, ?)');
                $stmt->execute([$user['id'], $produto_id]);
            }
        }

        redirect('/produto/' . $produto_id);
    }
}

// Route handling
$page = 'pages/404.php';

if ($route === '' || $route === 'home') {
    $page = 'pages/home.php';
} elseif ($route === 'login') {
    $page = 'pages/login.php';
} elseif ($route === 'registro') {
    $page = 'pages/registro.php';
} elseif ($route === 'registro-loja') {
    $page = 'pages/registro-loja.php';
} elseif ($route === 'logout') {
    logout();
} elseif ($route === 'produtos') {
    $page = 'pages/produtos.php';
} elseif (preg_match('/^produto\/(\d+)$/', $route, $matches)) {
    $_GET['id'] = $matches[1];
    $page = 'pages/produto-detalhe.php';
} elseif (preg_match('/^loja\/([a-zA-Z0-9_-]+)$/', $route, $matches)) {
    $_GET['slug'] = $matches[1];
    $page = 'pages/loja.php';
} elseif ($route === 'carrinho') {
    $page = 'pages/carrinho.php';
} elseif ($route === 'checkout') {
    requireLogin();
    $page = 'pages/checkout.php';
} elseif (strpos($route, 'admin/') === 0 || $route === 'admin') {
    requireRole('ADMIN');
    $subpage = ($route === 'admin') ? '' : substr($route, 6);

    if ($subpage === '' || $subpage === 'dashboard') {
        $page = 'pages/admin/dashboard.php';
    } elseif ($subpage === 'usuarios') {
        $page = 'pages/admin/usuarios.php';
    } elseif ($subpage === 'lojas') {
        $page = 'pages/admin/lojas.php';
    } elseif ($subpage === 'pedidos') {
        $page = 'pages/admin/pedidos.php';
    } elseif ($subpage === 'financeiro') {
        $page = 'pages/admin/financeiro.php';
    } elseif ($subpage === 'mensagens') {
        $page = 'pages/admin/mensagens.php';
    } elseif ($subpage === 'mensagem-detalhe') {
        $page = 'pages/admin/mensagem-detalhe.php';
    } elseif (preg_match('/^mensagem\/(\d+)$/', $subpage, $m)) {
        $_GET['id'] = $m[1];
        $page = 'pages/admin/mensagem-detalhe.php';
    } elseif ($subpage === 'configuracoes') {
        $page = 'pages/admin/configuracoes.php';
    }
} elseif (strpos($route, 'loja-admin/') === 0 || $route === 'loja-admin') {
    requireRole('LOJA_ADMIN');
    $subpage = ($route === 'loja-admin') ? '' : substr($route, 11);

    if ($subpage === '' || $subpage === 'dashboard') {
        $page = 'pages/loja-admin/dashboard.php';
    } elseif ($subpage === 'produtos') {
        $page = 'pages/loja-admin/produtos.php';
    } elseif ($subpage === 'produto/novo') {
        $page = 'pages/loja-admin/produto-form.php';
    } elseif (preg_match('/^produto\/editar\/(\d+)$/', $subpage, $m)) {
        $_GET['id'] = $m[1];
        $page = 'pages/loja-admin/produto-form.php';
    } elseif ($subpage === 'pedidos') {
        $page = 'pages/loja-admin/pedidos.php';
    } elseif (preg_match('/^pedido\/(\d+)$/', $subpage, $m)) {
        $_GET['id'] = $m[1];
        $page = 'pages/loja-admin/pedido-detalhe.php';
    } elseif ($subpage === 'cupons') {
        $page = 'pages/loja-admin/cupons.php';
    } elseif ($subpage === 'mensagens') {
        $page = 'pages/loja-admin/mensagens.php';
    } elseif ($subpage === 'mensagem-detalhe') {
        $page = 'pages/loja-admin/mensagem-detalhe.php';
    } elseif (preg_match('/^mensagem\/(\d+)$/', $subpage, $m)) {
        $_GET['id'] = $m[1];
        $page = 'pages/loja-admin/mensagem-detalhe.php';
    } elseif ($subpage === 'pedido-detalhe') {
        $page = 'pages/loja-admin/pedido-detalhe.php';
    } elseif ($subpage === 'financeiro') {
        $page = 'pages/loja-admin/financeiro.php';
    } elseif ($subpage === 'usuarios') {
        $page = 'pages/loja-admin/usuarios.php';
    } elseif ($subpage === 'categorias') {
        $page = 'pages/loja-admin/categorias.php';
    } elseif ($subpage === 'banners') {
        $page = 'pages/loja-admin/banners.php';
    } elseif ($subpage === 'configuracoes') {
        $page = 'pages/loja-admin/configuracoes.php';
    }
} elseif (strpos($route, 'cliente/') === 0) {
    requireLogin();
    $subpage = substr($route, 8);

    if ($subpage === 'pedidos') {
        $page = 'pages/cliente/pedidos.php';
    } elseif ($subpage === 'pedido-detalhe') {
        $page = 'pages/cliente/pedido-detalhe.php';
    } elseif (preg_match('/^pedido\/(\d+)$/', $subpage, $m)) {
        $_GET['id'] = $m[1];
        $page = 'pages/cliente/pedido-detalhe.php';
    } elseif ($subpage === 'perfil') {
        $page = 'pages/cliente/perfil.php';
    } elseif ($subpage === 'favoritos') {
        $page = 'pages/cliente/favoritos.php';
    }
} elseif ($route === 'api/cep') {
    // CEP lookup API (viacep proxy)
    header('Content-Type: application/json');

    $cep = preg_replace('/\D/', '', $_GET['cep'] ?? '');

    if (strlen($cep) === 8) {
        $response = @file_get_contents('https://viacep.com.br/ws/' . $cep . '/json/');

        if ($response) {
            echo $response;
            exit;
        }
    }

    echo json_encode(['erro' => true]);
    exit;
}

// Load page
if (file_exists(__DIR__ . '/' . $page)) {
    include __DIR__ . '/' . $page;
} else {
    include __DIR__ . '/pages/404.php';
}
