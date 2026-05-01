<?php
// ═══════════════════════════════════════
//         API تعديل منتج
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

$id          = intval($body['id']        ?? 0);
$name        = trim($body['name']        ?? '');
$price       = floatval($body['price']   ?? 0);
$description = trim($body['description'] ?? '');
$image_url   = trim($body['image_url']   ?? '');
$emoji       = trim($body['emoji']       ?? '📦');
$stock       = intval($body['stock']     ?? 0);
$category    = trim($body['category']    ?? 'عام');
$is_active   = intval($body['is_active'] ?? 1);

// التحقق من البيانات
if (!$id || !$name || $price <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'بيانات ناقصة أو غير صحيحة']);
    exit;
}

if (mb_strlen($name) > 255 || mb_strlen($category) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'الاسم أو التصنيف طويل جداً']);
    exit;
}

if ($stock < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'المخزون لا يمكن أن يكون سالباً']);
    exit;
}

// is_active يجب أن يكون 0 أو 1 فقط
$is_active = ($is_active === 1) ? 1 : 0;

$conn = getConnection();

$stmt = $conn->prepare("
    UPDATE Products
    SET name=?, price=?, description=?, image_url=?, emoji=?, stock=?, category=?, is_active=?
    WHERE id=?
");

if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('sdsssiisi', $name, $price, $description, $image_url, $emoji, $stock, $category, $is_active, $id);

if ($stmt->execute()) {
    // التحقق إن المنتج موجود فعلاً وتم تعديله
    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
    } else {
        echo json_encode(['success' => true, 'message' => 'تم تحديث المنتج بنجاح']);
    }
} else {
    error_log('Update failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'فشل في تحديث المنتج']);
}

$stmt->close();
$conn->close();