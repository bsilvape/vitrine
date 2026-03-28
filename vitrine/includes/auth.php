<?php
/**
 * Authentication Module
 * Login, logout, user validation
 */

require_once __DIR__ . '/db.php';

/**
 * Login user by email and password
 */
function login($email, $senha) {
    $db = getDB();

    try {
        $stmt = $db->prepare('SELECT id, nome, email, password, role, loja_id FROM users WHERE email = ? AND ativo = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        if (!password_verify($senha, $user['password'])) {
            return false;
        }

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nome'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_loja_id'] = $user['loja_id'];

        return true;
    } catch (Exception $e) {
        error_log('Login error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Logout user
 */
function logout() {
    session_destroy();
    redirect('/login');
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user info
 */
function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nome' => $_SESSION['user_name'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'role' => $_SESSION['user_role'] ?? null,
        'loja_id' => $_SESSION['user_loja_id'] ?? null,
    ];
}

/**
 * Require user to be logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Save current URL to redirect back after login
        $currentRoute = $_GET['route'] ?? '';
        if ($currentRoute) {
            $_SESSION['redirect_after_login'] = '/' . $currentRoute;
        }
        setFlash('warning', 'Faça login para continuar.');
        redirect('/login');
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if ($_SESSION['user_role'] !== $role) {
        setFlash('danger', 'Você não tem permissão para acessar essa página.');
        redirect('/');
    }
}

/**
 * Require one of multiple roles
 */
function requireRoles($roles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles)) {
        setFlash('danger', 'Você não tem permissão para acessar essa página.');
        redirect('/');
    }
}

/**
 * Check if admin
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'ADMIN';
}

/**
 * Check if loja admin
 */
function isLojaAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'LOJA_ADMIN';
}

/**
 * Check if regular customer
 */
function isCliente() {
    return isLoggedIn() && $_SESSION['user_role'] === 'CLIENTE';
}

/**
 * Register new user (customer)
 */
function register($nome, $email, $senha, $telefone, $cep, $endereco, $cidade, $estado) {
    $db = getDB();

    try {
        // Check if email exists
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Este email já está cadastrado.'];
        }

        // Hash password
        $hashedPassword = password_hash($senha, PASSWORD_BCRYPT);

        // Insert user
        $stmt = $db->prepare('
            INSERT INTO users (nome, email, password, telefone, cep, endereco, cidade, estado, role, ativo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        $stmt->execute([
            $nome,
            $email,
            $hashedPassword,
            $telefone,
            $cep,
            $endereco,
            $cidade,
            $estado,
            'CLIENTE',
            1
        ]);

        return ['success' => true, 'message' => 'Usuário registrado com sucesso!'];
    } catch (Exception $e) {
        error_log('Registration error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Erro ao registrar usuário.'];
    }
}

/**
 * Register new store owner (creates loja + user as LOJA_ADMIN)
 */
function registerLoja($nome, $email, $senha, $telefone, $loja_nome, $loja_descricao, $loja_telefone, $loja_cep, $loja_endereco, $loja_bairro, $loja_cidade, $loja_estado) {
    $db = getDB();

    try {
        // Check if email exists
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Este email já está cadastrado.'];
        }

        $db->beginTransaction();

        // Create slug from store name
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $loja_nome), '-'));
        // Check slug uniqueness
        $stmt = $db->prepare('SELECT id FROM lojas WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug = $slug . '-' . time();
        }

        // Create the store
        $stmt = $db->prepare('
            INSERT INTO lojas (nome, slug, descricao, telefone, email, cep, endereco, bairro, cidade, estado, aceita_pix, ativo, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, NOW())
        ');
        $stmt->execute([
            $loja_nome,
            $slug,
            $loja_descricao,
            $loja_telefone ?: $telefone,
            $email,
            $loja_cep,
            $loja_endereco,
            $loja_bairro,
            $loja_cidade,
            $loja_estado
        ]);
        $lojaId = $db->lastInsertId();

        // Hash password
        $hashedPassword = password_hash($senha, PASSWORD_BCRYPT);

        // Create user as LOJA_ADMIN linked to the store
        $stmt = $db->prepare('
            INSERT INTO users (nome, email, password, telefone, cidade, estado, role, ativo, loja_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        $stmt->execute([
            $nome,
            $email,
            $hashedPassword,
            $telefone,
            $loja_cidade,
            $loja_estado,
            'LOJA_ADMIN',
            1,
            $lojaId
        ]);

        $db->commit();

        return ['success' => true, 'message' => 'Loja criada com sucesso!', 'loja_id' => $lojaId];
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Store registration error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Erro ao criar a loja. Tente novamente.'];
    }
}
