-- =====================================================
-- SCHÉMA DE BASE DE DONNÉES - API E-COMMERCE
-- =====================================================
-- Ce script crée la structure de base de données pour l'API e-commerce
-- Compatible avec MySQL 5.7+ et MariaDB 10.3+

-- Utilisation de la base de données (à adapter selon votre configuration)
-- CREATE DATABASE IF NOT EXISTS ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE ecommerce;

-- =====================================================
-- TABLE: products
-- =====================================================
-- Stocke les informations des produits e-commerce
DROP TABLE IF EXISTS products;

CREATE TABLE products (
    -- Clé primaire
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Informations produit
    sku VARCHAR(100) NOT NULL UNIQUE COMMENT 'Code produit unique (Stock Keeping Unit)',
    name VARCHAR(255) NOT NULL COMMENT 'Nom du produit',
    description TEXT COMMENT 'Description détaillée du produit',
    
    -- Prix et devise
    price_cents INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Prix en centimes pour éviter les problèmes de précision',
    currency VARCHAR(3) NOT NULL DEFAULT 'EUR' COMMENT 'Code devise ISO 4217 (EUR, USD, GBP)',
    
    -- Stock
    stock INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Quantité en stock',
    
    -- Image
    image_url VARCHAR(255) NULL COMMENT 'Nom du fichier image (sans le chemin complet)',
    
    -- Métadonnées
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    -- Index pour les performances
    INDEX idx_sku (sku),
    INDEX idx_name (name),
    INDEX idx_price (price_cents),
    INDEX idx_stock (stock),
    INDEX idx_created_at (created_at),
    
    -- Index composé pour les recherches fréquentes
    INDEX idx_price_stock (price_cents, stock),
    INDEX idx_name_stock (name, stock)
) 
ENGINE=InnoDB 
DEFAULT CHARSET=utf8mb4 
COLLATE=utf8mb4_unicode_ci 
COMMENT='Table des produits e-commerce';

-- =====================================================
-- DONNÉES D'EXEMPLE (OPTIONNEL)
-- =====================================================
-- Quelques produits d'exemple pour tester l'API
-- Décommentez les lignes suivantes si vous souhaitez des données de test

/*
INSERT INTO products (sku, name, description, price_cents, currency, stock) VALUES
    ('PHONE-001', 'iPhone 15 Pro', 'Smartphone Apple avec écran ProMotion 6.1 pouces, puce A17 Pro, appareil photo 48 Mpx', 129900, 'EUR', 15),
    ('PHONE-002', 'Samsung Galaxy S24', 'Smartphone Android avec écran Dynamic AMOLED 6.2 pouces, Snapdragon 8 Gen 3', 89900, 'EUR', 8),
    ('LAPTOP-001', 'MacBook Pro 14"', 'Ordinateur portable avec puce M3 Pro, 18 Go de mémoire unifiée, SSD 512 Go', 249900, 'EUR', 3),
    ('LAPTOP-002', 'Dell XPS 13', 'Ultrabook Windows avec processeur Intel Core i7, 16 Go RAM, SSD 1 To', 159900, 'EUR', 5),
    ('TABLET-001', 'iPad Pro 11"', 'Tablette avec puce M2, écran Liquid Retina 11 pouces, Wi-Fi 128 Go', 89900, 'EUR', 12),
    ('WATCH-001', 'Apple Watch Series 9', 'Montre connectée GPS 45 mm, boîtier aluminium, bracelet sport', 42900, 'EUR', 20),
    ('HEADPHONES-001', 'AirPods Pro 2', 'Écouteurs sans fil avec réduction de bruit active et audio spatial', 27900, 'EUR', 25),
    ('SPEAKER-001', 'HomePod mini', 'Enceinte connectée compacte avec Siri et son à 360°', 10900, 'EUR', 18),
    ('KEYBOARD-001', 'Magic Keyboard', 'Clavier sans fil avec pavé numérique et Touch ID', 19900, 'EUR', 10),
    ('MOUSE-001', 'Logitech MX Master 3S', 'Souris ergonomique sans fil avec défilement ultra-rapide', 9999, 'EUR', 0);
*/

-- =====================================================
-- VUES UTILES (OPTIONNEL)
-- =====================================================
-- Vue pour les produits en stock
CREATE OR REPLACE VIEW products_in_stock AS
SELECT 
    id,
    sku,
    name,
    description,
    price_cents,
    CONCAT(FORMAT(price_cents/100, 2), ' ', currency) as price_formatted,
    currency,
    stock,
    image_url,
    created_at,
    updated_at
FROM products 
WHERE stock > 0
ORDER BY name;

