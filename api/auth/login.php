<?php
// ═══════════════════════════════════════
//    API تسجيل دخول
// ═══════════════════════════════════════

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

$identifier = trim($body['identifier'] ?? '');
$password   = trim($body['password']   ?? '');

if (!$identifier || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'المعرف وكلمة المرور مطلوبة']);
    exit;
}

$conn = getConnection();

// أولاً، جرب كزبون (باستخدام هاتف أو بريد)
$stmt = $conn->prepare("
    SELECT id, name, phone, email, password_hash
    FROM Customers
    WHERE phone = ? OR email = ?
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('ss', $identifier, $identifier);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // وجد كزبون
    $customer = $result->fetch_assoc();
    $stmt->close();

    // التحقق من كلمة المرور
    if (!password_verify($password, $customer['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'كلمة المرور غير صحيحة']);
        $conn->close();
        exit;
    }

    // بدء جلسة للزبون
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ]);

    session_regenerate_id(true);

    $_SESSION['customer_logged_in'] = true;
    $_SESSION['customer_id']        = (int)$customer['id'];
    $_SESSION['customer_name']      = $customer['name'];
    $_SESSION['customer_phone']     = $customer['phone'];
    $_SESSION['customer_email']     = $customer['email'];

    echo json_encode([
        'success' => true,
        'message' => 'تم تسجيل الدخول كزبون',
        'role' => 'customer',
        'customer_id' => (int)$customer['id'],
        'name' => $customer['name'],
    ]);

    $conn->close();
    exit;
}

$stmt->close();

// إذا لم يجد كزبون، جرب كمدير
if ($identifier === 'admin' && password_verify($password, '$2y$10$2kXO39SJYFz8iOkW5OZSK.vdAxPW0Uvl16XlwO0pL8KQ.4cyfUHZe')) {
    // بدء جلسة للمدير
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ]);

    session_regenerate_id(true);

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_name'] = 'المدير';

    echo json_encode([
        'success' => true,
        'message' => 'تم تسجيل الدخول كمدير',
        'role' => 'admin',
        'name' => 'المدير',
    ]);

    $conn->close();
    exit;
}

// لم يجد لا كزبون ولا كمدير
http_response_code(401);
echo json_encode(['success' => false, 'message' => 'المعرف أو كلمة المرور غير صحيحة']);

$conn->close();
