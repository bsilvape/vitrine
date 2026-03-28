# Vitrine Online - PHP Marketplace Setup

## Project Overview

Vitrine Online is a pure PHP marketplace platform designed for Hostinger shared hosting (PHP 8.3, MySQL). No frameworks used - just clean, production-ready PHP code.

**Features:**
- Multi-vendor marketplace with separate store fronts
- User authentication (customers, store admins, platform admin)
- Shopping cart and checkout system
- Order management
- Product catalog with categories
- Payment methods integration (PIX, Credit Card, Boleto)
- Rating and review system
- Favorites/wishlist
- Modern Bootstrap 5 UI

## Core Files Created

### Configuration
- `config.php` - Database, environment, and global settings
- `.htaccess` - URL rewriting and security headers

### Database & Auth
- `includes/db.php` - PDO singleton for database connections
- `includes/auth.php` - Login, registration, user validation functions
- `includes/functions.php` - Helper functions (formatting, cart, uploads, CSRF)

### Routing
- `index.php` - Main router handling all requests and route dispatching

### Templates
- `templates/header.php` - Navigation, flash messages, modern Bootstrap UI (~200 lines CSS)
- `templates/footer.php` - Footer, scripts, CEP auto-fill

### Pages (Sample)
- `pages/home.php` - Homepage
- `pages/login.php` - User login form
- `pages/registro.php` - User registration
- `pages/produtos.php` - Product listing
- `pages/produto-detalhe.php` - Product detail page
- `pages/loja.php` - Store/vendor page
- `pages/carrinho.php` - Shopping cart
- `pages/checkout.php` - Order creation
- `pages/404.php` - Error page

### Client Area
- `pages/cliente/pedidos.php` - Customer's orders
- `pages/cliente/favoritos.php` - Wishlist
- `pages/cliente/perfil.php` - User profile

### Admin Panels
- `pages/admin/dashboard.php` - Admin dashboard
- `pages/loja-admin/dashboard.php` - Store admin dashboard

### Utilities
- `setup.php` - Diagnostic tool for testing and initial setup

## Database Schema

The system uses these production tables:

```
users: id, nome, email, password, telefone, endereco, cidade, estado, cep, role, ativo, loja_id, remember_token, created_at, updated_at
lojas: id, nome, slug, descricao, logo_url, banner_url, telefone, email, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, mercado_pago_token, mercado_pago_public_key, pagseguro_email, pagseguro_token, aceita_pix, aceita_cartao, aceita_boleto, ativo, created_at, updated_at
produtos: id, nome, descricao, preco, preco_promocional, estoque, imagem_url, ativo, destaque, categoria_id, loja_id, created_at, updated_at
categorias: id, nome, icone
pedidos: id, user_id, loja_id, status, valor_total, forma_pagamento, endereco_entrega, observacao, cupom_codigo, desconto, created_at, updated_at
item_pedidos: id, pedido_id, produto_id, quantidade, preco_unitario, created_at
avaliacoes: id, user_id, produto_id, nota, comentario, created_at
cupons: id, loja_id, codigo, desconto_percent, ativo, validade, created_at
favoritos: id, user_id, produto_id, created_at
plataforma_configs: id, nome_plataforma, email_contato, telefone, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, mercado_pago_token, mercado_pago_public_key, pagseguro_email, pagseguro_token, aceita_pix, aceita_cartao, aceita_boleto, taxa_comissao, created_at, updated_at (SINGLE ROW)
mensagens: id, remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at
```

## Installation Steps

1. **Upload files** to your Hostinger hosting

2. **Create MySQL database** with the provided schema

