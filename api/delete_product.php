<?php
// ═══════════════════════════════════════
//         API حذف / إخفاء منتج
// ═══════════════════════════════════════

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بهذه العملية']);
    exit;
}

require_once __DIR__ . '/config.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'يُسمح بـ POST فقط']);
    exit;
}

// قراءة الـ JSON مع التحقق
$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'البيانات المرسلة غير صحيحة']);
    exit;
}

$id     = intval($body['id']   ?? 0);
$action = trim($body['action'] ?? 'hide');

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'معرّف المنتج مطلوب']);
    exit;
}

// التحقق من القيم المسموحة فقط
if (!in_array($action, ['hide', 'delete'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'إجراء غير صحيح']);
    exit;
}

$conn = getConnection();

if ($action === 'delete') {
    $stmt = $conn->prepare("DELETE FROM Products WHERE id = ?");
    $msg  = 'تم حذف المنتج نهائياً';
} else {
    $stmt = $conn->prepare("UPDATE Products SET is_active = 0 WHERE id = ?");
    $msg  = 'تم إخفاء المنتج مؤقتاً';
}

if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
    } else {
        echo json_encode(['success' => true, 'message' => $msg]);
    }
} else {
    error_log('Delete/Hide failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'العملية فشلت']);
}

$stmt->close();
$conn->close();