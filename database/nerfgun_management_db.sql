
DROP DATABASE IF EXISTS nerfgun_management_db;
CREATE DATABASE nerfgun_management_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nerfgun_management_db;

-- 1. users: every account (admin / staff / customer)
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_status (status)
) ENGINE=InnoDB;

-- 2. categories
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- 3. customers: extra profile data (1-to-1 with users where role = customer)
CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  UNIQUE KEY uq_customers_user (user_id),
  CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. products (soft delete through is_deleted)
CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  brand VARCHAR(60) NOT NULL DEFAULT 'Nerf',
  model VARCHAR(60) NULL,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,          -- display-only sample price
  quantity INT UNSIGNED NOT NULL DEFAULT 0,           -- quantity on record
  low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5,
  availability ENUM('available','unavailable','discontinued') NOT NULL DEFAULT 'available',
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_products_name (name),
  KEY idx_products_category (category_id),
  KEY idx_products_availability (availability),
  KEY idx_products_deleted (is_deleted),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. orders: simulated order requests (no payment / shipping / fulfillment)
CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('pending','under_review','approved_for_simulation','rejected','cancelled') NOT NULL DEFAULT 'pending',
  customer_notes VARCHAR(500) NULL,
  admin_notes VARCHAR(500) NULL,
  rejection_reason VARCHAR(255) NULL,
  reviewed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_orders_number (order_number),
  KEY idx_orders_user (user_id),
  KEY idx_orders_status (status),
  KEY idx_orders_created (created_at),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. order_details: line items (unit price is copied so history survives price edits)
