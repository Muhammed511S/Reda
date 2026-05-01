<?php
// ═══════════════════════════════════════
//    API جلب كل المنتجات (للأدمن)
// ═══════════════════════════════════════

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

// التحقق من الجلسة أولاً قبل أي شيء
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

// المسار الصحيح: نرجع مجلد للأعلى للوصول لـ config.php
require_once __DIR__ . '/../config.php';
setJsonHeaders();

$conn = getConnection();
$selectIsActive = columnExists($conn, 'Products', 'is_active')
    ? 'is_active'
    : '1 AS is_active';
$result = $conn->query("
    SELECT id, name, price, description, image_url, emoji, stock, category, {$selectIsActive}, created_at
    FROM Products
    ORDER BY id DESC
");

if (!$result) {
    error_log('admin_product.php query failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في جلب المنتجات']);
    $conn->close();
    exit;
}

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = [
        'id'          => (int)$row['id'],
        'name'        => $row['name'],
        'price'       => (float)$row['price'],
        'description' => $row['description'],
        'image_url'   => $row['image_url'],
        'emoji'       => $row['emoji'],
        'stock'       => (int)$row['stock'],
        'category'    => $row['category'],
        'is_active'   => (int)$row['is_active'],
        'created_at'  => $row['created_at'],
    ];
}

echo json_encode(['success' => true, 'products' => $products]);
$conn->close();