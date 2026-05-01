<?php
// ═══════════════════════════════════════
//         إعدادات قاعدة البيانات
// ═══════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'MySql@2003$&$');
define('DB_NAME', 'SuperMarketDB');

// ── الاتصال بقاعدة البيانات ─────────────
function getConnection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        http_response_code(500);
        // لا نكشف تفاصيل الخطأ للمستخدم
        error_log('DB Connection failed: ' . $conn->connect_error);
        die(json_encode([
            'success' => false,
            'message' => 'خطأ في الخادم، حاول لاحقاً'
        ]));
    }

    $conn->set_charset('utf8mb4');
    return $conn;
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