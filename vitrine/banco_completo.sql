-- ================================================================
-- VITRINE ONLINE - BANCO DE DADOS COMPLETO
-- Criação de tabelas + Carga de dados demo
--
-- INSTRUÇÕES:
-- 1. Acesse o phpMyAdmin da Hostinger
-- 2. Selecione (ou crie) o banco de dados
-- 3. Vá na aba "SQL"
-- 4. Cole TODO este conteúdo e clique "Executar"
-- ================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- ================================================================
-- PARTE 1: CRIAÇÃO DAS TABELAS (DROP + CREATE)
-- ================================================================

-- =====================
-- 1. CATEGORIAS
-- =====================
DROP TABLE IF EXISTS categorias;
CREATE TABLE categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    icone VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 2. LOJAS
-- =====================
DROP TABLE IF EXISTS lojas;
CREATE TABLE lojas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    slug VARCHAR(150) DEFAULT NULL,
    descricao TEXT DEFAULT NULL,
    logo_url VARCHAR(500) DEFAULT NULL,
    banner_url VARCHAR(500) DEFAULT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    cep VARCHAR(10) DEFAULT NULL,
    endereco VARCHAR(255) DEFAULT NULL,
    bairro VARCHAR(100) DEFAULT NULL,
    cidade VARCHAR(100) DEFAULT NULL,
    estado VARCHAR(2) DEFAULT NULL,
    pix_tipo VARCHAR(20) DEFAULT NULL,
    pix_chave VARCHAR(150) DEFAULT NULL,
    pix_nome_titular VARCHAR(150) DEFAULT NULL,
    mercado_pago_token VARCHAR(255) DEFAULT NULL,
    mercado_pago_public_key VARCHAR(255) DEFAULT NULL,
    pagseguro_email VARCHAR(150) DEFAULT NULL,
    pagseguro_token VARCHAR(255) DEFAULT NULL,
    aceita_pix TINYINT(1) NOT NULL DEFAULT 0,
    aceita_cartao TINYINT(1) NOT NULL DEFAULT 0,
    aceita_boleto TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lojas_slug (slug),
    INDEX idx_lojas_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 3. USERS
-- =====================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    endereco VARCHAR(255) DEFAULT NULL,
    cidade VARCHAR(100) DEFAULT NULL,
    estado VARCHAR(2) DEFAULT NULL,
    cep VARCHAR(10) DEFAULT NULL,
    role ENUM('ADMIN','LOJA_ADMIN','CLIENTE') NOT NULL DEFAULT 'CLIENTE',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    loja_id INT UNSIGNED DEFAULT NULL,
    remember_token VARCHAR(100) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_role (role),
    INDEX idx_users_loja_id (loja_id),
    CONSTRAINT fk_users_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 4. PRODUTOS
-- =====================
DROP TABLE IF EXISTS produtos;
CREATE TABLE produtos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    descricao TEXT DEFAULT NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    preco_promocional DECIMAL(10,2) DEFAULT NULL,
    estoque INT NOT NULL DEFAULT 0,
    imagem_url VARCHAR(500) DEFAULT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    destaque TINYINT(1) NOT NULL DEFAULT 0,
    categoria_id INT UNSIGNED DEFAULT NULL,
    loja_id INT UNSIGNED NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_produtos_loja (loja_id),
    INDEX idx_produtos_categoria (categoria_id),
    INDEX idx_produtos_ativo (ativo),
    INDEX idx_produtos_destaque (destaque),
    CONSTRAINT fk_produtos_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE,
    CONSTRAINT fk_produtos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 5. PEDIDOS
-- =====================
DROP TABLE IF EXISTS pedidos;
CREATE TABLE pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    loja_id INT UNSIGNED DEFAULT NULL,
    status ENUM('PENDENTE','CONFIRMADO','PROCESSANDO','ENVIADO','ENTREGUE','CANCELADO') NOT NULL DEFAULT 'PENDENTE',
    valor_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    forma_pagamento VARCHAR(50) DEFAULT NULL,
    endereco_entrega TEXT DEFAULT NULL,
    observacao TEXT DEFAULT NULL,
    cupom_codigo VARCHAR(50) DEFAULT NULL,
    desconto DECIMAL(10,2) DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pedidos_user (user_id),
    INDEX idx_pedidos_loja (loja_id),
    INDEX idx_pedidos_status (status),
    INDEX idx_pedidos_created (created_at),
    CONSTRAINT fk_pedidos_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pedidos_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 6. ITEM_PEDIDOS
