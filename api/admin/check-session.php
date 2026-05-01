<?php
// ═══════════════════════════════════════
//    API التحقق من حالة جلسة الأدمن
// ═══════════════════════════════════════

require_once __DIR__ . '/../config.php';
setJsonHeaders();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (isset($_SESSION['admin_logged_in'])) {
    echo json_encode([
        'success' => true,
        'logged_in' => true,
        'admin_name' => $_SESSION['admin_name'] ?? 'الأدمن',
    ]);
} else {
    echo json_encode([
        'success' => true,
        'logged_in' => false,
    ]);
}