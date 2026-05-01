<?php
// ═══════════════════════════════════════
//         صفحة تسجيل دخول الأدمن
// ═══════════════════════════════════════

// PHP أولاً قبل أي HTML
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    // 'cookie_secure' => true, // فعّل عند HTTPS
]);

// ── تسجيل الخروج ──────────────────────
if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: ../../index.html');
    exit;
}

// إذا مسجل دخول، اذهب للوحة
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

// ── بيانات الدخول ──────────────────────
// لتوليد hash جديد شغّل هذا مرة واحدة:
// echo password_hash('كلمة_مرورك', PASSWORD_BCRYPT);
define('ADMIN_USER', 'admin');
define('ADMIN_PASS_HASH', '$2y$10$2kXO39SJYFz8iOkW5OZSK.vdAxPW0Uvl16XlwO0pL8KQ.4cyfUHZe');

// ── حماية Brute Force ──────────────────
$maxAttempts  = 5;
$lockDuration = 15 * 60; // 15 دقيقة

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['first_attempt']  = time();
}

// إعادة تصفير بعد انتهاء مدة الحظر
if (time() - $_SESSION['first_attempt'] > $lockDuration) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['first_attempt']  = time();
}

$isLocked = $_SESSION['login_attempts'] >= $maxAttempts;

// ── CSRF Token ─────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked) {

    // التحقق من CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'طلب غير صحيح، حاول مجدداً';
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = trim($_POST['password'] ?? '');

        // password_verify أآمن من SHA256
        if ($user === ADMIN_USER && password_verify($pass, ADMIN_PASS_HASH)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['login_attempts']  = 0;
            // تجديد CSRF بعد الدخول
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['login_attempts']++;
            $remaining = $maxAttempts - $_SESSION['login_attempts'];
            $error     = $remaining > 0
                ? "بيانات خاطئة — تبقى لك $remaining محاولة"
                : 'تم حظرك مؤقتاً، حاول بعد 15 دقيقة';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول الأدمن - دكان الأخوة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Cairo', sans-serif;
            background: #1a1a2e;
            color: #ecf0f1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: #16213e;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
            padding: 40px;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 30px 70px rgba(0,0,0,0.5);
            text-align: center;
        }
        .login-icon { font-size: 60px; margin-bottom: 15px; }
        .login-title {
            font-size: 26px;
            font-weight: 900;
            background: linear-gradient(135deg, #e2a03f, #f39c12);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        .login-sub { color: #7f8c8d; margin-bottom: 30px; font-size: 14px; }
        .form-group { margin-bottom: 18px; text-align: right; }
        .form-label { display: block; font-size: 14px; font-weight: 700; color: #bdc3c7; margin-bottom: 8px; }
        .form-input {
            width: 100%;
            padding: 14px 18px;
            border-radius: 14px;
            border: 2px solid rgba(255,255,255,0.08);
            background: #1a1a2e;
            color: #ecf0f1;
            font-size: 16px;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: #e2a03f;
            box-shadow: 0 0 0 3px rgba(226,160,63,0.15);
        }
        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #e2a03f, #c0392b);
            border: none;
            color: #fff;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 900;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
            margin-top: 8px;
        }
        .login-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(226,160,63,0.4); }
        .login-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .error-msg {
            background: rgba(231,76,60,0.15);
            color: #e74c3c;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-weight: 700;
        }
        .lock-msg {
            background: rgba(231,76,60,0.25);
            color: #e74c3c;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-weight: 700;
            font-size: 15px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-icon">🔐</div>
        <div class="login-title">لوحة التحكم</div>
        <div class="login-sub">دكان الأخوة - للإدارة فقط</div>

        <?php if ($isLocked): ?>
            <div class="lock-msg">🔒 تم حظر الدخول مؤقتاً بسبب محاولات متعددة<br>حاول بعد 15 دقيقة</div>
        <?php elseif ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <div class="form-group">
                <label class="form-label">👤 اسم المستخدم</label>
                <input type="text" name="username" class="form-input"
                       placeholder="أدخل اسم المستخدم..."
                       required autocomplete="username"
                       <?= $isLocked ? 'disabled' : '' ?>>
            </div>
            <div class="form-group">
                <label class="form-label">🔑 كلمة المرور</label>
                <input type="password" name="password" class="form-input"
                       placeholder="أدخل كلمة المرور..."
                       required autocomplete="current-password"
                       <?= $isLocked ? 'disabled' : '' ?>>
            </div>
            <button type="submit" class="login-btn" <?= $isLocked ? 'disabled' : '' ?>>
                🚪 دخول
            </button>
        </form>
    </div>
</body>
</html>