-- =====================
DROP TABLE IF EXISTS item_pedidos;
CREATE TABLE item_pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    preco_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_itens_pedido (pedido_id),
    INDEX idx_itens_produto (produto_id),
    CONSTRAINT fk_itens_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_itens_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 7. AVALIACOES
-- =====================
DROP TABLE IF EXISTS avaliacoes;
CREATE TABLE avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    nota TINYINT NOT NULL CHECK (nota BETWEEN 1 AND 5),
    comentario TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_avaliacoes_produto (produto_id),
    INDEX idx_avaliacoes_user (user_id),
    CONSTRAINT fk_avaliacoes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacoes_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 8. CUPONS
-- =====================
DROP TABLE IF EXISTS cupons;
CREATE TABLE cupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loja_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(50) NOT NULL,
    desconto_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    validade DATE DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cupons_loja (loja_id),
    INDEX idx_cupons_codigo (codigo),
    CONSTRAINT fk_cupons_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 9. FAVORITOS
-- =====================
DROP TABLE IF EXISTS favoritos;
CREATE TABLE favoritos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    produto_id INT UNSIGNED NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_favoritos (user_id, produto_id),
    INDEX idx_favoritos_user (user_id),
    INDEX idx_favoritos_produto (produto_id),
    CONSTRAINT fk_favoritos_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_favoritos_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 10. MENSAGENS
