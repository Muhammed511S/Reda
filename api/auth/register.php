<?php
// ═══════════════════════════════════════
//    API تسجيل حساب جديد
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

$name     = trim($body['name']     ?? '');
$phone    = trim($body['phone']    ?? '');
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');

// التحقق من البيانات المطلوبة
if (!$name || !$phone || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'الاسم والهاتف وكلمة المرور مطلوبة']);
    exit;
}

// التحقق من صيغة الهاتف
if (!preg_match('/^\d{7,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'رقم الهاتف غير صحيح']);
    exit;
}

// التحقق من البريد (إذا تم توفيره)
if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني غير صحيح']);
    exit;
}

// التحقق من طول كلمة المرور
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
    exit;
}

// تشفير كلمة المرور
$passwordHash = password_hash($password, PASSWORD_BCRYPT);

$conn = getConnection();

// التحقق من عدم تكرار الهاتف
$checkStmt = $conn->prepare("SELECT id FROM Customers WHERE phone = ?");
if (!$checkStmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$checkStmt->bind_param('s', $phone);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'هذا الرقم مسجل بالفعل']);
    $checkStmt->close();
    $conn->close();
    exit;
}

$checkStmt->close();

// التحقق من عدم تكرار البريد (إذا تم توفيره)
if ($email) {
    $emailStmt = $conn->prepare("SELECT id FROM Customers WHERE email = ?");
    if (!$emailStmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
        $conn->close();
        exit;
    }
    $emailStmt->bind_param('s', $email);
    $emailStmt->execute();
    $emailResult = $emailStmt->get_result();
    
    if ($emailResult->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'هذا البريد مسجل بالفعل']);
        $emailStmt->close();
        $conn->close();
        exit;
    }
    $emailStmt->close();
}

// إدراج الزبون الجديد
$stmt = $conn->prepare("
    INSERT INTO Customers (name, phone, email, password_hash)
    VALUES (?, ?, ?, ?)
");

if (!$stmt) {
    error_log('Prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في الخادم']);
    $conn->close();
    exit;
}

$stmt->bind_param('ssss', $name, $phone, $email, $passwordHash);

if ($stmt->execute()) {
    $customerId = $conn->insert_id;
    
    // بدء جلسة للزبون الجديد
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ]);
    
    $_SESSION['customer_logged_in'] = true;
    $_SESSION['customer_id']        = $customerId;
    $_SESSION['customer_name']      = $name;
    $_SESSION['customer_phone']     = $phone;
    
    echo json_encode([
        'success' => true,
        'message' => 'تم إنشاء الحساب بنجاح',
        'customer_id' => $customerId,
        'name' => $name,
    ]);
} else {
    error_log('Insert failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'فشل في إنشاء الحساب']);
}

$stmt->close();
$conn->close();
