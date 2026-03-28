-- ============================================
-- VITRINE ONLINE - CARGA DE DADOS DEMO
-- Execute este SQL no phpMyAdmin da Hostinger
-- ============================================

-- =====================
-- 1. CATEGORIAS
-- =====================
DELETE FROM categorias;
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
-- 2. CONFIGURAÇÕES DA PLATAFORMA
-- =====================
DELETE FROM plataforma_configs;
INSERT INTO plataforma_configs (id, nome_plataforma, email_contato, telefone, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, aceita_pix, aceita_cartao, aceita_boleto, taxa_comissao, created_at, updated_at) VALUES
(1, 'Vitrine Online', 'contato@vitrineonline.com', '(11) 99999-0000', '01310-100', 'Av. Paulista, 1000', 'Bela Vista', 'São Paulo', 'SP', 'email', 'contato@vitrineonline.com', 'Vitrine Online LTDA', 1, 1, 1, 10.00, NOW(), NOW());

-- =====================
-- 3. LOJAS
-- =====================
DELETE FROM lojas;
INSERT INTO lojas (id, nome, slug, descricao, logo_url, banner_url, telefone, email, cep, endereco, bairro, cidade, estado, pix_tipo, pix_chave, pix_nome_titular, aceita_pix, aceita_cartao, aceita_boleto, ativo, created_at, updated_at) VALUES
(1, 'Tech Store', 'tech-store', 'A melhor loja de eletrônicos e gadgets. Trabalhamos com as principais marcas: Samsung, Apple, Xiaomi, JBL e muito mais. Entrega rápida e garantia estendida.', NULL, NULL, '(11) 98888-1111', 'tech@vitrine.com', '01310-100', 'Av. Paulista, 500', 'Bela Vista', 'São Paulo', 'SP', 'cpf', '123.456.789-00', 'João Tech Silva', 1, 1, 0, 1, NOW(), NOW()),
(2, 'Moda Style', 'moda-style', 'Moda feminina e masculina com as últimas tendências. Roupas, calçados e acessórios para todas as ocasiões. Frete grátis acima de R$ 199.', NULL, NULL, '(21) 97777-2222', 'moda@vitrine.com', '20040-020', 'Rua do Ouvidor, 100', 'Centro', 'Rio de Janeiro', 'RJ', 'email', 'moda@vitrine.com', 'Maria Moda Santos', 1, 1, 1, 1, NOW(), NOW()),
(3, 'Casa & Cia', 'casa-cia', 'Tudo para sua casa: decoração, móveis, utensílios de cozinha e organização. Transforme seu lar com estilo e qualidade.', NULL, NULL, '(31) 96666-3333', 'casa@vitrine.com', '30130-000', 'Rua da Bahia, 200', 'Centro', 'Belo Horizonte', 'MG', 'telefone', '31966663333', 'Pedro Casa Oliveira', 1, 0, 1, 1, NOW(), NOW()),
(4, 'SportMax', 'sportmax', 'Artigos esportivos para todas as modalidades. Tênis, roupas fitness, equipamentos e suplementos. Prepare-se para superar seus limites!', NULL, NULL, '(41) 95555-4444', 'sport@vitrine.com', '80060-000', 'Rua XV de Novembro, 300', 'Centro', 'Curitiba', 'PR', 'cpf', '987.654.321-00', 'Ana Sport Lima', 1, 1, 1, 1, NOW(), NOW()),
(5, 'Book World', 'book-world', 'Livraria online com milhares de títulos. Best-sellers, literatura nacional, livros técnicos e infantis. Leitura é nossa paixão!', NULL, NULL, '(51) 94444-5555', 'book@vitrine.com', '90010-000', 'Rua dos Andradas, 400', 'Centro Histórico', 'Porto Alegre', 'RS', 'email', 'book@vitrine.com', 'Carlos Book Souza', 1, 0, 0, 1, NOW(), NOW());

