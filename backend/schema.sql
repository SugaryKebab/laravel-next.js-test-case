-- E-Ticaret Veritabani
-- Sistem Gereksinimleri: Kullanici, Urun, Sepet, Siparis, Doviz Kuru

DROP DATABASE IF EXISTS eticaret;
CREATE DATABASE eticaret CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eticaret;

-- 1) KULLANICI YONETIMI
CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,             -- bcrypt hash
    role            ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2) URUN YONETIMI (CRUD)
CREATE TABLE products (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(200) NOT NULL,
    description     TEXT,
    price           DECIMAL(12,2) NOT NULL,           -- TRY bazli
    stock           INT NOT NULL DEFAULT 0,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3) SEPET SISTEMI
CREATE TABLE carts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    cart_id         INT NOT NULL,
    product_id      INT NOT NULL,
    quantity        INT NOT NULL DEFAULT 1 CHECK (quantity > 0),
    added_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_cart_product (cart_id, product_id),
    FOREIGN KEY (cart_id)    REFERENCES carts(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) SIPARIS SISTEMI
CREATE TABLE orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    total_price     DECIMAL(12,2) NOT NULL,
    currency        ENUM('TRY','USD','EUR') NOT NULL DEFAULT 'TRY',
    status          ENUM('beklemede','tamamlandi','iptal') NOT NULL DEFAULT 'beklemede',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    product_id      INT NOT NULL,
    quantity        INT NOT NULL CHECK (quantity > 0),
    unit_price      DECIMAL(12,2) NOT NULL,           -- siparis aninda fiyat (snapshot)
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5) DOVIZ KURU ENTEGRASYONU
-- Harici API'den gunluk cekilen kurlar burada saklanir.
-- Urun fiyati TRY -> USD/EUR donusumunde bu tablo kullanilir.
CREATE TABLE exchange_rates (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    base_currency   ENUM('TRY','USD','EUR') NOT NULL DEFAULT 'TRY',
    target_currency ENUM('TRY','USD','EUR') NOT NULL,
    rate            DECIMAL(14,6) NOT NULL,           -- 1 base = rate * target
    rate_date       DATE NOT NULL,
    fetched_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_rate_per_day (base_currency, target_currency, rate_date)
) ENGINE=InnoDB;

-- Indeksler
CREATE INDEX idx_users_role        ON users(role);
CREATE INDEX idx_products_active   ON products(is_active);
CREATE INDEX idx_orders_user       ON orders(user_id);
CREATE INDEX idx_orders_status     ON orders(status);
CREATE INDEX idx_cartitems_cart    ON cart_items(cart_id);
CREATE INDEX idx_rates_date        ON exchange_rates(rate_date);
