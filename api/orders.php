<?php
// ═══════════════════════════════════════
//    API حفظ طلب جديد (للعملاء)
// ═══════════════════════════════════════

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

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

$customer_name = trim($body['customer_name'] ?? '');
$phone         = trim($body['phone']         ?? '');
$items         = $body['items']              ?? [];

// التحقق من البيانات الأساسية
if (!$customer_name || !$phone || empty($items)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'بيانات الطلب ناقصة']);
    exit;
}

if (mb_strlen($customer_name) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'اسم العميل طويل جداً']);
    exit;
}

// التحقق إن الهاتف أرقام فقط (7 إلى 15 رقم)
if (!preg_match('/^\d{7,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'رقم الهاتف غير صحيح']);
    exit;
}

// التحقق إن items فعلاً array وعدده معقول
if (!is_array($items) || count($items) > 50) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'عدد المنتجات غير صحيح']);
    exit;
}

$conn = getConnection();
$hasIsActive = columnExists($conn, 'Products', 'is_active');
$totalColumn = columnExists($conn, 'Orders', 'total_price')
    ? 'total_price'
    : (columnExists($conn, 'Orders', 'total_amount') ? 'total_amount' : null);

if (!$totalColumn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم، حاول لاحقاً']);
    $conn->close();
    exit;
}

$conn->begin_transaction();

try {
    $total          = 0;
    $validatedItems = [];

    foreach ($items as $item) {
        $pid = intval($item['product_id'] ?? 0);
        $qty = intval($item['quantity']   ?? 0);

        if (!$pid || $qty <= 0) continue;

        // حد أقصى للكمية لمنتج واحد
        if ($qty > 999) {
            throw new Exception('الكمية المطلوبة تتجاوز الحد المسموح');
        }

        $productQuery = "SELECT id, name, price, stock FROM Products WHERE id = ?";
        if ($hasIsActive) {
            $productQuery .= ' AND is_active = 1';
        }

        $stmt = $conn->prepare($productQuery);

        if (!$stmt) {
            throw new Exception('خطأ في الخادم');
        }

        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            throw new Exception('أحد المنتجات غير متوفر');
        }

        if ($product['stock'] < $qty) {
            // نخبر المستخدم باسم المنتج بس بدون id
            throw new Exception("المخزون غير كافٍ للمنتج: {$product['name']}");
        }

        $total          += $product['price'] * $qty;
        $validatedItems[] = [
            'product_id' => $pid,
            'quantity'   => $qty,
            'unit_price' => $product['price'],
        ];
    }

    if (empty($validatedItems)) {
        throw new Exception('لا توجد منتجات صالحة في الطلب');
    }

    // حساب تاريخ التسليم (24 ساعة من الآن)
    $deliveryDate = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // إدخال الطلب مع customer_id (إذا كان المستخدم مسجل دخول)
    $customerId = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : NULL;
    
    if ($customerId) {
        $stmt = $conn->prepare(
            "INSERT INTO Orders (customer_id, customer_name, phone, {$totalColumn}, delivery_date) VALUES (?, ?, ?, ?, ?)"
        );
        if (!$stmt) throw new Exception('خطأ في الخادم');
        $stmt->bind_param('issds', $customerId, $customer_name, $phone, $total, $deliveryDate);
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO Orders (customer_name, phone, {$totalColumn}, delivery_date) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param('ssds', $customer_name, $phone, $total, $deliveryDate);
    }
    
    $stmt->execute();
    $orderId = $conn->insert_id;
    $stmt->close();

    // إدخال التفاصيل وتحديث المخزون
    foreach ($validatedItems as $vi) {
        $stmt = $conn->prepare("
            INSERT INTO OrderDetails (order_id, product_id, quantity, unit_price)
            VALUES (?, ?, ?, ?)
        ");
        if (!$stmt) throw new Exception('خطأ في الخادم');
        $stmt->bind_param('iiid', $orderId, $vi['product_id'], $vi['quantity'], $vi['unit_price']);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("
            UPDATE Products SET stock = stock - ? WHERE id = ? AND stock >= ?
        ");
        if (!$stmt) throw new Exception('خطأ في الخادم');
        $stmt->bind_param('iii', $vi['quantity'], $vi['product_id'], $vi['quantity']);
        $stmt->execute();

        // تحقق إن المخزون اتخصم فعلاً (race condition)
        if ($stmt->affected_rows === 0) {
            $stmt->close();
            throw new Exception('نفذ المخزون أثناء معالجة طلبك، حاول مجدداً');
        }
        $stmt->close();
    }

    $conn->commit();
    echo json_encode([
        'success'  => true,
        'order_id' => $orderId,
        'message'  => 'تم حفظ الطلب بنجاح',
    ]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();