-- =====================
-- 4. USUÁRIOS
-- Senhas: Admin=admin123 | Lojas=loja123 | Clientes=cliente123
-- =====================
DELETE FROM users;
INSERT INTO users (id, nome, email, password, telefone, endereco, cidade, estado, cep, role, ativo, loja_id, created_at, updated_at) VALUES
-- Admin
(1, 'Administrador', 'admin@vitrine.com', '$2b$10$DNJGm6cdKgbNsmFvRYk6FOgTlHT32soMKV1f1bJeV1AfS0y0e1d2e', '(11) 99999-0000', 'Av. Paulista, 1000', 'São Paulo', 'SP', '01310-100', 'ADMIN', 1, NULL, NOW(), NOW()),

-- Loja Admins
(2, 'João Tech Silva', 'tech@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(11) 98888-1111', 'Av. Paulista, 500', 'São Paulo', 'SP', '01310-100', 'LOJA_ADMIN', 1, 1, NOW(), NOW()),
(3, 'Maria Moda Santos', 'moda@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(21) 97777-2222', 'Rua do Ouvidor, 100', 'Rio de Janeiro', 'RJ', '20040-020', 'LOJA_ADMIN', 1, 2, NOW(), NOW()),
(4, 'Pedro Casa Oliveira', 'casa@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(31) 96666-3333', 'Rua da Bahia, 200', 'Belo Horizonte', 'MG', '30130-000', 'LOJA_ADMIN', 1, 3, NOW(), NOW()),
(5, 'Ana Sport Lima', 'sport@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(41) 95555-4444', 'Rua XV de Novembro, 300', 'Curitiba', 'PR', '80060-000', 'LOJA_ADMIN', 1, 4, NOW(), NOW()),
(6, 'Carlos Book Souza', 'book@vitrine.com', '$2b$10$fjuEiErbwjqSrWnNt5Hlmu9MmUFPM3RacucWpqEHOVZlZzDcEdpM6', '(51) 94444-5555', 'Rua dos Andradas, 400', 'Porto Alegre', 'RS', '90010-000', 'LOJA_ADMIN', 1, 5, NOW(), NOW()),

-- Clientes
(7, 'Lucas Pereira', 'lucas@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(11) 91111-1001', 'Rua Augusta, 200', 'São Paulo', 'SP', '01305-100', 'CLIENTE', 1, NULL, NOW(), NOW()),
(8, 'Fernanda Costa', 'fernanda@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(21) 92222-2002', 'Rua Copacabana, 50', 'Rio de Janeiro', 'RJ', '22020-001', 'CLIENTE', 1, NULL, NOW(), NOW()),
(9, 'Rafael Almeida', 'rafael@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(31) 93333-3003', 'Rua Sapucaí, 150', 'Belo Horizonte', 'MG', '30150-050', 'CLIENTE', 1, NULL, NOW(), NOW()),
(10, 'Juliana Martins', 'juliana@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(41) 94444-4004', 'Rua das Flores, 80', 'Curitiba', 'PR', '80020-010', 'CLIENTE', 1, NULL, NOW(), NOW()),
(11, 'Bruno Ferreira', 'bruno@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(51) 95555-5005', 'Rua da Praia, 300', 'Porto Alegre', 'RS', '90010-300', 'CLIENTE', 1, NULL, NOW(), NOW()),
(12, 'Camila Rodrigues', 'camila@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(61) 96666-6006', 'SQN 308, Bloco A', 'Brasília', 'DF', '70747-010', 'CLIENTE', 1, NULL, NOW(), NOW()),
(13, 'Diego Nascimento', 'diego@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(71) 97777-7007', 'Rua Chile, 25', 'Salvador', 'BA', '40015-170', 'CLIENTE', 1, NULL, NOW(), NOW()),
(14, 'Amanda Souza', 'amanda@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(85) 98888-8008', 'Av. Beira Mar, 1500', 'Fortaleza', 'CE', '60165-121', 'CLIENTE', 1, NULL, NOW(), NOW()),
(15, 'Thiago Lima', 'thiago@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(91) 99999-9009', 'Av. Presidente Vargas, 800', 'Belém', 'PA', '66017-000', 'CLIENTE', 1, NULL, NOW(), NOW()),
(16, 'Isabela Oliveira', 'isabela@email.com', '$2b$10$MG9psjE27uuFG43cRb8lw.1W8n0FfUrlfF5SRk3o3pou6r2uIupSa', '(48) 91010-1010', 'Rua Felipe Schmidt, 100', 'Florianópolis', 'SC', '88010-000', 'CLIENTE', 1, NULL, NOW(), NOW());

