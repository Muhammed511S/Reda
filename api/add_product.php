<?php
// ═══════════════════════════════════════
//         API إضافة منتج جديد
// ═══════════════════════════════════════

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

$name        = trim($body['name']        ?? '');
$price       = floatval($body['price']   ?? 0);
$description = trim($body['description'] ?? '');
$image_url   = trim($body['image_url']   ?? '');
$emoji       = trim($body['emoji']       ?? '📦');
$stock       = intval($body['stock']     ?? 0);
$category    = trim($body['category']    ?? 'عام');

// التحقق من البيانات المطلوبة
if (!$name || $price <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'الاسم والسعر مطلوبان']);
    exit;
}

// التحقق من الطول الأقصى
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

$conn = getConnection();

$stmt = $conn->prepare("
    INSERT INTO Products (name, price, description, image_url, emoji, stock, category)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('sdsssis', $name, $price, $description, $image_url, $emoji, $stock, $category);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'id'      => $conn->insert_id,
        'message' => 'تمت إضافة المنتج بنجاح',
    ]);
} else {
    error_log('Insert failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'فشل في إضافة المنتج']);
}

$stmt->close();
$conn->close();