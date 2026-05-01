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
    <title>حسابي - دكان الأخوة</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            color: #ecf0f1;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .header h1 {
            font-size: 28px;
            color: #e2a03f;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-details {
            text-align: right;
        }
        
        .user-name {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
        }
        
        .user-phone {
            font-size: 14px;
            color: #bdc3c7;
        }
        
        .logout-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Cairo', sans-serif;
        }
        
        .logout-btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }

        .back-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Cairo', sans-serif;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        
        .tab-btn {
            padding: 15px 25px;
            background: transparent;
            border: none;
            color: #bdc3c7;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
            font-family: 'Cairo', sans-serif;
            margin-bottom: -2px;
        }
        
        .tab-btn:hover {
            color: #e2a03f;
        }
        
        .tab-btn.active {
            color: #e2a03f;
            border-bottom-color: #e2a03f;
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .order-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .order-id {
            font-size: 16px;
            font-weight: 700;
            color: #e2a03f;
        }
        
        .order-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        
        .status-pending {
            background: rgba(230, 126, 34, 0.2);
            color: #e67e22;
        }
        
        .status-delivered {
            background: rgba(39, 174, 96, 0.2);
            color: #27ae60;
        }
        
        .status-cancelled {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
        }
        
        .status-done {
            background: rgba(39, 174, 96, 0.2);
            color: #27ae60;
        }
        
        .order-items {
            margin-bottom: 15px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-name {
            color: #bdc3c7;
        }
        
        .item-price {
            color: #e2a03f;
            font-weight: 700;
        }
        
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .order-total {
            font-size: 18px;
            font-weight: 700;
            color: #e2a03f;
        }
        
        .order-date {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .order-dates {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        
        .empty-msg {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            font-size: 16px;
            color: #bdc3c7;
        }
        
        .profile-form {
            max-width: 500px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #bdc3c7;
            font-size: 14px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 14px;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #e2a03f;
            background: rgba(255, 255, 255, 0.08);
        }
        
        .save-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #e2a03f, #d35400);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
        }
        
        .save-btn:hover {
            transform: translateY(-2px);
        }
        
        .toast {
            position: fixed;
            bottom: 25px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: linear-gradient(135deg, #27ae60, #1abc9c);
            color: #fff;
            padding: 14px 28px;
            border-radius: 50px;
            font-weight: 700;
            z-index: 2000;
            transition: all 0.4s ease;
            opacity: 0;
        }
        
        .toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        
        .toast.error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🏪 دكان الأخوة - حسابي</h1>
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name" id="userName">جاري التحميل...</div>
                    <div class="user-phone" id="userPhone"></div>
                </div>
                <button class="back-btn" onclick="goBack()">← العودة للمتجر</button>
                <button class="logout-btn" onclick="logout()">تسجيل الخروج</button>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('orders', this)">🛒 طلباتي</button>
            <button class="tab-btn" onclick="switchTab('profile', this)">👤 ملفي الشخصي</button>
        </div>
        
        <!-- Orders Tab -->
        <div class="tab-content active" id="tab-orders">
            <div id="ordersContainer" class="loading">جاري تحميل الطلبات...</div>
        </div>
        
        <!-- Profile Tab -->
        <div class="tab-content" id="tab-profile">
            <div class="profile-form">
                <div class="form-group">
                    <label class="form-label">👤 الاسم</label>
                    <input type="text" id="profileName" class="form-input" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">📞 الهاتف</label>
                    <input type="tel" id="profilePhone" class="form-input" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">📧 البريد الإلكتروني</label>
                    <input type="email" id="profileEmail" class="form-input" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">🔐 كلمة المرور الجديدة</label>
                    <input type="password" id="profilePassword" class="form-input" placeholder="اترك فارغ إذا لم تريد التغيير">
                </div>
                <button class="save-btn" onclick="updateProfile()">💾 حفظ التغييرات</button>
            </div>
        </div>
    </div>
    
    <div class="toast" id="toast"></div>
    
    <script>
        const API_BASE = 'api/';
        
        async function checkSession() {
            try {
                const res = await fetch(API_BASE + 'auth/check-session.php');
                const data = await res.json();
                
                if (!data.logged_in) {
                    window.location.href = 'index.html';
                    return;
                }
                
                // تحديث بيانات المستخدم
                document.getElementById('userName').textContent = data.name;
                document.getElementById('userPhone').textContent = data.phone;
                document.getElementById('profileName').value = data.name;
                document.getElementById('profilePhone').value = data.phone;
                document.getElementById('profileEmail').value = data.email || '';
                
                loadOrders();
            } catch (err) {
                console.error(err);
                showToast('❌ خطأ في التحقق من الجلسة', true);
            }
        }
        
        async function loadOrders() {
            try {
                const res = await fetch(API_BASE + 'auth/customer-orders.php');
                const data = await res.json();
                
                const container = document.getElementById('ordersContainer');
                
                if (!data.success || data.orders.length === 0) {
                    container.innerHTML = '<div class="empty-msg">📦 لا توجد طلبات حتى الآن</div>';
                    return;
                }
                
                container.innerHTML = data.orders.map(order => {
                    const deliveryDate = order.delivery_date ? new Date(order.delivery_date).toLocaleString('ar-SY') : 'غير محدد';
                    let statusText = '';
                    let statusClass = '';
                    
                    if (order.status === 'pending') {
                        statusText = '⏳ قيد المعالجة';
                        statusClass = 'status-pending';
                    } else if (order.status === 'delivered') {
                        statusText = '✅ تم التسليم';
                        statusClass = 'status-delivered';
                    } else if (order.status === 'cancelled') {
                        statusText = '❌ ملغي';
                        statusClass = 'status-cancelled';
                    }
                    
                    return `
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-id">#${order.id}</span>
                            <span class="order-status ${statusClass}">${statusText}</span>
                        </div>
                        <div class="order-items">
                            ${order.items.map(item => `
                                <div class="order-item">
                                    <span class="item-name">${item.emoji} ${item.name} × ${item.quantity}</span>
                                    <span class="item-price">${(item.unit_price * item.quantity).toLocaleString()} ليرة</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="order-footer">
                            <span class="order-total">💰 ${order.total_price.toLocaleString()} ليرة</span>
                            <div class="order-dates">
                                <span class="order-date">${new Date(order.created_at).toLocaleDateString('ar-SY')}</span>
                                <span class="order-delivery">🚚 التسليم: ${deliveryDate}</span>
                            </div>
                        </div>
                    </div>
                `}).join('');
            } catch (err) {
                console.error(err);
                showToast('❌ خطأ في تحميل الطلبات', true);
            }
        }
        
        function switchTab(tab, btn) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            
            document.getElementById('tab-' + tab).classList.add('active');
            btn.classList.add('active');
        }
        
        async function logout() {
            try {
                await fetch(API_BASE + 'auth/logout.php');
                showToast('✅ تم تسجيل الخروج بنجاح');
                setTimeout(() => {
                    window.location.href = 'index.php';
                }, 1500);
            } catch (err) {
                console.error(err);
                showToast('❌ خطأ في تسجيل الخروج', true);
            }
        }

        function goBack() {
            window.location.href = 'index.php';
        }
        
        async function updateProfile() {
            const name = document.getElementById('profileName').value;
            const password = document.getElementById('profilePassword').value;
            
            if (!password) {
                showToast('⚠️ أدخل كلمة المرور الجديدة', true);
                return;
            }
            
            try {
                const res = await fetch(API_BASE + 'auth/update-profile.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ password }),
                });
                
                const data = await res.json();
                
                if (data.success) {
                    showToast('✅ تم تحديث الملف الشخصي');
                    document.getElementById('profilePassword').value = '';
                } else {
                    showToast('❌ ' + data.message, true);
                }
            } catch (err) {
                console.error(err);
                showToast('❌ خطأ في التحديث', true);
            }
        }
        
        function showToast(msg, isError = false) {
            const toast = document.getElementById('toast');
            toast.textContent = msg;
            toast.classList.toggle('error', isError);
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
        
        // تحميل البيانات عند فتح الصفحة
        checkSession();
    </script>
</body>
</html>
