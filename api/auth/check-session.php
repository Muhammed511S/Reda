<?php
// ═══════════════════════════════════════
//    API التحقق من حالة الجلسة
// ═══════════════════════════════════════

require_once __DIR__ . '/../config.php';
setJsonHeaders();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (isset($_SESSION['customer_id'])) {
    echo json_encode([
        'success' => true,
        'logged_in' => true,
        'customer_id' => (int)$_SESSION['customer_id'],
        'name' => $_SESSION['customer_name'],
        'phone' => $_SESSION['customer_phone'],
        'email' => $_SESSION['customer_email'] ?? '',
    ]);
} else {
    echo json_encode([
        'success' => true,
        'logged_in' => false,
    ]);
}