-- =====================
DROP TABLE IF EXISTS mensagens;
CREATE TABLE mensagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    remetente_id INT UNSIGNED NOT NULL,
    destinatario_id INT UNSIGNED NOT NULL,
    loja_id INT UNSIGNED DEFAULT NULL,
    assunto VARCHAR(200) NOT NULL,
    conteudo TEXT NOT NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mensagens_remetente (remetente_id),
    INDEX idx_mensagens_destinatario (destinatario_id),
    INDEX idx_mensagens_loja (loja_id),
    CONSTRAINT fk_mensagens_remetente FOREIGN KEY (remetente_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mensagens_destinatario FOREIGN KEY (destinatario_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mensagens_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================
-- 11. PLATAFORMA_CONFIGS (linha única)
-- =====================
DROP TABLE IF EXISTS plataforma_configs;
CREATE TABLE plataforma_configs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome_plataforma VARCHAR(150) DEFAULT 'Vitrine Online',
    email_contato VARCHAR(150) DEFAULT NULL,
    telefone VARCHAR(20) DEFAULT NULL,
    cep VARCHAR(10) DEFAULT NULL,
    endereco VARCHAR(255) DEFAULT NULL,
    bairro VARCHAR(100) DEFAULT NULL,
    cidade VARCHAR(100) DEFAULT NULL,
    estado VARCHAR(2) DEFAULT NULL,
    pix_tipo VARCHAR(20) DEFAULT NULL,
    pix_chave VARCHAR(150) DEFAULT NULL,
    pix_nome_titular VARCHAR(150) DEFAULT NULL,
    mercado_pago_token VARCHAR(255) DEFAULT NULL,
    mercado_pago_public_key VARCHAR(255) DEFAULT NULL,
    pagseguro_email VARCHAR(150) DEFAULT NULL,
    pagseguro_token VARCHAR(255) DEFAULT NULL,
    aceita_pix TINYINT(1) NOT NULL DEFAULT 0,
    aceita_cartao TINYINT(1) NOT NULL DEFAULT 0,
    aceita_boleto TINYINT(1) NOT NULL DEFAULT 0,
    taxa_comissao DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
-- PARTE 2: CARGA DE DADOS DEMO
-- ================================================================

-- =====================
-- CATEGORIAS (10)
-- =====================
INSERT INTO categorias (id, nome, icone) VALUES
(1, 'Eletrônicos', 'bi-cpu'),
(2, 'Moda Feminina', 'bi-handbag'),
(3, 'Moda Masculina', 'bi-briefcase'),
(4, 'Casa e Decoração', 'bi-house-heart'),
(5, 'Esportes', 'bi-trophy'),
(6, 'Beleza e Saúde', 'bi-heart-pulse'),
(7, 'Livros', 'bi-book'),
(8, 'Brinquedos', 'bi-controller'),
(9, 'Alimentos', 'bi-basket'),
(10, 'Automotivo', 'bi-car-front');

-- =====================
-- PLATAFORMA_CONFIGS (1 linha)
-- =====================
INSERT INTO plataforma_configs (id, nome_plataforma, email_contato, telefone, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, aceita_pix, aceita_cartao, aceita_boleto, taxa_comissao) VALUES
(1, 'Vitrine Online', 'contato@vitrineonline.com', '(11) 99999-0000', '01310-100', 'Av. Paulista, 1000', 'Bela Vista', 'São Paulo', 'SP', 'email', 'contato@vitrineonline.com', 'Vitrine Online LTDA', 1, 1, 1, 10.00);

-- =====================
-- LOJAS (5)
-- =====================
INSERT INTO lojas (id, nome, slug, descricao, logo_url, banner_url, telefone, email, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, aceita_pix, aceita_cartao, aceita_boleto, ativo) VALUES
(1, 'Tech Store', 'tech-store', 'A melhor loja de eletrônicos e gadgets. Samsung, Apple, Xiaomi, JBL e muito mais. Entrega rápida e garantia estendida.', NULL, NULL, '(11) 98888-1111', 'tech@vitrine.com', '01310-100', 'Av. Paulista, 500', 'Bela Vista', 'São Paulo', 'SP', 'cpf', '123.456.789-00', 'João Tech Silva', 1, 1, 0, 1),
(2, 'Moda Style', 'moda-style', 'Moda feminina e masculina com as últimas tendências. Roupas, calçados e acessórios. Frete grátis acima de R$ 199.', NULL, NULL, '(21) 97777-2222', 'moda@vitrine.com', '20040-020', 'Rua do Ouvidor, 100', 'Centro', 'Rio de Janeiro', 'RJ', 'email', 'moda@vitrine.com', 'Maria Moda Santos', 1, 1, 1, 1),
(3, 'Casa & Cia', 'casa-cia', 'Tudo para sua casa: decoração, móveis, utensílios de cozinha e organização. Transforme seu lar com estilo.', NULL, NULL, '(31) 96666-3333', 'casa@vitrine.com', '30130-000', 'Rua da Bahia, 200', 'Centro', 'Belo Horizonte', 'MG', 'telefone', '31966663333', 'Pedro Casa Oliveira', 1, 0, 1, 1),
(4, 'SportMax', 'sportmax', 'Artigos esportivos: tênis, roupas fitness, equipamentos e suplementos. Supere seus limites!', NULL, NULL, '(41) 95555-4444', 'sport@vitrine.com', '80060-000', 'Rua XV de Novembro, 300', 'Centro', 'Curitiba', 'PR', 'cpf', '987.654.321-00', 'Ana Sport Lima', 1, 1, 1, 1),
(5, 'Book World', 'book-world', 'Livraria online com milhares de títulos. Best-sellers, literatura, técnicos e infantis.', NULL, NULL, '(51) 94444-5555', 'book@vitrine.com', '90010-000', 'Rua dos Andradas, 400', 'Centro Histórico', 'Porto Alegre', 'RS', 'email', 'book@vitrine.com', 'Carlos Book Souza', 1, 0, 0, 1);

-- =====================
-- USERS (16)
-- Senhas: Admin=admin123 | Lojas=loja123 | Clientes=cliente123
-- =====================
INSERT INTO users (id, nome, email, password, telefone, endereco, cidade, estado, cep, role, ativo, loja_id) VALUES
-- Admin
(1, 'Administrador', 'admin@vitrine.com', '$2b$10$DNJGm6cdKgbNsmFvRYk6FOgTlHT32soMKV1f1bJeV1AfS0y0e1d2e', '(11) 99999-0000', 'Av. Paulista, 1000', 'São Paulo', 'SP', '01310-100', 'ADMIN', 1, NULL),
-- Loja Admins (senha: loja123)
(2, 'João Tech Silva', 'tech@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(11) 98888-1111', 'Av. Paulista, 500', 'São Paulo', 'SP', '01310-100', 'LOJA_ADMIN', 1, 1),
(3, 'Maria Moda Santos', 'moda@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(21) 97777-2222', 'Rua do Ouvidor, 100', 'Rio de Janeiro', 'RJ', '20040-020', 'LOJA_ADMIN', 1, 2),
(4, 'Pedro Casa Oliveira', 'casa@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(31) 96666-3333', 'Rua da Bahia, 200', 'Belo Horizonte', 'MG', '30130-000', 'LOJA_ADMIN', 1, 3),
(5, 'Ana Sport Lima', 'sport@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(41) 95555-4444', 'Rua XV de Novembro, 300', 'Curitiba', 'PR', '80060-000', 'LOJA_ADMIN', 1, 4),
(6, 'Carlos Book Souza', 'book@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(51) 94444-5555', 'Rua dos Andradas, 400', 'Porto Alegre', 'RS', '90010-000', 'LOJA_ADMIN', 1, 5),
-- Clientes (senha: cliente123)
(7, 'Lucas Pereira', 'lucas@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(11) 91111-1001', 'Rua Augusta, 200', 'São Paulo', 'SP', '01305-100', 'CLIENTE', 1, NULL),
(8, 'Fernanda Costa', 'fernanda@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(21) 92222-2002', 'Rua Copacabana, 50', 'Rio de Janeiro', 'RJ', '22020-001', 'CLIENTE', 1, NULL),
(9, 'Rafael Almeida', 'rafael@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(31) 93333-3003', 'Rua Sapucaí, 150', 'Belo Horizonte', 'MG', '30150-050', 'CLIENTE', 1, NULL),
(10, 'Juliana Martins', 'juliana@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(41) 94444-4004', 'Rua das Flores, 80', 'Curitiba', 'PR', '80020-010', 'CLIENTE', 1, NULL),
(11, 'Bruno Ferreira', 'bruno@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(51) 95555-5005', 'Rua da Praia, 300', 'Porto Alegre', 'RS', '90010-300', 'CLIENTE', 1, NULL),
(12, 'Camila Rodrigues', 'camila@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(61) 96666-6006', 'SQN 308, Bloco A', 'Brasília', 'DF', '70747-010', 'CLIENTE', 1, NULL),
(13, 'Diego Nascimento', 'diego@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(71) 97777-7007', 'Rua Chile, 25', 'Salvador', 'BA', '40015-170', 'CLIENTE', 1, NULL),
(14, 'Amanda Souza', 'amanda@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(85) 98888-8008', 'Av. Beira Mar, 1500', 'Fortaleza', 'CE', '60165-121', 'CLIENTE', 1, NULL),
(15, 'Thiago Lima', 'thiago@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(91) 99999-9009', 'Av. Presidente Vargas, 800', 'Belém', 'PA', '66017-000', 'CLIENTE', 1, NULL),
(16, 'Isabela Oliveira', 'isabela@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(48) 91010-1010', 'Rua Felipe Schmidt, 100', 'Florianópolis', 'SC', '88010-000', 'CLIENTE', 1, NULL);

-- =====================
-- PRODUTOS (30)
-- =====================
INSERT INTO produtos (id, nome, descricao, preco, preco_promocional, estoque, imagem_url, ativo, destaque, categoria_id, loja_id, created_at) VALUES
-- Tech Store (loja 1)
(1, 'Smartphone Samsung Galaxy S24', 'Tela Dynamic AMOLED 6.2", câmera tripla 50MP, Snapdragon 8 Gen 3, 8GB RAM, 256GB. IP68.', 4299.99, 3899.99, 25, 'https://placehold.co/400x400/232F3E/FF9900?text=Galaxy+S24', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 'Notebook Dell Inspiron 15', 'Intel Core i7 13ª geração, 16GB RAM DDR5, SSD 512GB, Full HD 15.6", Windows 11.', 5499.00, NULL, 15, 'https://placehold.co/400x400/232F3E/FF9900?text=Dell+Inspiron', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(3, 'Fone JBL Tune 520BT', 'Bluetooth, até 57h bateria, JBL Pure Bass, conexão multipoint, dobrável.', 249.90, 189.90, 80, 'https://placehold.co/400x400/232F3E/FF9900?text=JBL+520BT', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(4, 'Smart TV LG 55" 4K', '4K UHD, webOS, ThinQ AI, HDR10, Bluetooth, Wi-Fi, 3 HDMI. Processador α5 Gen6.', 2899.00, 2499.00, 10, 'https://placehold.co/400x400/232F3E/FF9900?text=TV+LG+55', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5, 'Tablet Apple iPad 10ª Geração', 'Chip A14 Bionic, Liquid Retina 10.9", 12MP, USB-C, Touch ID.', 3999.00, NULL, 20, 'https://placehold.co/400x400/232F3E/FF9900?text=iPad+10', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6, 'Mouse Logitech MX Master 3S', 'Sensor 8000 DPI, MagSpeed scroll, USB-C, conecta 3 dispositivos.', 599.90, 499.90, 35, 'https://placehold.co/400x400/232F3E/FF9900?text=MX+Master', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(7, 'Caixa de Som JBL Flip 6', 'Portátil, IP67 à prova d''água, 12h bateria, PartyBoost.', 699.00, 599.00, 40, 'https://placehold.co/400x400/232F3E/FF9900?text=JBL+Flip6', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),

-- Moda Style (loja 2)
(8, 'Vestido Longo Floral', 'Viscose leve, decote V, manga curta, cintura com elástico. P ao GG.', 189.90, 149.90, 30, 'https://placehold.co/400x400/E8D5B7/333?text=Vestido+Floral', 1, 1, 2, 2, DATE_SUB(NOW(), INTERVAL 29 DAY)),
(9, 'Bolsa Feminina Couro Sintético', 'Couro sintético premium. Bolso interno com zíper, alça regulável. Preta.', 159.90, NULL, 45, 'https://placehold.co/400x400/E8D5B7/333?text=Bolsa+Couro', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(10, 'Camisa Social Masculina Slim', 'Algodão com elastano, colarinho italiano. Branco, azul, rosa. P ao GG.', 129.90, 99.90, 60, 'https://placehold.co/400x400/E8D5B7/333?text=Camisa+Social', 1, 1, 3, 2, DATE_SUB(NOW(), INTERVAL 22 DAY)),
(11, 'Tênis Casual Feminino', 'Solado borracha, lona, palmilha macia. Branco, Rosa, Preto.', 199.90, 169.90, 50, 'https://placehold.co/400x400/E8D5B7/333?text=Tenis+Casual', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(12, 'Jaqueta Jeans Masculina', 'Lavagem média, bolsos com lapela, botões de metal. P ao GG.', 249.90, NULL, 25, 'https://placehold.co/400x400/E8D5B7/333?text=Jaqueta+Jeans', 1, 1, 3, 2, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(13, 'Conjunto Moletom Feminino', 'Jogger + cropped peluciado. Cinza, Preto, Rose.', 219.90, 179.90, 35, 'https://placehold.co/400x400/E8D5B7/333?text=Moletom+Set', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 8 DAY)),

-- Casa & Cia (loja 3)
(14, 'Jogo de Panelas Antiaderente 5pç', '5 peças revestimento cerâmico, cabos silicone.', 399.90, 329.90, 20, 'https://placehold.co/400x400/8FBC8F/fff?text=Jg+Panelas', 1, 1, 4, 3, DATE_SUB(NOW(), INTERVAL 27 DAY)),
(15, 'Luminária de Mesa LED', '3 níveis de intensidade, braço flexível, carregador wireless.', 189.90, NULL, 40, 'https://placehold.co/400x400/8FBC8F/fff?text=Luminaria+LED', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 23 DAY)),
(16, 'Kit Organização Closet 6pç', 'Caixas TNT com visor transparente. Cinza.', 89.90, 69.90, 55, 'https://placehold.co/400x400/8FBC8F/fff?text=Kit+Closet', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 19 DAY)),
(17, 'Quadro Decorativo Abstrato 60x80', 'Canvas alta qualidade, moldura MDF. 60x80cm.', 149.90, 119.90, 30, 'https://placehold.co/400x400/8FBC8F/fff?text=Quadro+Arte', 1, 1, 4, 3, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(18, 'Jogo Americano PVC 4pç', 'PVC trançado, resistente ao calor. Dourado.', 79.90, NULL, 70, 'https://placehold.co/400x400/8FBC8F/fff?text=Jogo+Americano', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 7 DAY)),

-- SportMax (loja 4)
(19, 'Tênis Nike Air Max 90', 'Amortecimento Air visível, couro e mesh. 38 ao 44.', 799.90, 649.90, 30, 'https://placehold.co/400x400/FF6B35/fff?text=Air+Max+90', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(20, 'Whey Protein Isolado 900g', '27g proteína/dose, baixo carb. Chocolate. 30 doses.', 159.90, 129.90, 100, 'https://placehold.co/400x400/FF6B35/fff?text=Whey+Protein', 1, 0, 6, 4, DATE_SUB(NOW(), INTERVAL 21 DAY)),
(21, 'Bola de Futebol Nike Strike', 'Aerowsculpt, 12 painéis, machine-stitched. Tamanho 5.', 189.90, NULL, 45, 'https://placehold.co/400x400/FF6B35/fff?text=Nike+Strike', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 16 DAY)),
(22, 'Corda de Pular Profissional', 'Rolamento esferas, cabo aço revestido, ajustável 3m.', 69.90, 49.90, 80, 'https://placehold.co/400x400/FF6B35/fff?text=Corda+Pular', 1, 0, 5, 4, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(23, 'Kit Halteres Emborrachados 20kg', '2 barras + anilhas 1kg, 2kg, 3kg. Borracha protetora.', 299.90, 249.90, 15, 'https://placehold.co/400x400/FF6B35/fff?text=Halteres+20kg', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(24, 'Garrafa Térmica Inox 750ml', 'Quente 12h, gelada 24h. Tampa com bico. Preta.', 89.90, 69.90, 65, 'https://placehold.co/400x400/FF6B35/fff?text=Garrafa+Inox', 1, 0, 5, 4, DATE_SUB(NOW(), INTERVAL 3 DAY)),

-- Book World (loja 5)
(25, 'Box Harry Potter Coleção Completa', '7 livros, edição capa dura. J.K. Rowling. Pôster exclusivo.', 349.90, 279.90, 20, 'https://placehold.co/400x400/4A90D9/fff?text=Box+HP', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 24 DAY)),
(26, 'O Poder do Hábito', 'Charles Duhigg. 408 páginas. Editora Objetiva.', 49.90, 39.90, 50, 'https://placehold.co/400x400/4A90D9/fff?text=Poder+Habito', 1, 0, 7, 5, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(27, 'Clean Code - Robert C. Martin', 'Código limpo e manutenível. Português. 425 páginas. Alta Books.', 89.90, 74.90, 35, 'https://placehold.co/400x400/4A90D9/fff?text=Clean+Code', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 17 DAY)),
(28, 'Sapiens - Yuval Noah Harari', 'Breve história da humanidade. 464 páginas. L&PM.', 59.90, NULL, 40, 'https://placehold.co/400x400/4A90D9/fff?text=Sapiens', 1, 0, 7, 5, DATE_SUB(NOW(), INTERVAL 13 DAY)),
(29, 'Kit Moleskine Caderno + Caneta', 'Caderno pautado capa dura 240pgs + caneta. Preto.', 199.90, 169.90, 25, 'https://placehold.co/400x400/4A90D9/fff?text=Moleskine+Kit', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(30, 'Kindle Paperwhite 16GB', 'Tela 6.8" antirreflexo, à prova d''água, iluminação ajustável.', 649.90, 549.90, 30, 'https://placehold.co/400x400/4A90D9/fff?text=Kindle+PW', 1, 1, 1, 5, DATE_SUB(NOW(), INTERVAL 4 DAY));

-- =====================
-- PEDIDOS (14)
-- =====================
INSERT INTO pedidos (id, user_id, loja_id, status, valor_total, forma_pagamento, endereco_entrega, observacao, cupom_codigo, desconto, created_at, updated_at) VALUES
(1, 7, 1, 'ENTREGUE', 4089.89, 'PIX', 'Rua Augusta, 200 - São Paulo/SP', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
(2, 8, 2, 'ENTREGUE', 319.80, 'CARTAO', 'Rua Copacabana, 50 - Rio de Janeiro/RJ', 'Embalar para presente', NULL, 0, DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY)),
(3, 9, 3, 'ENTREGUE', 399.80, 'BOLETO', 'Rua Sapucaí, 150 - Belo Horizonte/MG', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY)),
(4, 10, 4, 'ENTREGUE', 849.80, 'PIX', 'Rua das Flores, 80 - Curitiba/PR', NULL, 'SPORT10', 10, DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY)),
(5, 11, 5, 'ENTREGUE', 279.90, 'CARTAO', 'Rua da Praia, 300 - Porto Alegre/RS', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
(6, 12, 1, 'ENVIADO', 3899.99, 'PIX', 'SQN 308, Bloco A - Brasília/DF', 'Entregar no portão', NULL, 0, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 13, 2, 'ENVIADO', 429.80, 'CARTAO', 'Rua Chile, 25 - Salvador/BA', NULL, 'MODA20', 20, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8, 14, 4, 'ENVIADO', 699.80, 'PIX', 'Av. Beira Mar, 1500 - Fortaleza/CE', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9, 15, 3, 'CONFIRMADO', 269.80, 'BOLETO', 'Av. Presidente Vargas, 800 - Belém/PA', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 16, 5, 'CONFIRMADO', 624.70, 'CARTAO', 'Rua Felipe Schmidt, 100 - Florianópolis/SC', 'Mandar nota fiscal', 'BOOK15', 15, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW()),
(11, 7, 1, 'PENDENTE', 749.80, 'PIX', 'Rua Augusta, 200 - São Paulo/SP', NULL, NULL, 0, NOW(), NOW()),
(12, 8, 4, 'PENDENTE', 319.80, 'CARTAO', 'Rua Copacabana, 50 - Rio de Janeiro/RJ', NULL, NULL, 0, NOW(), NOW()),
(13, 9, 2, 'PENDENTE', 399.80, 'PIX', 'Rua Sapucaí, 150 - Belo Horizonte/MG', NULL, NULL, 0, NOW(), NOW()),
(14, 10, 1, 'CANCELADO', 5499.00, 'BOLETO', 'Rua das Flores, 80 - Curitiba/PR', 'Encontrei mais barato', NULL, 0, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY));

-- =====================
-- ITEM_PEDIDOS (24)
-- =====================
INSERT INTO item_pedidos (pedido_id, produto_id, quantidade, preco_unitario) VALUES
(1, 1, 1, 3899.99), (1, 3, 1, 189.90),
(2, 8, 1, 149.90), (2, 11, 1, 169.90),
(3, 14, 1, 329.90), (3, 16, 1, 69.90),
(4, 19, 1, 649.90), (4, 20, 1, 129.90),
(5, 25, 1, 279.90),
(6, 1, 1, 3899.99),
(7, 10, 2, 99.90), (7, 12, 1, 249.90),
(8, 19, 1, 649.90), (8, 24, 1, 69.90),
(9, 17, 1, 119.90), (9, 16, 2, 69.90),
(10, 27, 1, 74.90), (10, 28, 1, 59.90), (10, 29, 1, 169.90),
(11, 6, 1, 499.90), (11, 7, 1, 599.00),
(12, 22, 1, 49.90), (12, 23, 1, 249.90),
(13, 13, 1, 179.90), (13, 8, 1, 149.90),
(14, 2, 1, 5499.00);

-- =====================
-- AVALIACOES (19)
-- =====================
INSERT INTO avaliacoes (user_id, produto_id, nota, comentario, created_at) VALUES
(7, 1, 5, 'Celular incrível! Câmera muito boa e bateria dura o dia todo!', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(8, 1, 4, 'Muito bom, mas preço salgado. Excelente aparelho.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(9, 3, 5, 'Melhor fone nessa faixa de preço. Bateria absurda!', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(10, 4, 5, 'Imagem espetacular. webOS muito intuitivo.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(12, 1, 5, 'Melhor smartphone que já tive. Rápido e câmera profissional.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(11, 7, 4, 'Som potente para o tamanho. Podia ser mais barata.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 8, 5, 'Vestido lindo! Tecido gostoso e caimento perfeito!', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(13, 10, 4, 'Boa qualidade, tecido macio. Tamanho M ficou certinho.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 11, 4, 'Bonito e confortável. Bom para o dia a dia.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(13, 12, 5, 'Jaqueta linda! Material resistente, acabamento impecável.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9, 14, 5, 'Antiaderente de verdade, nada gruda! Vale cada centavo.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(9, 16, 4, 'Boa qualidade pelo preço. Organizou meu closet.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(15, 17, 5, 'Quadro bonito! Deu um toque especial na sala.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 19, 5, 'Air Max 90 é clássico! Confortável, material premium!', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(10, 20, 4, 'Bom whey, dissolve fácil, sabor agradável.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(14, 19, 5, 'Tênis perfeito! Uso pra correr e pra sair.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(11, 25, 5, 'Box HP lindo! Capa dura impecável. Presente perfeito.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(16, 27, 5, 'Obrigatório para todo programador! Mudou minha forma de codar.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(16, 28, 4, 'Leitura fascinante sobre a humanidade. Denso mas muito bom.', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- =====================
-- CUPONS (9)
-- =====================
INSERT INTO cupons (loja_id, codigo, desconto_percent, ativo, validade) VALUES
(1, 'TECH10', 10, 1, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(1, 'PRIMEIRACOMPRA', 15, 1, DATE_ADD(NOW(), INTERVAL 60 DAY)),
(2, 'MODA20', 20, 1, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(2, 'VERAO25', 25, 1, DATE_ADD(NOW(), INTERVAL 15 DAY)),
(3, 'CASA10', 10, 1, DATE_ADD(NOW(), INTERVAL 45 DAY)),
(4, 'SPORT10', 10, 1, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(4, 'FITNESS15', 15, 1, DATE_ADD(NOW(), INTERVAL 20 DAY)),
(5, 'BOOK15', 15, 1, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(5, 'LEITURA20', 20, 1, DATE_ADD(NOW(), INTERVAL 90 DAY));

-- =====================
-- FAVORITOS (19)
-- =====================
INSERT INTO favoritos (user_id, produto_id, created_at) VALUES
(7, 2, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(7, 4, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(7, 19, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(8, 8, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(8, 12, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(8, 25, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(9, 14, DATE_SUB(NOW(), INTERVAL 16 DAY)),
(9, 27, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(10, 19, DATE_SUB(NOW(), INTERVAL 13 DAY)),
(10, 1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(11, 25, DATE_SUB(NOW(), INTERVAL 11 DAY)),
(11, 7, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(12, 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(12, 30, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(13, 10, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(14, 19, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(15, 17, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(16, 27, NOW()),
(16, 29, NOW());

-- =====================
-- MENSAGENS (7)
-- =====================
INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at) VALUES
(1, 2, 1, 'Bem-vindo à Vitrine Online!', 'Olá João! Sua loja Tech Store foi aprovada. Já pode cadastrar seus produtos. Boas vendas!', 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(2, 1, 1, 'Re: Bem-vindo à Vitrine Online!', 'Obrigado! Já cadastrei os produtos. Como funciona a comissão e quando recebo?', 1, DATE_SUB(NOW(), INTERVAL 27 DAY)),
(1, 2, 1, 'Re: Re: Bem-vindo!', 'Comissão de 10% por venda. Pagamentos quinzenais via PIX. Acompanhe no painel financeiro.', 1, DATE_SUB(NOW(), INTERVAL 26 DAY)),
(1, 3, 2, 'Parabéns pelas vendas!', 'Olá Maria! Sua Moda Style está indo muito bem! Várias vendas na primeira semana!', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(3, 1, 2, 'Dúvida sobre frete', 'Como oferecer frete grátis para pedidos acima de R$199? Tem configuração?', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 5, 4, 'Promoção de Páscoa', 'Estamos organizando campanha de Páscoa. Quer participar com promoção especial?', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 1, 5, 'Solicitar destaque', 'Gostaria que o Box Harry Potter fosse destacado na home. É nosso mais vendido!', 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ================================================================
-- PRONTO! Banco criado e populado com sucesso.
--
-- ========== CREDENCIAIS ==========
-- Admin:      admin@vitrine.com    / admin123
-- Tech Store: tech@vitrine.com     / loja123
-- Moda Style: moda@vitrine.com     / loja123
-- Casa & Cia: casa@vitrine.com     / loja123
-- SportMax:   sport@vitrine.com    / loja123
-- Book World: book@vitrine.com     / loja123
-- Clientes:   lucas@email.com      / cliente123
--             fernanda@email.com   / cliente123
--             rafael@email.com     / cliente123
--             (todos os 10 clientes usam: cliente123)
--
-- ========== RESUMO ==========
-- 11 tabelas criadas
-- 10 categorias | 5 lojas | 30 produtos
-- 16 usuários | 14 pedidos | 26 itens
-- 19 avaliações | 9 cupons | 19 favoritos
-- 7 mensagens | 1 config plataforma
-- ================================================================