-- =====================
-- 5. PRODUTOS
-- =====================
DELETE FROM produtos;
INSERT INTO produtos (id, nome, descricao, preco, preco_promocional, estoque, imagem_url, ativo, destaque, categoria_id, loja_id, created_at, updated_at) VALUES
-- Tech Store (loja 1) - Eletrônicos
(1, 'Smartphone Samsung Galaxy S24', 'Smartphone Samsung Galaxy S24 com tela Dynamic AMOLED 6.2", câmera tripla de 50MP, processador Snapdragon 8 Gen 3, 8GB RAM, 256GB armazenamento. Resistência à água IP68.', 4299.99, 3899.99, 25, 'https://placehold.co/400x400/232F3E/FF9900?text=Galaxy+S24', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW()),
(2, 'Notebook Dell Inspiron 15', 'Notebook Dell Inspiron 15 com processador Intel Core i7 13ª geração, 16GB RAM DDR5, SSD 512GB, tela Full HD 15.6", Windows 11. Ideal para trabalho e estudos.', 5499.00, NULL, 15, 'https://placehold.co/400x400/232F3E/FF9900?text=Dell+Inspiron', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 28 DAY), NOW()),
(3, 'Fone JBL Tune 520BT', 'Fone de ouvido bluetooth JBL Tune 520BT com até 57h de bateria, som JBL Pure Bass, conexão multipoint, dobrável. Conforto e qualidade sonora.', 249.90, 189.90, 80, 'https://placehold.co/400x400/232F3E/FF9900?text=JBL+520BT', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 25 DAY), NOW()),
(4, 'Smart TV LG 55" 4K', 'Smart TV LG 55 polegadas 4K UHD com webOS, ThinQ AI, HDR10, Bluetooth, Wi-Fi, 3 HDMI. Imagem impressionante com processador α5 Gen6.', 2899.00, 2499.00, 10, 'https://placehold.co/400x400/232F3E/FF9900?text=TV+LG+55', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 20 DAY), NOW()),
(5, 'Tablet Apple iPad 10ª Geração', 'iPad 10ª geração com chip A14 Bionic, tela Liquid Retina 10.9", câmera 12MP, USB-C, Touch ID. Perfeito para produtividade e entretenimento.', 3999.00, NULL, 20, 'https://placehold.co/400x400/232F3E/FF9900?text=iPad+10', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 15 DAY), NOW()),
(6, 'Mouse Logitech MX Master 3S', 'Mouse sem fio Logitech MX Master 3S com sensor 8000 DPI, scroll MagSpeed, USB-C, conecta 3 dispositivos. O melhor mouse para produtividade.', 599.90, 499.90, 35, 'https://placehold.co/400x400/232F3E/FF9900?text=MX+Master', 1, 0, 1, 1, DATE_SUB(NOW(), INTERVAL 10 DAY), NOW()),
(7, 'Caixa de Som Bluetooth JBL Flip 6', 'Caixa de som portátil JBL Flip 6 com som potente, à prova d\'água IP67, 12h de bateria, PartyBoost. Leve sua música para qualquer lugar.', 699.00, 599.00, 40, 'https://placehold.co/400x400/232F3E/FF9900?text=JBL+Flip6', 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 5 DAY), NOW()),

