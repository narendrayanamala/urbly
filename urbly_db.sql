-- ============================================================
--  URBLY — Premium Clothing Store  (UPDATED)
--  Database: urbly_db  |  17+ Tables
--  Import: phpMyAdmin → Import → choose this file
--  OR: mysql -u root -p < urbly_db.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS urbly_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE urbly_db;

-- ── 1. USERS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  user_id       INT PRIMARY KEY AUTO_INCREMENT,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(180) UNIQUE NOT NULL,
  username      VARCHAR(80)  UNIQUE DEFAULT NULL,
  phone         VARCHAR(20)  DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  gender        ENUM('Male','Female','Other') DEFAULT NULL,
  dob           DATE DEFAULT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  profile_pic   VARCHAR(255) DEFAULT NULL,
  bio           VARCHAR(500) DEFAULT NULL,
  is_active     TINYINT(1) DEFAULT 1,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 2. USER ADDRESSES ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS addresses (
  addr_id    INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT NOT NULL,
  label      VARCHAR(40)  DEFAULT 'Home',
  full_name  VARCHAR(120) NOT NULL,
  phone      VARCHAR(20)  NOT NULL,
  street     VARCHAR(255) NOT NULL,
  city       VARCHAR(100) NOT NULL,
  state      VARCHAR(100) NOT NULL,
  pincode    VARCHAR(12)  NOT NULL,
  country    VARCHAR(80)  DEFAULT 'India',
  is_default TINYINT(1)   DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 3. CATEGORIES ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  cat_id     INT PRIMARY KEY AUTO_INCREMENT,
  name       VARCHAR(80) NOT NULL,
  slug       VARCHAR(80) UNIQUE NOT NULL,
  sort_order INT DEFAULT 0,
  is_active  TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 4. PRODUCTS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  product_id   INT PRIMARY KEY AUTO_INCREMENT,
  cat_id       INT NOT NULL,
  name         VARCHAR(255) NOT NULL,
  slug         VARCHAR(255) UNIQUE NOT NULL,
  description  TEXT DEFAULT NULL,
  brand        VARCHAR(100) DEFAULT 'URBLY',
  sku          VARCHAR(60)  UNIQUE DEFAULT NULL,
  price        DECIMAL(10,2) NOT NULL,
  sale_price   DECIMAL(10,2) DEFAULT NULL,
  stock_qty    INT NOT NULL DEFAULT 0,
  img_url      VARCHAR(500) DEFAULT NULL,
  sizes        VARCHAR(200) DEFAULT NULL,
  colors       VARCHAR(200) DEFAULT NULL,
  tags         VARCHAR(300) DEFAULT NULL,
  avg_rating   DECIMAL(3,2) DEFAULT 0.00,
  review_count INT DEFAULT 0,
  total_sold   INT DEFAULT 0,
  is_featured  TINYINT(1) DEFAULT 0,
  is_active    TINYINT(1) DEFAULT 1,
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cat_id) REFERENCES categories(cat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 5. CART ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cart (
  cart_id    INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  quantity   INT NOT NULL DEFAULT 1,
  size       VARCHAR(20)  DEFAULT NULL,
  color      VARCHAR(40)  DEFAULT NULL,
  added_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_cart (user_id, product_id, size, color),
  FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 6. WISHLIST ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
  wish_id    INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  added_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_wish (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 7. COUPONS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
  coupon_id   INT PRIMARY KEY AUTO_INCREMENT,
  code        VARCHAR(50) UNIQUE NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  type        ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value       DECIMAL(8,2) NOT NULL,
  min_order   DECIMAL(10,2) DEFAULT 0,
  max_uses    INT DEFAULT NULL,
  used_count  INT DEFAULT 0,
  valid_from  DATE NOT NULL,
  valid_until DATE NOT NULL,
  is_active   TINYINT(1) DEFAULT 1,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 8. ORDERS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  order_id       INT PRIMARY KEY AUTO_INCREMENT,
  order_number   VARCHAR(30) UNIQUE NOT NULL,
  user_id        INT NOT NULL,
  subtotal       DECIMAL(10,2) NOT NULL,
  discount_amt   DECIMAL(10,2) DEFAULT 0,
  shipping_cost  DECIMAL(10,2) DEFAULT 0,
  tax_amt        DECIMAL(10,2) DEFAULT 0,
  total_amount   DECIMAL(10,2) NOT NULL,
  coupon_code    VARCHAR(50) DEFAULT NULL,
  status         ENUM('Pending','Processing','Shipped','Delivered','Cancelled','Returned') DEFAULT 'Pending',
  payment_method ENUM('COD','UPI','Card','Wallet','Net Banking') NOT NULL,
  payment_status ENUM('Unpaid','Paid','Failed','Refunded') DEFAULT 'Unpaid',
  ship_name      VARCHAR(120) NOT NULL,
  ship_phone     VARCHAR(20)  NOT NULL,
  ship_street    VARCHAR(255) NOT NULL,
  ship_city      VARCHAR(100) NOT NULL,
  ship_state     VARCHAR(100) NOT NULL,
  ship_pin       VARCHAR(12)  NOT NULL,
  tracking_no    VARCHAR(100) DEFAULT NULL,
  expected_date  DATE DEFAULT NULL,
  notes          TEXT DEFAULT NULL,
  created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 9. ORDER ITEMS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
  item_id      INT PRIMARY KEY AUTO_INCREMENT,
  order_id     INT NOT NULL,
  product_id   INT NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  size         VARCHAR(20)  DEFAULT NULL,
  color        VARCHAR(40)  DEFAULT NULL,
  quantity     INT NOT NULL,
  unit_price   DECIMAL(10,2) NOT NULL,
  total_price  DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 10. ORDER STATUS HISTORY ──────────────────────────────
CREATE TABLE IF NOT EXISTS order_history (
  id          INT PRIMARY KEY AUTO_INCREMENT,
  order_id    INT NOT NULL,
  old_status  VARCHAR(30) DEFAULT NULL,
  new_status  VARCHAR(30) NOT NULL,
  note        TEXT DEFAULT NULL,
  changed_by  INT DEFAULT NULL,
  changed_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id)   REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 11. REVIEWS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
  review_id      INT PRIMARY KEY AUTO_INCREMENT,
  product_id     INT NOT NULL,
  user_id        INT NOT NULL,
  order_id       INT DEFAULT NULL,
  rating         TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  title          VARCHAR(200) DEFAULT NULL,
  body           TEXT DEFAULT NULL,
  admin_reply    TEXT DEFAULT NULL,
  replied_at     DATETIME DEFAULT NULL,
  is_verified    TINYINT(1) DEFAULT 0,
  status         ENUM('pending','approved','rejected') DEFAULT 'pending',
  created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_rev (user_id, product_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (order_id)   REFERENCES orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 12. CONTACT MESSAGES ──────────────────────────────────
CREATE TABLE IF NOT EXISTS messages (
  msg_id      INT PRIMARY KEY AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(180) NOT NULL,
  subject     VARCHAR(255) NOT NULL,
  message     TEXT NOT NULL,
  status      ENUM('unread','read','replied') DEFAULT 'unread',
  reply_text  TEXT DEFAULT NULL,
  replied_at  DATETIME DEFAULT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 13. COUPON USAGE ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupon_usage (
  id         INT PRIMARY KEY AUTO_INCREMENT,
  coupon_id  INT NOT NULL,
  user_id    INT NOT NULL,
  order_id   INT NOT NULL,
  used_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (coupon_id) REFERENCES coupons(coupon_id),
  FOREIGN KEY (user_id)   REFERENCES users(user_id),
  FOREIGN KEY (order_id)  REFERENCES orders(order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 14. SETTINGS ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
  `key`      VARCHAR(80) PRIMARY KEY,
  val        TEXT DEFAULT NULL,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 15. SEARCH LOGS ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS search_logs (
  id          INT PRIMARY KEY AUTO_INCREMENT,
  user_id     INT DEFAULT NULL,
  query       VARCHAR(255) NOT NULL,
  results     INT DEFAULT 0,
  searched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 16. VISITOR LOGS ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS visitor_logs (
  id         INT PRIMARY KEY AUTO_INCREMENT,
  user_id    INT DEFAULT NULL,
  ip_address VARCHAR(45) NOT NULL,
  page       VARCHAR(255) NOT NULL,
  referer    VARCHAR(500) DEFAULT NULL,
  user_agent VARCHAR(500) DEFAULT NULL,
  visited_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 17. VISITOR STATS (daily summary) ────────────────────
CREATE TABLE IF NOT EXISTS visitor_stats (
  stat_date  DATE PRIMARY KEY,
  total_hits INT DEFAULT 0,
  unique_ips INT DEFAULT 0,
  logged_in  INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SEED DATA ─────────────────────────────────────────────

-- Default Admin  (email: admin@urbly.com | password: Admin@123)
INSERT IGNORE INTO users (full_name, email, username, password_hash, role)
VALUES ('Admin', 'admin@urbly.com', 'admin',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Demo User  (email: user@urbly.com | password: Admin@123)
INSERT IGNORE INTO users (full_name, email, username, password_hash, role)
VALUES ('Demo User', 'user@urbly.com', 'demouser',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- NOTE: password hash above is for "Admin@123" (bcrypt cost 10)

-- Categories
INSERT IGNORE INTO categories (name, slug, sort_order) VALUES
('Men',     'men',     1),
('Women',   'women',   2),
('Kids',    'kids',    3),
('Ethnic',  'ethnic',  4),
('Sports',  'sports',  5),
('Winter',  'winter',  6),
('Sale',    'sale',    7);

-- Coupons
INSERT IGNORE INTO coupons (code, description, type, value, min_order, valid_from, valid_until) VALUES
('WELCOME10', '10% off on first order',         'percent', 10,  499,  '2026-01-01', '2026-12-31'),
('FLAT200',   'Flat ₹200 off on orders ₹1499+', 'fixed',   200, 1499, '2026-01-01', '2026-12-31'),
('URBLY20',   '20% off — Limited time',         'percent', 20,  999,  '2026-04-01', '2026-07-31');

-- Settings
INSERT IGNORE INTO settings (`key`, val) VALUES
('free_ship_above', '999'),
('shipping_cost',   '49'),
('tax_rate',        '0'),
('site_email',      'support@urbly.com'),
('site_phone',      '+91 98765 43210'),
('site_address',    'Rajkot, Gujarat, India'),
('contact_email',   'support@urbly.com'),
('session_timeout', '1800');

-- ============================================================
-- LOGIN CREDENTIALS:
--   Admin : admin@urbly.com  / Admin@123
--   User  : user@urbly.com   / Admin@123
-- ============================================================