CREATE TABLE order_details (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  KEY idx_od_order (order_id),
  KEY idx_od_product (product_id),
  CONSTRAINT fk_od_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_od_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. verification_records: MOCK verification only (no real documents are stored)
CREATE TABLE verification_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  verification_type VARCHAR(60) NOT NULL,
  status ENUM('not_submitted','pending_review','verified','rejected') NOT NULL DEFAULT 'pending_review',
  customer_note VARCHAR(255) NULL,
  reviewer_id INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  remarks VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ver_user (user_id),
  KEY idx_ver_status (status),
  CONSTRAINT fk_ver_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ver_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. inventory_logs: every stock adjustment
CREATE TABLE inventory_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  previous_quantity INT UNSIGNED NOT NULL,
  new_quantity INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_inv_product (product_id),
  KEY idx_inv_created (created_at),
  CONSTRAINT fk_inv_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_inv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. audit_logs: append-only security trail
CREATE TABLE audit_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  activity VARCHAR(60) NOT NULL,
  description VARCHAR(500) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_user (user_id),
  KEY idx_audit_activity (activity),
  KEY idx_audit_created (created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. login_attempts: used for brute-force lockout
CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_la_email (email, attempted_at),
  KEY idx_la_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

-- 11. notifications: role-targeted in-app updates for each user
CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notifications_user_read_created (user_id, is_read, created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Audit logs cannot be edited or deleted, even by a bug in the application.
DELIMITER $$
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'; END$$
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'; END$$
DELIMITER ;

-- ------------------------------ SAMPLE DATA ------------------------------
INSERT INTO users (id, role, full_name, email, password_hash, status, created_at) VALUES
(1,'admin','System Administrator','admin@nerfshop.test','$2y$10$1V1YwUx/0Be4RkIPZfEEjuqON/.i0NZL6w7xQonNbK3U7gqzRvkNe','active','2026-01-05 09:00:00'),
(2,'staff','Sam Staff','staff@nerfshop.test','$2y$10$1j0Rv4Q3uagqrpQ5P.0B4uWqxUHjkwwhzB6TGMuuy4pp9Eq01Q602','active','2026-01-06 09:00:00'),
(3,'customer','Carlos Cruz','customer@nerfshop.test','$2y$10$HQSH2kP9ae/T51Dp9Vg1/.LHtKeTJ1AF1660ZrYIf8rGvty9LEko.','active','2026-02-01 10:00:00'),
(4,'customer','Maria Santos','maria@nerfshop.test','$2y$10$HQSH2kP9ae/T51Dp9Vg1/.LHtKeTJ1AF1660ZrYIf8rGvty9LEko.','active','2026-02-10 11:30:00');

INSERT INTO customers (user_id, phone, address) VALUES
(3,'0917-000-0001','Quezon City, Metro Manila'),
(4,'0917-000-0002','Pasig City, Metro Manila');

INSERT INTO categories (id, name, description) VALUES
(1,'Blasters','Standard foam dart blasters'),
(2,'Elite Series','Nerf Elite high-performance blasters'),
(3,'Mega Series','Larger Mega darts and blasters'),
(4,'Ammo & Accessories','Darts, magazines and add-ons');

INSERT INTO products (id, category_id, name, brand, model, description, image, price, quantity, low_stock_threshold, availability, created_at) VALUES
(1,2,'Elite 2.0 Commander','Nerf','RD-6','Six-dart rotating drum blaster with tactical rails. Sample catalog item.','1f96981bacbfb21a539cf016df564107.png',899.00,25,5,'available','2026-02-01 08:00:00'),
(2,2,'Elite 2.0 Eaglepoint','Nerf','RD-8','Eight-dart rotating drum blaster with detachable barrel.','2b875f7eff1e3620c038f9a894c666a0.png',1299.00,12,5,'available','2026-02-01 08:05:00'),
(3,3,'Mega Centurion','Nerf','Mega-CS','Long-range Mega blaster with bipod. Sample catalog item.','4938ac84adc32774ae8c536e50b5e4cb.png',2499.00,4,5,'available','2026-02-02 08:00:00'),
(4,1,'N-Strike Recon','Nerf','CS-6','Classic six-dart clip blaster with flip-up sight.','6c50574578a04ace9139df7374c259f9.png',699.00,30,8,'available','2026-02-02 08:10:00'),
(5,1,'Zombie Strike Hammershot','Nerf','ZS-HS','Pistol-style blaster with a priming handle.','5207c8e3c57ecd09602920811b9aa31c.png',549.00,0,5,'unavailable','2026-02-03 08:00:00'),
(6,4,'Elite Dart Refill 100-pack','Nerf','ED-100','One hundred official Elite foam darts.','8a40393a3b479c4d64b499ea34e93c16.jpg',499.00,60,15,'available','2026-02-03 08:20:00'),
(7,4,'Elite 12-Dart Magazine','Nerf','MAG-12','Replacement 12-dart clip.','72fa311bccf2250a10ee1117c73bab83.png',299.00,3,10,'available','2026-02-04 08:00:00'),
(8,3,'Mega Dart Refill 20-pack','Nerf','MD-20','Twenty Mega whistler darts.','8a40393a3b479c4d64b499ea34e93c16.jpg',599.00,18,10,'available','2026-02-04 08:30:00');

INSERT INTO inventory_logs (product_id, previous_quantity, new_quantity, user_id, reason, created_at)
SELECT id, 0, quantity, 1, 'Initial stock (sample data)', created_at FROM products WHERE quantity > 0;

INSERT INTO orders (id, order_number, user_id, status, customer_notes, admin_notes, rejection_reason, reviewed_by, created_at) VALUES
(1,'NRF-20260301-A1B2C3',3,'approved_for_simulation','Class demo request.','Academic workflow approval only.',NULL,1,'2026-03-01 10:00:00'),
(2,'NRF-20260305-D4E5F6',3,'pending','Second sample request.',NULL,NULL,NULL,'2026-03-05 14:20:00'),
(3,'NRF-20260307-G7H8I9',4,'rejected','Testing rejection flow.',NULL,'Incomplete mock verification record.',2,'2026-03-07 09:45:00'),
(4,'NRF-20260310-J1K2L3',4,'under_review','Looking at the Mega Centurion.',NULL,NULL,2,'2026-03-10 16:10:00');

INSERT INTO order_details (order_id, product_id, quantity, unit_price) VALUES
(1,1,1,899.00),(1,6,2,499.00),(2,4,1,699.00),(3,3,1,2499.00),(4,3,1,2499.00);

INSERT INTO verification_records (user_id, verification_type, status, customer_note, reviewer_id, reviewed_at, remarks) VALUES
(3,'Mock Age Declaration','verified','I declare I am 18 or older (mock).',1,'2026-02-02 10:00:00','Mock record verified.'),
(4,'Mock Age Declaration','pending_review','I declare I am 18 or older (mock).',NULL,NULL,NULL);

INSERT INTO audit_logs (user_id, activity, description, ip_address, created_at) VALUES
(1,'Login','Administrator logged in.','127.0.0.1','2026-03-01 08:55:00'),
(3,'Order Submitted','Order NRF-20260301-A1B2C3 submitted.','127.0.0.1','2026-03-01 10:00:00'),
(1,'Order Status Changed','Order NRF-20260301-A1B2C3: pending to approved_for_simulation.','127.0.0.1','2026-03-01 11:00:00');