-- Moda Style (loja 2) - Moda
(8, 'Vestido Longo Floral', 'Vestido longo estampado floral em viscose leve. Decote V, manga curta, cintura marcada com elástico. Perfeito para o verão. Tamanhos P ao GG.', 189.90, 149.90, 30, 'https://placehold.co/400x400/E8D5B7/333?text=Vestido+Floral', 1, 1, 2, 2, DATE_SUB(NOW(), INTERVAL 29 DAY), NOW()),
(9, 'Bolsa Feminina Couro Sintético', 'Bolsa feminina em couro sintético de alta qualidade. Compartimento principal espaçoso, bolso interno com zíper, alça regulável. Cor: Preto.', 159.90, NULL, 45, 'https://placehold.co/400x400/E8D5B7/333?text=Bolsa+Couro', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 26 DAY), NOW()),
(10, 'Camisa Social Masculina Slim', 'Camisa social masculina corte slim em algodão com elastano. Colarinho italiano, punho simples. Disponível em branco, azul e rosa. Tamanhos P ao GG.', 129.90, 99.90, 60, 'https://placehold.co/400x400/E8D5B7/333?text=Camisa+Social', 1, 1, 3, 2, DATE_SUB(NOW(), INTERVAL 22 DAY), NOW()),
(11, 'Tênis Casual Feminino', 'Tênis casual feminino com solado em borracha, cabedal em lona, palmilha macia. Leve e confortável para o dia a dia. Cores: Branco, Rosa, Preto.', 199.90, 169.90, 50, 'https://placehold.co/400x400/E8D5B7/333?text=Tenis+Casual', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 18 DAY), NOW()),
(12, 'Jaqueta Jeans Masculina', 'Jaqueta jeans masculina clássica com lavagem média. Bolsos frontais com lapela, botões de metal, punhos com botão. Tamanhos P ao GG.', 249.90, NULL, 25, 'https://placehold.co/400x400/E8D5B7/333?text=Jaqueta+Jeans', 1, 1, 3, 2, DATE_SUB(NOW(), INTERVAL 12 DAY), NOW()),
(13, 'Conjunto Moletom Feminino', 'Conjunto de moletom feminino com calça jogger e blusa cropped. Tecido peluciado, confortável e estiloso. Cores: Cinza, Preto, Rose.', 219.90, 179.90, 35, 'https://placehold.co/400x400/E8D5B7/333?text=Moletom+Set', 1, 0, 2, 2, DATE_SUB(NOW(), INTERVAL 8 DAY), NOW()),

-- Casa & Cia (loja 3) - Casa e Decoração
(14, 'Jogo de Panelas Antiaderente 5 peças', 'Jogo de panelas antiaderente com 5 peças: 2 panelas, 1 frigideira, 1 caçarola e 1 leiteira. Revestimento cerâmico, cabos em silicone.', 399.90, 329.90, 20, 'https://placehold.co/400x400/8FBC8F/fff?text=Jg+Panelas', 1, 1, 4, 3, DATE_SUB(NOW(), INTERVAL 27 DAY), NOW()),
(15, 'Luminária de Mesa LED', 'Luminária de mesa LED com 3 níveis de intensidade, braço flexível, base com carregador wireless. Design moderno em alumínio escovado.', 189.90, NULL, 40, 'https://placehold.co/400x400/8FBC8F/fff?text=Luminaria+LED', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 23 DAY), NOW()),
(16, 'Kit Organização Closet 6 peças', 'Kit de organização para closet com 6 peças: caixas organizadoras em TNT com visor transparente. Tamanhos variados. Cor: Cinza.', 89.90, 69.90, 55, 'https://placehold.co/400x400/8FBC8F/fff?text=Kit+Closet', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 19 DAY), NOW()),
(17, 'Quadro Decorativo Abstrato 60x80cm', 'Quadro decorativo com arte abstrata impressa em canvas de alta qualidade. Moldura em MDF com acabamento. Dimensões: 60x80cm.', 149.90, 119.90, 30, 'https://placehold.co/400x400/8FBC8F/fff?text=Quadro+Arte', 1, 1, 4, 3, DATE_SUB(NOW(), INTERVAL 14 DAY), NOW()),
(18, 'Conjunto Jogo Americano 4 peças', 'Jogo americano em PVC trançado com 4 peças. Resistente ao calor, fácil limpeza. Perfeito para refeições elegantes. Cor: Dourado.', 79.90, NULL, 70, 'https://placehold.co/400x400/8FBC8F/fff?text=Jogo+Americano', 1, 0, 4, 3, DATE_SUB(NOW(), INTERVAL 7 DAY), NOW()),