-- Vue pour les statistiques de stock
CREATE OR REPLACE VIEW stock_statistics AS
SELECT 
    COUNT(*) as total_products,
    COUNT(CASE WHEN stock > 0 THEN 1 END) as products_in_stock,
    COUNT(CASE WHEN stock = 0 THEN 1 END) as products_out_of_stock,
    SUM(stock) as total_stock_quantity,
    AVG(price_cents/100) as average_price,
    MIN(price_cents/100) as min_price,
    MAX(price_cents/100) as max_price,
    COUNT(CASE WHEN image_url IS NOT NULL THEN 1 END) as products_with_images
FROM products;

-- =====================================================
-- PROCÉDURES STOCKÉES UTILES (OPTIONNEL)
-- =====================================================
-- Procédure pour mettre à jour le stock
DELIMITER //
CREATE PROCEDURE UpdateProductStock(
    IN p_product_id INT,
    IN p_quantity_change INT
)
BEGIN
    DECLARE current_stock INT;
    DECLARE new_stock INT;
    
    -- Récupération du stock actuel
    SELECT stock INTO current_stock 
    FROM products 
    WHERE id = p_product_id;
    
    -- Calcul du nouveau stock
    SET new_stock = current_stock + p_quantity_change;
    
    -- Vérification que le stock ne devient pas négatif
    IF new_stock < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuffisant';
    END IF;
    
    -- Mise à jour du stock
    UPDATE products 
    SET stock = new_stock,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = p_product_id;
END //
DELIMITER ;

-- =====================================================
-- TRIGGERS POUR L'AUDIT (OPTIONNEL)
-- =====================================================
-- Table d'audit pour tracer les modifications
DROP TABLE IF EXISTS products_audit;

CREATE TABLE products_audit (
    audit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED,
    action ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    old_values JSON,
    new_values JSON,
    changed_by VARCHAR(255) DEFAULT 'API',
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_product_id (product_id),
    INDEX idx_action (action),
    INDEX idx_changed_at (changed_at)
) 
ENGINE=InnoDB 
DEFAULT CHARSET=utf8mb4 
COLLATE=utf8mb4_unicode_ci 
COMMENT='Audit des modifications de produits';

-- Trigger pour INSERT
DELIMITER //
CREATE TRIGGER products_audit_insert 
    AFTER INSERT ON products
    FOR EACH ROW
BEGIN
    INSERT INTO products_audit (product_id, action, new_values)
    VALUES (
        NEW.id,
        'INSERT',
        JSON_OBJECT(
            'sku', NEW.sku,
            'name', NEW.name,
            'description', NEW.description,
            'price_cents', NEW.price_cents,
            'currency', NEW.currency,
            'stock', NEW.stock,
            'image_url', NEW.image_url
        )
    );
END //
DELIMITER ;

-- Trigger pour UPDATE
DELIMITER //
CREATE TRIGGER products_audit_update 
    AFTER UPDATE ON products
    FOR EACH ROW
BEGIN
    INSERT INTO products_audit (product_id, action, old_values, new_values)
    VALUES (
        NEW.id,
        'UPDATE',
        JSON_OBJECT(
            'sku', OLD.sku,
            'name', OLD.name,
            'description', OLD.description,
            'price_cents', OLD.price_cents,
            'currency', OLD.currency,
            'stock', OLD.stock,
            'image_url', OLD.image_url
        ),
        JSON_OBJECT(
            'sku', NEW.sku,
            'name', NEW.name,
            'description', NEW.description,
            'price_cents', NEW.price_cents,
            'currency', NEW.currency,
            'stock', NEW.stock,
            'image_url', NEW.image_url
        )
    );
END //
DELIMITER ;

-- Trigger pour DELETE
DELIMITER //
CREATE TRIGGER products_audit_delete 
    AFTER DELETE ON products
    FOR EACH ROW
BEGIN
    INSERT INTO products_audit (product_id, action, old_values)
    VALUES (
        OLD.id,
        'DELETE',
        JSON_OBJECT(
            'sku', OLD.sku,
            'name', OLD.name,
            'description', OLD.description,
            'price_cents', OLD.price_cents,
            'currency', OLD.currency,
            'stock', OLD.stock,
            'image_url', OLD.image_url
        )
    );
END //
DELIMITER ;

-- =====================================================
-- INFORMATIONS DE FINALISATION
-- =====================================================
-- Affichage des informations sur la base créée
SELECT 'Base de données créée avec succès!' as status;
SELECT 'Table products créée avec les index appropriés' as info;
SELECT 'Vues utiles créées: products_in_stock, stock_statistics' as views;
SELECT 'Procédure UpdateProductStock créée' as procedures;
SELECT 'Audit trail configuré avec triggers automatiques' as audit;

-- Vérification de la structure
DESCRIBE products;

-- =====================================================
-- FIN DU SCHÉMA
-- =====================================================
