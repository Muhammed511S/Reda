<?php
// ═══════════════════════════════════════
//    API جلب المنتجات (للعملاء)
// ═══════════════════════════════════════

require_once __DIR__ . '/config.php';
setJsonHeaders();

$conn = getConnection();

$category = trim($_GET['category'] ?? '');
$isActiveColumn = columnExists($conn, 'Products', 'is_active');

$whereClauses = [];
$params       = [];
$types        = '';

if ($isActiveColumn) {
    $whereClauses[] = 'is_active = 1';
}

if ($category && $category !== 'الكل') {
    $whereClauses[] = 'category = ?';
    $params[] = $category;
    $types   .= 's';
}

$query = "SELECT id, name, price, description, image_url, emoji, stock, category FROM Products";
if (!empty($whereClauses)) {
    $query .= ' WHERE ' . implode(' AND ', $whereClauses);
}
$query .= ' ORDER BY id DESC';

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
        $conn->close();
        exit;
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
    if (!$result) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
        $conn->close();
        exit;
    }
}

$products        = [];
$categoriesFound = [];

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
    ];

    // نجمع التصنيفات من نفس البيانات — بدون query ثانية
    if (!empty($row['category']) && !in_array($row['category'], $categoriesFound)) {
        $categoriesFound[] = $row['category'];
    }
}

// لو فلترنا بتصنيف معين، نجيب كل التصنيفات المتاحة بـ query منفصلة
if ($category && $category !== 'الكل') {
    $categoryWhere = [];
    if ($isActiveColumn) {
        $categoryWhere[] = 'is_active = 1';
    }
    $categoryWhere[] = 'category IS NOT NULL';
    $categoryWhere[] = "category != ''";

    $catQuery = "SELECT DISTINCT category FROM Products WHERE " . implode(' AND ', $categoryWhere) . " ORDER BY category";
    $catResult = $conn->query($catQuery);
    $categoriesFound = [];
    while ($row = $catResult->fetch_assoc()) {
        $categoriesFound[] = $row['category'];
    }
}

sort($categoriesFound);
$categories = array_merge(['الكل'], $categoriesFound);

echo json_encode([
    'success'    => true,
    'products'   => $products,
    'categories' => $categories,
]);

$conn->close();