-- SportMax (loja 4) - Esportes
(19, 'Tênis Nike Air Max 90', 'Tênis Nike Air Max 90 clássico com amortecimento Air visível, cabedal em couro e mesh. Conforto e estilo icônico. Tamanhos 38 ao 44.', 799.90, 649.90, 30, 'https://placehold.co/400x400/FF6B35/fff?text=Air+Max+90', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 26 DAY), NOW()),
(20, 'Whey Protein Isolado 900g', 'Whey Protein Isolado com 27g de proteína por dose, baixo teor de gordura e carboidratos. Sabor: Chocolate. 900g - 30 doses.', 159.90, 129.90, 100, 'https://placehold.co/400x400/FF6B35/fff?text=Whey+Protein', 1, 0, 6, 4, DATE_SUB(NOW(), INTERVAL 21 DAY), NOW()),
(21, 'Bola de Futebol Nike Strike', 'Bola de futebol Nike Strike com tecnologia Aerowsculpt para vôo estável. 12 painéis, costura machine-stitched. Tamanho 5.', 189.90, NULL, 45, 'https://placehold.co/400x400/FF6B35/fff?text=Nike+Strike', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 16 DAY), NOW()),
(22, 'Corda de Pular Profissional', 'Corda de pular profissional com rolamento de esferas, cabo de aço revestido, manoplas ergonômicas antiderrapantes. Ajustável 3m.', 69.90, 49.90, 80, 'https://placehold.co/400x400/FF6B35/fff?text=Corda+Pular', 1, 0, 5, 4, DATE_SUB(NOW(), INTERVAL 11 DAY), NOW()),
(23, 'Kit Halteres Emborrachados 20kg', 'Kit de halteres emborrachados com 20kg total: 2 barras + anilhas de 1kg, 2kg e 3kg. Revestimento em borracha para proteção do piso.', 299.90, 249.90, 15, 'https://placehold.co/400x400/FF6B35/fff?text=Halteres+20kg', 1, 1, 5, 4, DATE_SUB(NOW(), INTERVAL 6 DAY), NOW()),
(24, 'Garrafa Térmica Inox 750ml', 'Garrafa térmica em aço inoxidável 750ml. Mantém quente 12h ou gelada 24h. Tampa com bico, livre de BPA. Cor: Preta.', 89.90, 69.90, 65, 'https://placehold.co/400x400/FF6B35/fff?text=Garrafa+Inox', 1, 0, 5, 4, DATE_SUB(NOW(), INTERVAL 3 DAY), NOW()),

-- Book World (loja 5) - Livros
(25, 'Box Harry Potter - Coleção Completa', 'Box com os 7 livros da saga Harry Potter em edição especial capa dura. Autor: J.K. Rowling. Editora Rocco. Inclui pôster exclusivo.', 349.90, 279.90, 20, 'https://placehold.co/400x400/4A90D9/fff?text=Box+HP', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 24 DAY), NOW()),
(26, 'O Poder do Hábito - Charles Duhigg', 'Best-seller que explica por que fazemos o que fazemos na vida e nos negócios. 408 páginas. Editora Objetiva.', 49.90, 39.90, 50, 'https://placehold.co/400x400/4A90D9/fff?text=Poder+Habito', 1, 0, 7, 5, DATE_SUB(NOW(), INTERVAL 20 DAY), NOW()),
(27, 'Clean Code - Robert C. Martin', 'Guia essencial para programadores que desejam escrever código limpo e manutenível. Em português. 425 páginas. Editora Alta Books.', 89.90, 74.90, 35, 'https://placehold.co/400x400/4A90D9/fff?text=Clean+Code', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 17 DAY), NOW()),
(28, 'Sapiens - Yuval Noah Harari', 'Uma breve história da humanidade. De animais insignificantes a senhores do mundo. 464 páginas. Editora L&PM.', 59.90, NULL, 40, 'https://placehold.co/400x400/4A90D9/fff?text=Sapiens', 1, 0, 7, 5, DATE_SUB(NOW(), INTERVAL 13 DAY), NOW()),
(29, 'Kit Caderno + Caneta Moleskine', 'Kit Moleskine com caderno clássico pautado capa dura (240 páginas) + caneta esferográfica. Cor: Preto. Perfeito para presentear.', 199.90, 169.90, 25, 'https://placehold.co/400x400/4A90D9/fff?text=Moleskine+Kit', 1, 1, 7, 5, DATE_SUB(NOW(), INTERVAL 9 DAY), NOW()),
(30, 'Kindle Paperwhite 16GB', 'E-reader Kindle Paperwhite com tela antirreflexo de 6.8", à prova d\'água, 16GB, iluminação ajustável. Sua biblioteca no bolso.', 649.90, 549.90, 30, 'https://placehold.co/400x400/4A90D9/fff?text=Kindle+PW', 1, 1, 1, 5, DATE_SUB(NOW(), INTERVAL 4 DAY), NOW());

