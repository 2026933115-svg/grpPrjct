-- =============================================================
-- FooDash: Web-Based Food Ordering & Management System
-- Company : FooDash©
-- Course  : CSC574 (UiTM Perlis)
-- Database: MySQL / MariaDB (5 Normalized Tables)
-- =============================================================

CREATE DATABASE IF NOT EXISTS foodash_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE foodash_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS TABLE
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address TEXT NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CATEGORIES TABLE
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(60) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- 3. MENU_ITEMS TABLE
CREATE TABLE menu_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT 'images/dishes/logo.png',
    status ENUM('available', 'out_of_stock') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_category FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. ORDERS TABLE
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    order_status ENUM('Pending', 'Preparing', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    delivery_address TEXT NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. ORDER_ITEMS TABLE
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu FOREIGN KEY (item_id)
        REFERENCES menu_items(item_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- SEED DATA
-- Demo Accounts (auto-upgraded to bcrypt on first login):
--   Admin   : admin@foodash.com         / admin123
--   Customer: aisyah@student.uitm.edu.my   / customer123
--   Customer: hakimi@student.uitm.edu.my   / customer123
-- =============================================================

INSERT INTO users (full_name, email, password_hash, phone, address, role) VALUES
('Admin FooDash', 'admin@foodash.com', 'sha256:240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', '019-4567890', 'No. 12, Jalan Arau, 02600 Arau, Perlis', 'admin'),
('Nur Aisyah Binti Ahmad', 'aisyah@student.uitm.edu.my', 'sha256:b041c0aeb35bb0fa4aa668ca5a920b590196fdaf9a00eb852c9b7f4d123cc6d6', '011-23456789', 'Kolej Dahlia, UiTM Cawangan Perlis, 02600 Arau', 'customer'),
('Muhammad Hakimi Bin Roslan', 'hakimi@student.uitm.edu.my', 'sha256:b041c0aeb35bb0fa4aa668ca5a920b590196fdaf9a00eb852c9b7f4d123cc6d6', '013-9876543', 'Taman Seri Arau, 02600 Arau, Perlis', 'customer');

INSERT INTO categories (category_name, description) VALUES
('Rice Dishes', 'Signature Malaysian fragrant rice meals served hot.'),
('Noodles & Grills', 'Authentic northern noodles, flatbreads, and charcoal satay.'),
('Beverages', 'Refreshing Perlis mango drinks and classic teh tariks.'),
('Desserts & Kuih', 'Traditional Malay kuih and sweet treats.');

INSERT INTO menu_items (category_id, item_name, description, price, image_path, status) VALUES
(1, 'Nasi Lemak Ayam Berempah', 'Fragrant coconut rice with crispy spiced fried chicken, sambal bilis, boiled egg, peanuts, and cucumber.', 11.90, 'images\dishes\nasi_lemak.jpg', 'available'),
(2, 'Laksa Kuala Perlis Special', 'Authentic Perlis fish broth laksa topped with fresh ulam, red onion, chilli padi, and half boiled egg.', 8.50, 'images\dishes\laksa_perlis.jpg', 'available'),
(2, 'Mee Goreng Mamak', 'Wok-tossed yellow noodles with tofu, bean sprouts, egg, calamansi lime, and spicy tomato soy glaze.', 8.90, 'images\dishes\mee_goreng.jpg', 'available'),
(1, 'Nasi Goreng Kampung Pedas', 'Traditional anchovy and kangkung fried rice served with fried egg and crispy keropok.', 9.50, 'images\dishes\nasi_goreng.jpg', 'available'),
(2, 'Roti Canai Telur & Dal', 'Flaky pan-grilled egg flatbread served with rich lentil dhal and spicy chicken curry.', 5.50, 'images\dishes\roti_canai.jpg', 'available'),
(2, 'Satay Ayam (10 Cucuk)', 'Charcoal-grilled marinated chicken skewers served with homemade peanut sauce, ketupat, and onion.', 14.00, 'images\dishes\satay_ayam.jpeg', 'available'),
(3, 'Teh Tarik Kaw', 'Classic Malaysian pulled milk tea with rich creamy foam, available hot or iced.', 3.50, 'images\dishes\teh_tarik.jpg', 'available'),
(3, 'Perlis Harumanis Mango Float', 'Chilled Perlis mango puree blended with fresh milk and topped with vanilla ice cream.', 7.90, 'images\dishes\mango_float.jpg', 'available'),
(3, 'Sirap Bandung Cincau', 'Fragrant rose milk iced beverage topped with refreshing grass jelly cubes.', 4.20, 'images\dishes\sirap_bandung.jpg', 'available'),
(4, 'Kuih Onde-Onde (6 pcs)', 'Pandan glutinous rice balls filled with molten gula Melaka and coated in grated coconut.', 5.00, 'images\dishes\onde_onde.jpg', 'available');

-- Sample historical orders across the last 6 days so Dashboard charts are populated immediately
INSERT INTO orders (user_id, order_date, total_amount, order_status, delivery_address, notes) VALUES
(2, DATE_SUB(NOW(), INTERVAL 5 DAY), 23.30, 'Completed', 'Kolej Dahlia, UiTM Cawangan Perlis, 02600 Arau', 'Extra sambal please'),
(3, DATE_SUB(NOW(), INTERVAL 4 DAY), 25.40, 'Completed', 'Taman Seri Arau, 02600 Arau, Perlis', 'Less spicy'),
(2, DATE_SUB(NOW(), INTERVAL 3 DAY), 16.40, 'Completed', 'Kolej Dahlia, UiTM Cawangan Perlis, 02600 Arau', 'No cucumber'),
(3, DATE_SUB(NOW(), INTERVAL 2 DAY), 31.80, 'Completed', 'Taman Seri Arau, 02600 Arau, Perlis', 'Call upon arrival'),
(2, DATE_SUB(NOW(), INTERVAL 1 DAY), 17.50, 'Cancelled', 'Kolej Dahlia, UiTM Cawangan Perlis, 02600 Arau', 'Wrong delivery time'),
(3, NOW(), 27.80, 'Preparing', 'Taman Seri Arau, 02600 Arau, Perlis', 'Extra peanut sauce'),
(2, NOW(), 19.80, 'Pending', 'Kolej Dahlia, UiTM Cawangan Perlis, 02600 Arau', 'Deliver to guardhouse');

INSERT INTO order_items (order_id, item_id, quantity, unit_price, subtotal) VALUES
(1, 1, 1, 11.90, 11.90),
(1, 8, 1, 7.90, 7.90),
(1, 7, 1, 3.50, 3.50),
(2, 6, 1, 14.00, 14.00),
(2, 2, 1, 8.50, 8.50),
(2, 7, 1, 2.90, 2.90),
(3, 2, 1, 8.50, 8.50),
(3, 8, 1, 7.90, 7.90),
(4, 1, 2, 11.90, 23.80),
(4, 10, 1, 5.00, 5.00),
(4, 7, 1, 3.00, 3.00),
(5, 4, 1, 9.50, 9.50),
(5, 8, 1, 8.00, 8.00),
(6, 6, 1, 14.00, 14.00),
(6, 3, 1, 8.90, 8.90),
(6, 9, 1, 4.90, 4.90),
(7, 1, 1, 11.90, 11.90),
(7, 8, 1, 7.90, 7.90);
