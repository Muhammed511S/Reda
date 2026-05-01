<?php
// ═══════════════════════════════════════
//    API تحديث حالة الطلب (للأدمن)
// ═══════════════════════════════════════

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

require_once __DIR__ . '/../config.php';
setJsonHeaders();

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

$orderId = intval($body['order_id'] ?? 0);
$status = trim($body['status'] ?? '');
$deliveryDate = trim($body['delivery_date'] ?? '');

if (!$orderId || !in_array($status, ['pending', 'delivered', 'cancelled'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'بيانات غير صحيحة']);
    exit;
}

$conn = getConnection();

// التحقق من وجود الطلب
$stmt = $conn->prepare("SELECT id FROM Orders WHERE id = ?");
$stmt->bind_param('i', $orderId);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'الطلب غير موجود']);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// تحديث الطلب
if ($deliveryDate) {
    $stmt = $conn->prepare("UPDATE Orders SET status = ?, delivery_date = ? WHERE id = ?");
    $stmt->bind_param('ssi', $status, $deliveryDate, $orderId);
} else {
    $stmt = $conn->prepare("UPDATE Orders SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $orderId);
}

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'تم تحديث الطلب بنجاح'
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'فشل في تحديث الطلب']);
}

$stmt->close();
$conn->close();