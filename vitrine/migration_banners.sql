-- =====================
-- MIGRATION: Tabela de Banners Promocionais
-- Execute este SQL no phpMyAdmin da Hostinger
-- =====================

CREATE TABLE IF NOT EXISTS banners (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loja_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(200) DEFAULT NULL,
    imagem_url VARCHAR(500) NOT NULL,
    link_url VARCHAR(500) DEFAULT NULL,
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_banners_loja (loja_id),
    INDEX idx_banners_ativo (ativo),
    CONSTRAINT fk_banners_loja FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo banners for existing stores
INSERT INTO banners (loja_id, titulo, imagem_url, link_url, ordem, ativo) VALUES
(1, 'Promoção Smartphones', 'https://placehold.co/1200x300/131921/FF9900?text=Promo%C3%A7%C3%A3o+Smartphones+-+At%C3%A9+30%25+OFF', NULL, 1, 1),
(1, 'Frete Grátis Eletrônicos', 'https://placehold.co/1200x300/232F3E/FFFFFF?text=Frete+Gr%C3%A1tis+em+Eletr%C3%B4nicos', NULL, 2, 1),
(2, 'Nova Coleção Verão', 'https://placehold.co/1200x300/8B4513/FFFFFF?text=Nova+Cole%C3%A7%C3%A3o+Ver%C3%A3o+2026', NULL, 1, 1),
(3, 'Decoração com Desconto', 'https://placehold.co/1200x300/2E8B57/FFFFFF?text=Decora%C3%A7%C3%A3o+-+At%C3%A9+40%25+OFF', NULL, 1, 1);
