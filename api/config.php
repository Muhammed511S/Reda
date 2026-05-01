<?php
// ═══════════════════════════════════════
//         إعدادات قاعدة البيانات
// ═══════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'MySql@2003$&$');
define('DB_NAME', 'SuperMarketDB');

define('DB_FALLBACK_HOST', 'localhost');
define('DB_FALLBACK_USER', 'root');
define('DB_FALLBACK_PASS', 'MySql@2003$&$');
define('DB_FALLBACK_NAME', 'SuperMarketDB');

// ── الاتصال بقاعدة البيانات ─────────────
function getConnection(): mysqli {
    $primaryConfig = [
        'host' => DB_HOST,
        'user' => DB_USER,
        'pass' => DB_PASS,
        'name' => DB_NAME,
    ];

    $conn = connectDatabase($primaryConfig);
    if ($conn !== null) {
        return $conn;
    }

    error_log('Primary DB connection failed, trying fallback internal DB.');

    $fallbackConfig = [
        'host' => DB_FALLBACK_HOST,
        'user' => DB_FALLBACK_USER,
        'pass' => DB_FALLBACK_PASS,
        'name' => DB_FALLBACK_NAME,
    ];

    $conn = connectDatabase($fallbackConfig, true);
    if ($conn !== null) {
        return $conn;
    }

    http_response_code(500);
    error_log('Database connection failed for both primary and fallback.');
    die(json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم، حاول لاحقاً'
    ]));
}

function connectDatabase(array $config, bool $initializeIfMissing = false): ?mysqli {
    $conn = new mysqli($config['host'], $config['user'], $config['pass'], $config['name']);

    if ($conn->connect_errno) {
        if (!$initializeIfMissing) {
            return null;
        }

        $conn = new mysqli($config['host'], $config['user'], $config['pass']);
        if ($conn->connect_errno) {
            return null;
        }

        $dbName = $conn->real_escape_string($config['name']);
        if (!$conn->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            return null;
        }

        if (!$conn->select_db($config['name'])) {
            return null;
        }

        initializeInternalDatabase($conn);
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

function initializeInternalDatabase(mysqli $conn): void {
    $queries = [
        "CREATE TABLE IF NOT EXISTS Products (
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
        ) ENGINE=InnoDB CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS Customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(20) UNIQUE NOT NULL,
            email VARCHAR(255) UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS Orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NULL,
            customer_name VARCHAR(255) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            status ENUM('pending','delivered','cancelled') DEFAULT 'pending',
            delivery_date DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES Customers(id) ON DELETE SET NULL
        ) ENGINE=InnoDB CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS OrderDetails (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES Orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES Products(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS Admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            role ENUM('admin', 'superadmin') DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_username (username)
        ) ENGINE=InnoDB CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $sql) {
        if (!$conn->query($sql)) {
            error_log('initializeInternalDatabase failed: ' . $conn->error . ' SQL: ' . $sql);
        }
    }

    $result = $conn->query('SELECT COUNT(*) AS cnt FROM Products');
    if ($result) {
        $row = $result->fetch_assoc();
        if (!$row || (int)$row['cnt'] === 0) {
            $conn->query("INSERT IGNORE INTO Products (name, price, description, image_url, emoji, stock, category) VALUES
                ('زعتر', 50, 'زعتر بلدي نقي، مزيج رائع من الزعتر البري والسمسم والتوابل الشرقية، مثالي مع زيت الزيتون على الفطور.', 'https://i.ibb.co/xST3V8Vz/IMG-20260429-WA0020.jpg', '🌿', 100, 'توابل'),
                ('سكر', 50, 'سكر أبيض ناعم نقي، مثالي للتحلية والمشروبات الساخنة والحلويات المنزلية الشهية.', 'https://i.ibb.co/p6bw3xvZ/IMG-20260429-WA0023.jpg', '🍬', 200, 'أساسيات'),
                ('ملح', 50, 'ملح طعام ناعم مكرر، أساسي لكل مطبخ، يضيف نكهة مثالية لجميع أطباقك اليومية.', 'https://i.ibb.co/jXrpHsj/IMG-20260429-WA0024.jpg', '🧂', 150, 'أساسيات'),
                ('زيت', 100, 'زيت نباتي نقي، مثالي للقلي والطبخ وإعداد أشهى الوجبات والمأكولات اليومية.', 'https://i.ibb.co/Z62pDvbr/IMG-20260429-WA0022.jpg', '🫒', 80, 'أساسيات'),
                ('تمر', 100, 'تمر خلاص فاخر، حلو المذاق وطري القوام، غني بالطاقة والعناصر الغذائية، مثالي للإفطار.', 'https://i.ibb.co/4ws5pKwq/IMG-20260429-WA0032.jpg', '🌴', 60, 'فواكه'),
                ('نوتيلا', 50, 'نوتيلا بالبندق والكاكاو، كريمة شوكولاتة لذيذة للدهن على الخبز والفطائر والحلويات.', 'https://i.ibb.co/jv2pM5gc/IMG-20260429-WA0035.jpg', '🍫', 40, 'حلويات'),
                ('حليب', 50, 'حليب طازج كامل الدسم، مصدر غني بالكالسيوم والبروتين، مثالي للشرب والطبخ.', 'https://i.ibb.co/Z1X78qnL/IMG-20260429-WA0033.jpg', '🥛', 120, 'ألبان'),
                ('لبن', 100, 'لبن زبادي طبيعي كامل الدسم، طازج ومثالي للطبخ والشرب، غني بالبروبيوتيك المفيد.', 'https://i.ibb.co/xSRQkThK/IMG-20260429-WA0034.jpg', '🫗', 90, 'ألبان'),
                ('سمنة', 250, 'سمنة بلدية نقية من حليب الأبقار، نكهة غنية وأصيلة، مثالية للطبخ والحلويات الشرقية.', 'https://i.ibb.co/ZRKWtS64/IMG-20260429-WA0029.jpg', '🧈', 30, 'ألبان')");
        }
        $result->close();
    }
}

function columnExists(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare(
        'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('sss', DB_NAME, $table, $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return isset($row['cnt']) && (int)$row['cnt'] > 0;
}

// ── Headers موحدة لكل API ───────────────
function setJsonHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');

    // غيّر هذا إلى نطاقك الفعلي عند الرفع
    // مثال: header('Access-Control-Allow-Origin: https://yourdomain.com');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    // معالجة طلبات OPTIONS (preflight)
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}