-- =====================
-- 6. PEDIDOS
-- =====================
DELETE FROM item_pedidos;
DELETE FROM pedidos;
INSERT INTO pedidos (id, user_id, loja_id, status, valor_total, forma_pagamento, endereco_entrega, observacao, cupom_codigo, desconto, created_at, updated_at) VALUES
-- Pedidos antigos (entregues)
(1, 7, 1, 'ENTREGUE', 4089.89, 'PIX', 'Rua Augusta, 200 - São Paulo/SP', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
(2, 8, 2, 'ENTREGUE', 319.80, 'CARTAO', 'Rua Copacabana, 50 - Rio de Janeiro/RJ', 'Presente, embalar para presente', NULL, 0, DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY)),
(3, 9, 3, 'ENTREGUE', 399.80, 'BOLETO', 'Rua Sapucaí, 150 - Belo Horizonte/MG', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY)),
(4, 10, 4, 'ENTREGUE', 849.80, 'PIX', 'Rua das Flores, 80 - Curitiba/PR', NULL, 'SPORT10', 10, DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY)),
(5, 11, 5, 'ENTREGUE', 279.90, 'CARTAO', 'Rua da Praia, 300 - Porto Alegre/RS', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),

-- Pedidos em trânsito
(6, 12, 1, 'ENVIADO', 3899.99, 'PIX', 'SQN 308, Bloco A - Brasília/DF', 'Entregar no portão', NULL, 0, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 13, 2, 'ENVIADO', 429.80, 'CARTAO', 'Rua Chile, 25 - Salvador/BA', NULL, 'MODA20', 20, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8, 14, 4, 'ENVIADO', 699.80, 'PIX', 'Av. Beira Mar, 1500 - Fortaleza/CE', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Pedidos confirmados
(9, 15, 3, 'CONFIRMADO', 269.80, 'BOLETO', 'Av. Presidente Vargas, 800 - Belém/PA', NULL, NULL, 0, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 16, 5, 'CONFIRMADO', 624.70, 'CARTAO', 'Rua Felipe Schmidt, 100 - Florianópolis/SC', 'Mandar nota fiscal', 'BOOK15', 15, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW()),

-- Pedidos pendentes
(11, 7, 1, 'PENDENTE', 749.80, 'PIX', 'Rua Augusta, 200 - São Paulo/SP', NULL, NULL, 0, NOW(), NOW()),
(12, 8, 4, 'PENDENTE', 319.80, 'CARTAO', 'Rua Copacabana, 50 - Rio de Janeiro/RJ', NULL, NULL, 0, NOW(), NOW()),
(13, 9, 2, 'PENDENTE', 399.80, 'PIX', 'Rua Sapucaí, 150 - Belo Horizonte/MG', NULL, NULL, 0, NOW(), NOW()),

-- Pedido cancelado
(14, 10, 1, 'CANCELADO', 5499.00, 'BOLETO', 'Rua das Flores, 80 - Curitiba/PR', 'Cancelei pois encontrei mais barato', NULL, 0, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY));

