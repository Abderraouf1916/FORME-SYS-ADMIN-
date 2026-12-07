-- SCHÉMA FORME : source SQL MariaDB/MySQL des tables applicatives.
-- Pour importer sur un autre serveur, conserver les noms de tables, colonnes et clés étrangères.
-- Toute évolution doit être ajoutée ici puis appliquée via migration avant mise en production.

-- Schéma FORME pour MariaDB (converti depuis SQLite)
CREATE DATABASE IF NOT EXISTS forme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE forme;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(50) PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    detail VARCHAR(255),
    description TEXT,
    image_url VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    review_count INT NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock (
    product_id VARCHAR(50) PRIMARY KEY,
    quantity INT NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(20) PRIMARY KEY,
    user_id INT NOT NULL,
    idempotency_key VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'validated',
    subtotal DECIMAL(10,2) NOT NULL,
    shipping DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    shipping_name VARCHAR(200),
    street VARCHAR(255),
    city VARCHAR(100),
    zip_code VARCHAR(20),
    country VARCHAR(100),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, idempotency_key),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_id VARCHAR(20) NOT NULL,
    product_id VARCHAR(50) NOT NULL,
    option_name VARCHAR(30) NOT NULL DEFAULT 'Standard',
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- Colonnes alignées sur includes/auth.php et logs.php
CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    closed_at DATETIME NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    email VARCHAR(255),
    action VARCHAR(50) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    user_id INT NOT NULL,
    product_id VARCHAR(50) NOT NULL,
    option_name VARCHAR(30) NOT NULL DEFAULT 'Standard',
    quantity INT NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_cart_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

-- Données initiales
INSERT IGNORE INTO categories (id, name) VALUES (1,'Strength'),(2,'Movement'),(3,'Accessories');

INSERT IGNORE INTO products (id, category_id, name, detail, description, image_url, price, review_count, sort_order) VALUES
('dumbbells',1,'Hex dumbbell pair','5 kg pair · Black / steel','A balanced pair of rubber-coated dumbbells for controlled strength work.','assets/dumbbells.jpg',49.00,48,1),
('kettlebell',1,'Cast iron kettlebell','8 kg · Matte black','Build strength and control with a durable kettlebell made for every rep.','assets/kettlebell.jpg',35.00,32,2),
('mat',2,'Everyday training mat','Charcoal · 6 mm','A grippy, supportive surface for mobility, stretching and everyday movement.','assets/mat.jpg',39.00,48,3),
('bands',3,'Resistance band set','Set of 3 · Training','Three versatile resistance bands for warm-ups, strength and recovery.','assets/bands.jpg',24.00,48,4),
('yoga',2,'Studio yoga mat','Natural rubber · Stone','A stable cushioned mat for yoga, pilates and slower training sessions.','assets/yoga.jpg',58.00,61,5),
('gym',1,'Training bench','Adjustable · Graphite','An adjustable bench for presses, rows and complete strength circuits.','assets/gym.jpg',129.00,27,6),
('boxing',3,'Boxing gloves','12 oz · Sunset red','Balanced gloves with secure padding for bag work and cardio boxing.','assets/boxing.jpg',64.00,36,7),
('fitness',3,'Core training kit','Complete kit · 6 pieces','A complete compact kit for full-body training at home or in the studio.','assets/fitness.jpg',76.00,44,8);

INSERT IGNORE INTO stock (product_id, quantity) VALUES
('dumbbells',12),('kettlebell',8),('mat',15),('bands',20),('yoga',9),('gym',5),('boxing',14),('fitness',11);
