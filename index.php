<?php
// ═══════════════════════════════════════════════════════════════
//          حماية الصفحة - التحقق من الجلسة
// ═══════════════════════════════════════════════════════════════

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

// إذا لم يكن مسجل دخول، اعده إلى صفحة الدخول
if (!isset($_SESSION['customer_logged_in'])) {
    header('Location: index.html');
    exit;
}
?> 
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="دكان الأخوة - تسوق مواد غذائية بأفضل الأسعار">
    <title>دكان الأخوة - مواد غذائية</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="bg-pattern"></div>

    <div class="container">

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="shop-name">🏪 دكان الأخوة</div>
            <div class="top-actions">
                <button class="icon-btn" onclick="toggleTheme()" title="تغيير المظهر">🌓</button>
                <button class="icon-btn" onclick="toggleSound()" id="soundBtn" title="الصوت">🔊</button>
                <button class="icon-btn" id="authBtn" onclick="goToAuth()" title="حسابي">👤</button>
                <button class="cart-btn" onclick="openCart()">
                    🛒 سلة المشتريات
                    <span class="cart-badge" id="cartBadge">0</span>
                </button>
            </div>
        </div>

        <!-- Search -->
        <div class="search-wrapper">
            <input
                type="text"
                class="search-box"
                id="searchInput"
                placeholder="🔍 ابحث عن منتج..."
                oninput="handleSearch()"
                autocomplete="off"
            >
            <div class="suggestions-dropdown" id="suggestions"></div>
        </div>

        <!-- Categories Bar -->
        <div class="categories-bar" id="categoriesBar"></div>

        <!-- Loading Spinner -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner"></div>
            <span>جاري تحميل المنتجات...</span>
        </div>

        <!-- Products -->
        <div class="section-title">📦 جميع المنتجات</div>
        <div class="products-grid" id="productsGrid"></div>

    </div>

    <!-- Product Detail Modal -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-panel">
            <div class="modal-header">
                <div class="modal-title">📋 تفاصيل المنتج</div>
                <button class="modal-close" onclick="closeDetail()">✕</button>
            </div>
            <div id="detailContent"></div>
        </div>
    </div>

    <!-- Cart Modal -->
    <div class="modal-overlay" id="cartModal">
        <div class="modal-panel">
            <div class="modal-header">
                <div class="modal-title">🛒 سلة المشتريات</div>
                <button class="modal-close" onclick="closeCart()">✕</button>
            </div>
            <div id="cartItems"></div>
            <div class="total-box" id="cartTotal" style="display:none;"></div>
            <button class="send-btn" id="sendOrderBtn" style="display:none;" onclick="openOrderForm()">
                📱 تأكيد الطلب وإرساله
            </button>
        </div>
    </div>

    <!-- Order Form Modal -->
    <div class="modal-overlay" id="orderFormModal">
        <div class="modal-panel">
            <div class="modal-header">
                <div class="modal-title">📝 بيانات الطلب</div>
                <button class="modal-close" onclick="closeOrderForm()">✕</button>
            </div>
            <div class="order-form">
                <label class="form-label">👤 اسمك الكريم</label>
                <input type="text" id="customerName" class="form-input"
                       placeholder="أدخل اسمك..."
                       maxlength="100"
                       autocomplete="name">

                <label class="form-label">📞 رقم الهاتف</label>
                <input type="tel" id="customerPhone" class="form-input"
                       placeholder="أدخل رقم هاتفك..."
                       maxlength="15"
                       autocomplete="tel">

                <button class="send-btn" id="confirmOrderBtn" onclick="confirmOrder()">
                    ✅ تأكيد وإرسال عبر واتساب
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast-msg" id="toast"></div>

    <script src="script.js"></script>
    <script>
        // Check if user is logged in and update UI accordingly
        async function initAuth() {
            try {
                const res = await fetch('api/auth/check-session.php');
                const data = await res.json();
                
                if (data.logged_in) {
                    const authBtn = document.getElementById('authBtn');
                    authBtn.innerHTML = '👤 ' + data.name;
                    authBtn.title = data.name;
                    authBtn.onclick = () => window.location.href = 'my-account.php';
                    
                    // Add logout button
                    const logoutBtn = document.createElement('button');
                    logoutBtn.className = 'icon-btn';
                    logoutBtn.innerHTML = '🚪';
                    logoutBtn.title = 'تسجيل الخروج';
                    logoutBtn.onclick = logout;
                    document.querySelector('.top-actions').insertBefore(logoutBtn, document.querySelector('.cart-btn'));
                }
            } catch (err) {
                console.error('Auth check failed:', err);
            }
        }
        
        async function logout() {
            try {
                await fetch('api/auth/logout.php');
                showToast('✅ تم تسجيل الخروج بنجاح');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } catch (err) {
                console.error(err);
                showToast('❌ خطأ في تسجيل الخروج', true);
            }
        }
        
        function showToast(msg, isError = false) {
            const toast = document.createElement('div');
            toast.className = 'toast-msg' + (isError ? ' error' : '');
            toast.textContent = msg;
            document.body.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 100);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => document.body.removeChild(toast), 300);
            }, 3000);
        }
        
        // Initialize auth check when page loads
        document.addEventListener('DOMContentLoaded', initAuth);
    </script>
</body>
</html>