3. **Configure database** in `config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'vitrine_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Create directories** with write permissions:
   - `uploads/` - For product images
   - `logs/` - For error logs

5. **Run setup.php** (optional):
   ```
   http://your-site/vitrine/setup.php
   ```
   This will:
   - Test database connection
   - Create missing directories
   - Update test user passwords (admin@vitrine.com, tech@vitrine.com, moda@vitrine.com)
   - Show table counts

6. **Test the application**:
   - Homepage: http://your-site/vitrine/
   - Login: http://your-site/vitrine/login
   - Setup page: http://your-site/vitrine/setup.php

7. **Remove setup.php** from production after testing

## Key Features

### Authentication
- Login with email/password
- User registration
- Role-based access (ADMIN, LOJA_ADMIN, CLIENTE)
- Session management
- CSRF protection on all forms

### Shopping
- Add products to cart (session-based)
- Update quantities, remove items
- Checkout with delivery address
- Multiple payment methods
- Order tracking

### Admin
- Dashboard with stats
- User management
- Store management
- Order management
- Platform configuration

### Store Admin
- Product management
- Order management
- Store configuration
- Store-specific dashboard

### Customer
- Order history
- Favorites/wishlist
- Product reviews
- Profile management

## Hosting Requirements

- PHP 8.3 or higher
- MySQL 5.7+
- mod_rewrite enabled (for .htaccess)
- Write permissions on `uploads/` and `logs/` directories

## Important Notes

1. **Security:**
   - All outputs escaped with `e()` function
   - CSRF tokens on all POST forms
   - Password hashing with bcrypt
   - Prepared statements for SQL queries

2. **Database Column Names:**
   - Users table uses 'nome' NOT 'name'
   - Orders table uses 'valor_total' NOT 'total'
   - All column names must match the production schema exactly

3. **File Structure:**
   - All PHP files require header inclusion before output
   - POST handlers must run BEFORE header inclusion
   - Use redirect() function for all redirects

4. **Session Cart:**
   - Shopping cart stored in $_SESSION
   - Automatically cleared after checkout
   - Persists across page loads for same session

5. **Images:**
   - Uploaded to `uploads/` directory
   - 5MB file size limit
   - Allowed types: jpg, jpeg, png, gif, webp

## Helper Functions

- `e($str)` - HTML escape output
- `formatMoney($val)` - Format as Brazilian Real
- `formatDate($date)` - Format date
- `formatDateTime($date)` - Format date and time
- `redirect($path)` - Redirect to URL
- `setFlash($type, $msg)` - Set flash message
- `getFlash()` - Get and clear flash message
- `csrfToken()` - Get CSRF token
- `csrfField()` - Get CSRF form field
- `verifyCsrf()` - Verify CSRF token
- `isLoggedIn()` - Check if user logged in
- `currentUser()` - Get current user info
- `requireLogin()` - Require login
- `requireRole($role)` - Require specific role
- `login($email, $senha)` - Login user
- `register(...)` - Register new user
- `getCart()` - Get shopping cart
- `addToCart($id, $qty)` - Add to cart
- `removeFromCart($id)` - Remove from cart
- `clearCart()` - Clear shopping cart
- `cartTotal()` - Get cart total
- `cartCount()` - Get item count
- `uploadImage($file)` - Upload product image
- `statusBadge($status)` - Get status badge HTML
- `slugify($str)` - Generate URL slug

## Routes

**Public:**
- `/` or `/home` - Homepage
- `/login` - Login page
- `/registro` - Registration page
- `/produtos` - Product listing
- `/produto/{id}` - Product details
- `/loja/{id}` - Store page
- `/carrinho` - Shopping cart
- `/api/cep` - CEP lookup (viacep proxy)

**Authenticated:**
- `/logout` - Logout
- `/checkout` - Checkout page
- `/cliente/pedidos` - My orders
- `/cliente/favoritos` - Favorites
- `/cliente/perfil` - Profile
- `/favorito/toggle` - Toggle favorite (POST)
- `/carrinho/adicionar` - Add to cart (POST)
- `/carrinho/remover/{id}` - Remove from cart (POST)

**Admin Only:**
- `/admin` - Admin dashboard
- `/admin/usuarios` - User management
- `/admin/lojas` - Store management
- `/admin/pedidos` - Order management
- `/admin/configuracoes` - Platform settings

**Store Admin Only:**
- `/loja-admin` - Store dashboard
- `/loja-admin/produtos` - Product management
- `/loja-admin/pedidos` - Store orders
- `/loja-admin/configuracoes` - Store settings

## Test Users (After Setup.php)

```
Admin User:
Email: admin@vitrine.com
Password: admin123

Store Admin 1:
Email: tech@vitrine.com
Password: loja123

Store Admin 2:
Email: moda@vitrine.com
Password: loja123
```

## Support

For issues or questions, check:
1. `logs/error.log` for PHP errors
2. `setup.php` diagnostic page for connection issues
3. Database schema matches production spec exactly
4. File permissions on `uploads/` and `logs/` directories

---

**Version:** 1.0.0  
**Last Updated:** 2026-03-27  
**PHP Version Required:** 8.3+  
**MySQL Version Required:** 5.7+
