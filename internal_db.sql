-- ═══════════════════════════════════════
--         دكان الأخوة - قاعدة البيانات الداخلية
-- ═══════════════════════════════════════

CREATE DATABASE IF NOT EXISTS SuperMarketDB;
USE SuperMarketDB;

-- ── جدول المنتجات ──────────────────────
CREATE TABLE IF NOT EXISTS Products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image_url VARCHAR(500),
    emoji VARCHAR(10) DEFAULT '📦',
    stock INT DEFAULT 0,
    category VARCHAR(100) DEFAULT 'عام',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── جدول الطلبات ───────────────────────
CREATE TABLE IF NOT EXISTS Orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NULL,
    customer_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pending', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_date DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── جدول تفاصيل الطلب ──────────────────
CREATE TABLE IF NOT EXISTS OrderDetails (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES Orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ── جدول الزبائن ────────────────────────
CREATE TABLE IF NOT EXISTS Customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── جدول المسؤولين ──────────────────────
CREATE TABLE IF NOT EXISTS Admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'superadmin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB;

-- ═══════════════════════════════════════
--              بيانات تجريبية
-- ═══════════════════════════════════════
INSERT IGNORE INTO Products (name, price, description, image_url, emoji, stock, category) VALUES
('زعتر', 50, 'زعتر بلدي نقي، مزيج رائع من الزعتر البري والسمسم والتوابل الشرقية، مثالي مع زيت الزيتون على الفطور.', 'https://i.ibb.co/xST3V8Vz/IMG-20260429-WA0020.jpg', '🌿', 100, 'توابل'),
('سكر', 50, 'سكر أبيض ناعم نقي، مثالي للتحلية والمشروبات الساخنة والحلويات المنزلية الشهية.', 'https://i.ibb.co/p6bw3xvZ/IMG-20260429-WA0023.jpg', '🍬', 200, 'أساسيات'),
('ملح', 50, 'ملح طعام ناعم مكرر، أساسي لكل مطبخ، يضيف نكهة مثالية لجميع أطباقك اليومية.', 'https://i.ibb.co/jXrpHsj/IMG-20260429-WA0024.jpg', '🧂', 150, 'أساسيات'),
('زيت', 100, 'زيت نباتي نقي، مثالي للقلي والطبخ وإعداد أشهى الوجبات والمأكولات اليومية.', 'https://i.ibb.co/Z62pDvbr/IMG-20260429-WA0022.jpg', '🫒', 80, 'أساسيات'),
('تمر', 100, 'تمر خلاص فاخر، حلو المذاق وطري القوام، غني بالطاقة والعناصر الغذائية، مثالي للإفطار.', 'https://i.ibb.co/4ws5pKwq/IMG-20260429-WA0032.jpg', '🌴', 60, 'فواكه'),
('نوتيلا', 50, 'نوتيلا بالبندق والكاكاو، كريمة شوكولاتة لذيذة للدهن على الخبز والفطائر والحلويات.', 'https://i.ibb.co/jv2pM5gc/IMG-20260429-WA0035.jpg', '🍫', 40, 'حلويات'),
('حليب', 50, 'حليب طازج كامل الدسم، مصدر غني بالكالسيوم والبروتين، مثالي للشرب والطبخ.', 'https://i.ibb.co/Z1X78qnL/IMG-20260429-WA0033.jpg', '🥛', 120, 'ألبان'),
('لبن', 100, 'لبن زبادي طبيعي كامل الدسم، طازج ومثالي للطبخ والشرب، غني بالبروبيوتيك المفيد.', 'https://i.ibb.co/xSRQkThK/IMG-20260429-WA0034.jpg', '🫗', 90, 'ألبان'),
('سمنة', 250, 'سمنة بلدية نقية من حليب الأبقار، نكهة غنية وأصيلة، مثالية للطبخ والحلويات الشرقية.', 'https://i.ibb.co/ZRKWtS64/IMG-20260429-WA0029.jpg', '🧈', 30, 'ألبان');
