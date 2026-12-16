CREATE DATABASE IF NOT EXISTS helmet_store
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE helmet_store;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(80) NOT NULL,
    sku VARCHAR(80) NOT NULL UNIQUE,
    short_description VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    visual VARCHAR(40) NOT NULL DEFAULT 'obsidian',
    badge VARCHAR(40) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_category (category),
    INDEX idx_products_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_variants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    size VARCHAR(30) NOT NULL,
    color VARCHAR(50) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_product_variant (product_id, size, color),
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(40) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    status ENUM('Menunggu diproses', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan')
        NOT NULL DEFAULT 'Menunggu diproses',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    INDEX idx_orders_created (created_at),
    INDEX idx_orders_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    variant_id BIGINT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    variant_label VARCHAR(100) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_item_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_item_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE SET NULL,
    CONSTRAINT fk_item_variant FOREIGN KEY (variant_id)
        REFERENCES product_variants (id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO users (name, email, password_hash, role)
VALUES (
    'HELMET.ID Admin',
    'admin@helmet.id',
    '$2y$10$6ellvDgEcL4r.hXEZJokTuGaycP0vNKlb9bzMoeHBvtMZIsp/Av2W',
    'admin'
);

INSERT IGNORE INTO products
    (name, category, sku, short_description, description, price, visual, badge)
VALUES
    ('AERIS 01', 'Full Face', 'HID-AERIS-01', 'Siluet full-face dengan karakter urban yang tegas.',
     'Produk contoh untuk demonstrasi HELMET.ID. Ganti deskripsi dan spesifikasi dengan informasi produk yang telah diverifikasi.', 1299000, 'obsidian', 'SIGNATURE'),
    ('FORMA 02', 'Full Face', 'HID-FORMA-02', 'Profil aerodinamis untuk menemani perjalanan harian.',
     'Produk contoh untuk demonstrasi HELMET.ID. Ganti deskripsi dan spesifikasi dengan informasi produk yang telah diverifikasi.', 1599000, 'graphite', 'NEW'),
    ('MOTION 03', 'Open Face', 'HID-MOTION-03', 'Tampilan ringkas dengan detail yang bersih.',
     'Produk contoh untuk demonstrasi HELMET.ID. Ganti deskripsi dan spesifikasi dengan informasi produk yang telah diverifikasi.', 899000, 'silver', NULL),
    ('TERRA 04', 'Modular', 'HID-TERRA-04', 'Gaya serbaguna untuk ritme berkendara yang berbeda.',
     'Produk contoh untuk demonstrasi HELMET.ID. Ganti deskripsi dan spesifikasi dengan informasi produk yang telah diverifikasi.', 1899000, 'olive', 'LIMITED');

INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'M', 'Matte Black', 8 FROM products WHERE sku = 'HID-AERIS-01';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'L', 'Matte Black', 6 FROM products WHERE sku = 'HID-AERIS-01';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'M', 'Graphite', 5 FROM products WHERE sku = 'HID-FORMA-02';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'L', 'Graphite', 4 FROM products WHERE sku = 'HID-FORMA-02';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'M', 'Stone', 7 FROM products WHERE sku = 'HID-MOTION-03';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'L', 'Stone', 3 FROM products WHERE sku = 'HID-MOTION-03';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'M', 'Olive', 4 FROM products WHERE sku = 'HID-TERRA-04';
INSERT IGNORE INTO product_variants (product_id, size, color, stock)
SELECT id, 'L', 'Olive', 4 FROM products WHERE sku = 'HID-TERRA-04';