-- =====================
-- 7. ITENS DOS PEDIDOS
-- =====================
INSERT INTO item_pedidos (pedido_id, produto_id, quantidade, preco_unitario, created_at) VALUES
-- Pedido 1: Galaxy S24 + JBL Tune
(1, 1, 1, 3899.99, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(1, 3, 1, 189.90, DATE_SUB(NOW(), INTERVAL 25 DAY)),
-- Pedido 2: Vestido + Bolsa + Tênis casual
(2, 8, 1, 149.90, DATE_SUB(NOW(), INTERVAL 22 DAY)),
(2, 11, 1, 169.90, DATE_SUB(NOW(), INTERVAL 22 DAY)),
-- Pedido 3: Panelas + Luminária
(3, 14, 1, 329.90, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 16, 1, 69.90, DATE_SUB(NOW(), INTERVAL 20 DAY)),
-- Pedido 4: Air Max + Whey
(4, 19, 1, 649.90, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(4, 20, 1, 129.90, DATE_SUB(NOW(), INTERVAL 18 DAY)),
-- Pedido 5: Box HP
(5, 25, 1, 279.90, DATE_SUB(NOW(), INTERVAL 15 DAY)),
-- Pedido 6: Galaxy S24
(6, 1, 1, 3899.99, DATE_SUB(NOW(), INTERVAL 5 DAY)),
-- Pedido 7: Camisa + Jaqueta Jeans
(7, 10, 2, 99.90, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7, 12, 1, 249.90, DATE_SUB(NOW(), INTERVAL 4 DAY)),
-- Pedido 8: Air Max + Garrafa
(8, 19, 1, 649.90, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 24, 1, 69.90, DATE_SUB(NOW(), INTERVAL 3 DAY)),
-- Pedido 9: Quadro + Kit Closet
(9, 17, 1, 119.90, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(9, 16, 2, 69.90, DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- Pedido 10: Clean Code + Sapiens + Moleskine
(10, 27, 1, 74.90, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 28, 1, 59.90, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 29, 1, 169.90, DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- Pedido 11: Mouse + JBL Flip
(11, 6, 1, 499.90, NOW()),
(11, 7, 1, 599.00, NOW()),
-- Pedido 12: Corda + Halteres
(12, 22, 1, 49.90, NOW()),
(12, 23, 1, 249.90, NOW()),
-- Pedido 13: Moletom + Vestido
(13, 13, 1, 179.90, NOW()),
(13, 8, 1, 149.90, NOW()),
-- Pedido 14: Dell Inspiron (cancelado)
(14, 2, 1, 5499.00, DATE_SUB(NOW(), INTERVAL 10 DAY));

-- =====================
-- 8. AVALIAÇÕES
-- =====================
DELETE FROM avaliacoes;
INSERT INTO avaliacoes (user_id, produto_id, nota, comentario, created_at) VALUES
-- Avaliações Tech Store
(7, 1, 5, 'Celular incrível! Câmera muito boa e bateria dura o dia todo. Recomendo demais!', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(8, 1, 4, 'Muito bom, mas achei o preço um pouco salgado. Fora isso, excelente aparelho.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(9, 3, 5, 'Melhor fone nessa faixa de preço. Bateria absurda! Super confortável.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(10, 4, 5, 'Smart TV com imagem espetacular. O sistema webOS é muito intuitivo.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(12, 1, 5, 'Simplesmente o melhor smartphone que já tive. Rápido e câmera profissional.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(11, 7, 4, 'Ótima caixa de som, som potente para o tamanho. Só não dou 5 porque podia ser mais barata.', DATE_SUB(NOW(), INTERVAL 3 DAY)),

-- Avaliações Moda Style
(8, 8, 5, 'Vestido lindo! O tecido é muito gostoso e o caimento perfeito. Amei!', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(13, 10, 4, 'Camisa de boa qualidade, tecido macio. O tamanho M ficou certinho.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 11, 4, 'Tênis bonito e confortável. Bom para o dia a dia.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(13, 12, 5, 'Jaqueta linda! Material resistente e acabamento impecável.', DATE_SUB(NOW(), INTERVAL 2 DAY)),

-- Avaliações Casa & Cia
(9, 14, 5, 'Jogo de panelas excelente! Antiaderente de verdade, nada gruda. Vale cada centavo.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(9, 16, 4, 'Boa qualidade pelo preço. Ajudou muito a organizar meu closet.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(15, 17, 5, 'Quadro muito bonito! Deu um toque especial na minha sala.', DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Avaliações SportMax
(10, 19, 5, 'Nike Air Max 90 é clássico! Super confortável, material premium. Amei!', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(10, 20, 4, 'Bom whey, dissolve fácil e sabor agradável. Entrega rápida.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(14, 19, 5, 'Tênis perfeito! Uso pra correr e pra sair. Muito versátil.', DATE_SUB(NOW(), INTERVAL 2 DAY)),

-- Avaliações Book World
(11, 25, 5, 'Box Harry Potter lindo! Edição especial com capa dura impecável. Presente perfeito.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(16, 27, 5, 'Livro obrigatório para todo programador! Mudou minha forma de codar.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(16, 28, 4, 'Leitura fascinante sobre a história da humanidade. Denso mas muito bom.', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- =====================
-- 9. CUPONS
-- =====================
DELETE FROM cupons;
INSERT INTO cupons (loja_id, codigo, desconto_percent, ativo, validade, created_at) VALUES
(1, 'TECH10', 10, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(1, 'PRIMEIRACOMPRA', 15, 1, DATE_ADD(NOW(), INTERVAL 60 DAY), NOW()),
(2, 'MODA20', 20, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(2, 'VERAO25', 25, 1, DATE_ADD(NOW(), INTERVAL 15 DAY), NOW()),
(3, 'CASA10', 10, 1, DATE_ADD(NOW(), INTERVAL 45 DAY), NOW()),
(4, 'SPORT10', 10, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(4, 'FITNESS15', 15, 1, DATE_ADD(NOW(), INTERVAL 20 DAY), NOW()),
(5, 'BOOK15', 15, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW()),
(5, 'LEITURA20', 20, 1, DATE_ADD(NOW(), INTERVAL 90 DAY), NOW());

-- =====================
-- 10. FAVORITOS
-- =====================
DELETE FROM favoritos;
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
-- 11. MENSAGENS
-- =====================
DELETE FROM mensagens;
INSERT INTO mensagens (remetente_id, destinatario_id, loja_id, assunto, conteudo, lida, created_at) VALUES
-- Admin -> Tech Store
(1, 2, 1, 'Bem-vindo à Vitrine Online!', 'Olá João! Sua loja Tech Store foi aprovada com sucesso. Já pode começar a cadastrar seus produtos. Qualquer dúvida, estamos à disposição. Boas vendas!', 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
-- Tech Store -> Admin
(2, 1, 1, 'Re: Bem-vindo à Vitrine Online!', 'Obrigado! Já cadastrei os primeiros produtos. Gostaria de saber como funciona a comissão da plataforma e quando recebo os pagamentos.', 1, DATE_SUB(NOW(), INTERVAL 27 DAY)),
-- Admin -> Tech Store
(1, 2, 1, 'Re: Re: Bem-vindo à Vitrine Online!', 'A comissão é de 10% sobre cada venda. Os pagamentos são processados quinzenalmente via PIX. Você pode acompanhar tudo no painel financeiro.', 1, DATE_SUB(NOW(), INTERVAL 26 DAY)),
-- Admin -> Moda Style
(1, 3, 2, 'Parabéns pelas primeiras vendas!', 'Olá Maria! Sua loja Moda Style está indo muito bem! Já teve várias vendas na primeira semana. Continue assim!', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
-- Moda Style -> Admin
(3, 1, 2, 'Dúvida sobre frete', 'Oi! Tenho uma dúvida: como posso oferecer frete grátis para pedidos acima de R$199? Existe alguma configuração na plataforma?', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
-- Admin -> SportMax
(1, 5, 4, 'Promoção de Páscoa', 'Olá Ana! Estamos organizando uma campanha de Páscoa na plataforma. Gostaria de participar com alguma promoção especial da SportMax?', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- Book World -> Admin
(6, 1, 5, 'Solicitação de destaque', 'Olá! Gostaria de solicitar que o Box Harry Potter seja destacado na página inicial. É nosso produto mais vendido e tem excelentes avaliações.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ============================================
-- PRONTO! Carga de dados demo inserida.
--
-- Credenciais de acesso:
-- Admin:      admin@vitrine.com / admin123
-- Tech Store: tech@vitrine.com / loja123
-- Moda Style: moda@vitrine.com / loja123
-- Casa & Cia: casa@vitrine.com / loja123
-- SportMax:   sport@vitrine.com / loja123
-- Book World: book@vitrine.com / loja123
-- Clientes:   lucas@email.com / cliente123
--             fernanda@email.com / cliente123
--             (e outros 8 clientes - todos com senha "cliente123")
-- ============================================
