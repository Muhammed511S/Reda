<?php
// ═══════════════════════════════════════
//    API جلب طلبات الزبون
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

$customerId = (int)$_SESSION['customer_id'];

$conn = getConnection();
$totalColumn = columnExists($conn, 'Orders', 'total_price')
    ? 'o.total_price'
    : (columnExists($conn, 'Orders', 'total_amount') ? 'o.total_amount AS total_price' : '0 AS total_price');

$stmt = $conn->prepare("
    SELECT
        o.id,
        o.customer_name,
        o.phone,
        {$totalColumn},
        o.status,
        o.created_at,
        o.delivery_date,
        od.quantity,
        od.unit_price,
        p.name AS product_name,
        p.emoji
    FROM Orders o
    LEFT JOIN OrderDetails od ON od.order_id = o.id
    LEFT JOIN Products p ON p.id = od.product_id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC, o.id DESC
");

if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('i', $customerId);
$stmt->execute();
$result = $stmt->get_result();

$ordersMap = [];
while ($row = $result->fetch_assoc()) {
    $oid = (int)$row['id'];

    if (!isset($ordersMap[$oid])) {
        $ordersMap[$oid] = [
            'id'            => $oid,
            'customer_name' => $row['customer_name'],
            'phone'         => $row['phone'],
            'total_price'   => (float)$row['total_price'],
            'status'        => $row['status'],
            'created_at'    => $row['created_at'],
            'delivery_date' => $row['delivery_date'],
            'items'         => [],
        ];
    }

    if ($row['product_name']) {
        $ordersMap[$oid]['items'][] = [
            'name'       => $row['product_name'],
            'emoji'      => $row['emoji'],
            'quantity'   => (int)$row['quantity'],
            'unit_price' => (float)$row['unit_price'],
        ];
    }
}

echo json_encode([
    'success' => true,
    'orders' => array_values($ordersMap)
]);

$stmt->close();
$conn->close();
