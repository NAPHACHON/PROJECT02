-- =============================================
-- Online Marketplace Database
-- =============================================

CREATE DATABASE IF NOT EXISTS marketplace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE marketplace_db;

-- =============================================
-- Users Table
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('buyer', 'seller', 'admin') DEFAULT 'buyer',
    profile_image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- Categories Table
-- =============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- Products Table
-- =============================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    images TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    is_active TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- =============================================
-- Shipping Methods Table
-- =============================================
CREATE TABLE IF NOT EXISTS shipping_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    estimated_days VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1
);

-- =============================================
-- Orders Table
-- =============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    buyer_id INT NOT NULL,
    shipping_method_id INT NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    shipping_cost DECIMAL(10, 2) NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'confirmed', 'failed') DEFAULT 'pending',
    payment_slip VARCHAR(255),
    order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    tracking_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shipping_method_id) REFERENCES shipping_methods(id)
);

-- =============================================
-- Order Items Table
-- =============================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    seller_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- Reviews Table
-- =============================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- =============================================
-- Insert Default Data
-- =============================================

-- Default Admin User (password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@marketplace.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Default Categories
INSERT INTO categories (name, slug, description, icon) VALUES
('อิเล็กทรอนิกส์', 'electronics', 'อุปกรณ์อิเล็กทรอนิกส์ทุกชนิด', '📱'),
('เสื้อผ้า', 'clothing', 'เสื้อผ้าแฟชั่นทุกสไตล์', '👕'),
('ของใช้ในบ้าน', 'home', 'เฟอร์นิเจอร์และของตกแต่งบ้าน', '🏠'),
('กีฬา', 'sports', 'อุปกรณ์กีฬาและการออกกำลังกาย', '⚽'),
('ความงาม', 'beauty', 'เครื่องสำอางและผลิตภัณฑ์ดูแลผิว', '💄'),
('หนังสือ', 'books', 'หนังสือและสื่อการเรียนรู้', '📚'),
('อาหาร', 'food', 'อาหารและเครื่องดื่ม', '🍔'),
('อื่นๆ', 'others', 'สินค้าอื่นๆ', '📦');

-- Default Shipping Methods
INSERT INTO shipping_methods (name, description, price, estimated_days) VALUES
('ไปรษณีย์ EMS', 'จัดส่งทั่วประเทศภายใน 1-3 วัน', 50.00, '1-3 วัน'),
('Kerry Express', 'จัดส่งด่วนทั่วประเทศ', 60.00, '1-2 วัน'),
('Flash Express', 'จัดส่งด่วนราคาประหยัด', 45.00, '2-3 วัน'),
('J&T Express', 'จัดส่งทั่วประเทศ', 40.00, '2-4 วัน'),
('รับเองที่ร้าน', 'มารับสินค้าด้วยตัวเอง', 0.00, 'ทันที');

-- Sample Seller (password: seller123)
INSERT INTO users (username, email, password, full_name, phone, role) VALUES
('seller1', 'seller@marketplace.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ร้านขายดี', '0812345678', 'seller');

-- Sample Products
INSERT INTO products (seller_id, category_id, name, slug, description, price, stock, status) VALUES
(2, 1, 'หูฟังบลูทูธ รุ่น Pro Max', 'bluetooth-headphone-pro-max', 'หูฟังบลูทูธคุณภาพสูง เสียงใส เบสหนัก แบตอึด', 1290.00, 50, 'approved'),
(2, 1, 'เคสโทรศัพท์ iPhone 15', 'iphone-15-case', 'เคสกันกระแทกคุณภาพดี สีสันสวยงาม', 299.00, 100, 'approved'),
(2, 2, 'เสื้อยืดคอกลม Oversize', 't-shirt-oversize', 'เสื้อยืดผ้าคอตตอน 100% นุ่มสบาย ไม่ร้อน', 350.00, 80, 'approved'),
(2, 3, 'โคมไฟ LED ตั้งโต๊ะ', 'led-desk-lamp', 'โคมไฟ LED ปรับความสว่างได้ 3 ระดับ ประหยัดไฟ', 590.00, 30, 'approved'),
(2, 4, 'ลูกฟุตบอล FIFA Quality', 'football-fifa-quality', 'ลูกฟุตบอลมาตรฐาน FIFA เหมาะสำหรับการแข่งขัน', 890.00, 25, 'approved');
