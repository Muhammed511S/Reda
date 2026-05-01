<?php
// ═══════════════════════════════════════
//    API تسجيل خروج
// ═══════════════════════════════════════

require_once __DIR__ . '/../config.php';
setJsonHeaders();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

// حذف جميع بيانات الجلسة
$_SESSION = [];

// حذف ملف الجلسة
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

echo json_encode([
    'success' => true,
    'message' => 'تم تسجيل الخروج بنجاح'
]);
