<?php
// ═══════════════════════════════════════
//    API تحديث ملف الزبون
// ═══════════════════════════════════════

require_once __DIR__ . '/../config.php';
setJsonHeaders();

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (!isset($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'يُسمح بـ POST فقط']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'البيانات المرسلة غير صحيحة']);
    exit;
}

$password = trim($body['password'] ?? '');
$customerId = (int)$_SESSION['customer_id'];

if (!$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'كلمة المرور مطلوبة']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
    exit;
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);

$conn = getConnection();

$stmt = $conn->prepare("
    UPDATE Customers
    SET password_hash = ?
    WHERE id = ?
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('si', $passwordHash, $customerId);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'تم تحديث كلمة المرور بنجاح',
    ]);
} else {
    error_log('Update failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'فشل في تحديث الملف الشخصي']);
}

$stmt->close();
$conn->close();
