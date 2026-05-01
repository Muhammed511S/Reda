<?php
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - دكان الأخوة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:     #1a1a2e;
            --card:   #16213e;
            --accent: #e2a03f;
            --gold:   #f39c12;
            --red:    #e74c3c;
            --green:  #27ae60;
            --blue:   #2980b9;
            --text:   #ecf0f1;
            --text2:  #bdc3c7;
            --border: rgba(255,255,255,0.08);
            --shadow: 0 15px 40px rgba(0,0,0,0.4);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Cairo', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        /* ── Sidebar ── */
        .sidebar {
            position: fixed; top: 0; right: 0;
            width: 240px; height: 100vh;
            background: var(--card);
            border-left: 1px solid var(--border);
            padding: 25px 0;
            display: flex; flex-direction: column;
            z-index: 100;
        }
        .sidebar-logo {
            text-align: center; padding: 0 20px 25px;
            border-bottom: 1px solid var(--border);
            font-size: 20px; font-weight: 900;
            background: linear-gradient(135deg, var(--accent), var(--gold));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .sidebar-menu { padding: 20px 15px; flex: 1; }
        .menu-item {
            display: flex; align-items: center; gap: 12px;
            padding: 13px 18px; border-radius: 14px; cursor: pointer;
            font-size: 15px; font-weight: 600; color: var(--text2);
            transition: all 0.3s ease; margin-bottom: 6px;
            border: none; background: transparent; width: 100%;
            font-family: 'Cairo', sans-serif; text-align: right;
        }
        .menu-item:hover { background: rgba(226,160,63,0.1); color: var(--text); }
        .menu-item.active { background: linear-gradient(135deg, var(--accent), #d35400); color: #fff; }
        .logout-btn {
            margin: 15px; padding: 12px;
            background: rgba(231,76,60,0.15); border: 1px solid rgba(231,76,60,0.3);
            border-radius: 14px; color: var(--red); font-size: 15px; font-weight: 700;
            cursor: pointer; font-family: 'Cairo', sans-serif; transition: all 0.3s ease;
            width: calc(100% - 30px);
        }
        .logout-btn:hover { background: rgba(231,76,60,0.3); }

        .back-to-store-btn {
            margin: 8px 15px 0 15px; padding: 12px;
            background: rgba(41,128,185,0.15); border: 1px solid rgba(41,128,185,0.3);
            border-radius: 14px; color: #2980b9; font-size: 15px; font-weight: 700;
            cursor: pointer; font-family: 'Cairo', sans-serif; transition: all 0.3s ease;
            width: calc(100% - 30px);
        }
        .back-to-store-btn:hover { background: rgba(41,128,185,0.3); }
        
        /* ── Main ── */
        .main { margin-right: 240px; padding: 30px; min-height: 100vh; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title { font-size: 26px; font-weight: 900; color: var(--accent); }

        /* ── Stats ── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; margin-bottom: 35px; }
        .stat-card { background: var(--card); border: 1px solid var(--border); border-radius: 20px; padding: 22px; text-align: center; box-shadow: var(--shadow); }
        .stat-icon { font-size: 36px; margin-bottom: 10px; }
        .stat-num  { font-size: 32px; font-weight: 900; color: var(--gold); }
        .stat-label { font-size: 14px; color: var(--text2); margin-top: 4px; }

        /* ── Tabs ── */
        .tab-section { display: none; }
        .tab-section.active { display: block; }

        /* ── Table ── */
        .table-wrap { background: var(--card); border: 1px solid var(--border); border-radius: 20px; overflow: hidden; box-shadow: var(--shadow); }
        .table-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 25px; border-bottom: 1px solid var(--border); }
        .table-title { font-size: 18px; font-weight: 800; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 20px; text-align: right; border-bottom: 1px solid var(--border); font-size: 14px; }
        th { background: rgba(0,0,0,0.2); font-weight: 800; color: var(--text2); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(255,255,255,0.02); }

        /* ── Buttons ── */
        .btn { padding: 8px 16px; border-radius: 10px; border: none; cursor: pointer; font-size: 13px; font-weight: 700; font-family: 'Cairo', sans-serif; transition: all 0.2s ease; }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-edit    { background: rgba(41,128,185,0.2);  color: var(--blue);  border: 1px solid rgba(41,128,185,0.3); }
        .btn-hide    { background: rgba(230,126,34,0.2);  color: #e67e22;      border: 1px solid rgba(230,126,34,0.3); }
        .btn-show    { background: rgba(39,174,96,0.2);   color: var(--green); border: 1px solid rgba(39,174,96,0.3); }
        .btn-delete  { background: rgba(231,76,60,0.2);   color: var(--red);   border: 1px solid rgba(231,76,60,0.3); }
        .btn:hover { transform: translateY(-1px); opacity: 0.85; }
        .actions-cell { display: flex; gap: 6px; flex-wrap: wrap; }

        /* ── Badges ── */
        .badge { display: inline-block; padding: 4px 12px; border-radius: 50px; font-size: 12px; font-weight: 700; }
        .badge-active   { background: rgba(39,174,96,0.15);   color: var(--green); }
        .badge-inactive { background: rgba(127,140,141,0.15);  color: #7f8c8d; }
        .badge-pending  { background: rgba(230,126,34,0.15);   color: #e67e22; }
        .badge-done     { background: rgba(39,174,96,0.15);    color: var(--green); }
        .stock-low { color: #e67e22; font-weight: 700; }
        .stock-out { color: var(--red); font-weight: 700; }
        .stock-ok  { color: var(--green); }

        /* ── Modal ── */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.75); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-panel { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 30px; width: 92%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 30px 70px rgba(0,0,0,0.6); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .modal-title { font-size: 22px; font-weight: 900; color: var(--accent); }
        .modal-close { width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border); background: transparent; color: var(--text); cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; }
        .modal-close:hover { background: rgba(231,76,60,0.3); }

        /* ── Form ── */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { display: flex; flex-direction: column; gap: 7px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label { font-size: 13px; font-weight: 700; color: var(--text2); }
        .form-input, .form-select, .form-textarea { padding: 12px 16px; border-radius: 12px; border: 2px solid var(--border); background: var(--bg); color: var(--text); font-size: 15px; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: var(--accent); }
        .form-textarea { resize: vertical; min-height: 90px; }
        .form-select option { background: var(--card); }
        .form-submit { width: 100%; padding: 15px; background: linear-gradient(135deg, var(--accent), #d35400); border: none; color: #fff; border-radius: 50px; font-size: 17px; font-weight: 900; cursor: pointer; font-family: 'Cairo', sans-serif; margin-top: 8px; transition: all 0.3s ease; }
        .form-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(226,160,63,0.4); }

        /* ── Order Detail ── */
        .order-items { background: var(--bg); border-radius: 14px; padding: 15px; margin-top: 12px; }
        .order-item-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 14px; }
        .order-item-row:last-child { border-bottom: none; }

        /* ── Toast ── */
        .toast { position: fixed; bottom: 25px; left: 50%; transform: translateX(-50%) translateY(100px); background: linear-gradient(135deg, var(--green), #1abc9c); color: #fff; padding: 14px 28px; border-radius: 50px; font-weight: 700; z-index: 2000; transition: all 0.4s ease; opacity: 0; }
        .toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        .toast.error { background: linear-gradient(135deg, var(--red), #c0392b); }

        .img-preview { width: 80px; height: 80px; object-fit: contain; border-radius: 10px; background: #fff; padding: 4px; }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { margin-right: 0; padding: 15px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-logo">🏪 دكان الأخوة<br><small style="font-size:12px;opacity:0.7">لوحة التحكم</small></div>
    <div class="sidebar-menu">
        <button class="menu-item active" onclick="showTab('dashboard', this)">📊 الإحصائيات</button>
        <button class="menu-item" onclick="showTab('products', this)">📦 المنتجات</button>
        <button class="menu-item" onclick="showTab('orders', this)">🛒 الطلبات</button>
    </div>
    <!-- 🔴 تصحيح: الـ logout يذهب لـ login.php التي تعالجه بشكل صحيح -->
    <button class="back-to-store-btn" onclick="goBackToStore()">← العودة للمتجر</button>
    <form method="POST" action="login.php">
        <button type="submit" name="logout" value="1" class="logout-btn">🚪 تسجيل الخروج</button>
    </form>
</div>

<!-- Main -->
<div class="main">

    <!-- Dashboard -->
    <div class="tab-section active" id="tab-dashboard">
        <div class="page-header"><div class="page-title">📊 الإحصائيات العامة</div></div>
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card"><div class="stat-icon">⏳</div><div class="stat-num">...</div><div class="stat-label">جاري التحميل</div></div>
        </div>
    </div>

    <!-- Products -->
    <div class="tab-section" id="tab-products">
        <div class="page-header">
            <div class="page-title">📦 إدارة المنتجات</div>
            <button class="btn btn-primary" onclick="openAddModal()">➕ إضافة منتج</button>
        </div>
        <div class="table-wrap">
            <div class="table-header"><div class="table-title">قائمة المنتجات</div></div>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr><th>#</th><th>الصورة</th><th>المنتج</th><th>التصنيف</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th>الإجراءات</th></tr>
                    </thead>
                    <tbody id="productsTable">
                        <tr><td colspan="8" style="text-align:center;padding:30px;color:#7f8c8d;">جاري التحميل...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Orders -->
    <div class="tab-section" id="tab-orders">
        <div class="page-header"><div class="page-title">🛒 الطلبات الواردة</div></div>
        <div class="table-wrap">
            <div class="table-header"><div class="table-title">قائمة الطلبات</div></div>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr><th>#</th><th>العميل</th><th>الهاتف</th><th>المجموع</th><th>الحالة</th><th>التسليم</th><th>التاريخ</th><th>إجراءات</th></tr>
                    </thead>
                    <tbody id="ordersTable">
                        <tr><td colspan="7" style="text-align:center;padding:30px;color:#7f8c8d;">جاري التحميل...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Product Modal -->
<div class="modal-overlay" id="productModal">
    <div class="modal-panel">
        <div class="modal-header">
            <div class="modal-title" id="modalTitle">➕ إضافة منتج</div>
            <button class="modal-close" onclick="closeProductModal()">✕</button>
        </div>
        <input type="hidden" id="editProductId">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">📛 اسم المنتج *</label>
                <input type="text" id="pName" class="form-input" placeholder="مثال: زيت زيتون">
            </div>
            <div class="form-group">
                <label class="form-label">💰 السعر (ليرة) *</label>
                <input type="number" id="pPrice" class="form-input" placeholder="مثال: 100" min="0">
            </div>
            <div class="form-group">
                <label class="form-label">🏷️ التصنيف</label>
                <input type="text" id="pCategory" class="form-input" placeholder="مثال: ألبان">
            </div>
            <div class="form-group">
                <label class="form-label">😊 الإيموجي</label>
                <input type="text" id="pEmoji" class="form-input" placeholder="مثال: 🧈" maxlength="5">
            </div>
            <div class="form-group">
                <label class="form-label">📦 المخزون</label>
                <input type="number" id="pStock" class="form-input" placeholder="مثال: 50" min="0">
            </div>
            <div class="form-group" id="activeGroup" style="display:none;">
                <label class="form-label">👁️ الحالة</label>
                <select id="pActive" class="form-select">
                    <option value="1">✅ ظاهر</option>
                    <option value="0">❌ مخفي</option>
                </select>
            </div>
            <div class="form-group full">
                <label class="form-label">🖼️ رابط الصورة</label>
                <input type="text" id="pImage" class="form-input" placeholder="https://...">
            </div>
            <div class="form-group full">
                <label class="form-label">📝 الوصف</label>
                <textarea id="pDesc" class="form-textarea" placeholder="وصف المنتج..."></textarea>
            </div>
        </div>
        <button class="form-submit" onclick="submitProduct()">💾 حفظ المنتج</button>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal-overlay" id="orderModal">
    <div class="modal-panel">
        <div class="modal-header">
            <div class="modal-title">🛒 تفاصيل الطلب</div>
            <button class="modal-close" onclick="closeOrderModal()">✕</button>
        </div>
        <div id="orderDetail"></div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
const API_ADMIN = './';
const API_ROOT  = '../';
let allProducts = [];
let allOrders   = [];
let editMode    = false;

function showTab(tab, btn) {
    document.querySelectorAll('.tab-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.menu-item').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
    if (tab === 'products')  loadProducts();
    if (tab === 'orders')    loadOrders();
    if (tab === 'dashboard') loadDashboard();
}

function goBackToStore() {
    const segments = window.location.pathname.split('/').filter(Boolean);
    const apiIndex = segments.indexOf('api');
    const baseSegments = apiIndex >= 0 ? segments.slice(0, apiIndex) : segments.slice(0, segments.length - 2);
    const basePath = baseSegments.length ? '/' + baseSegments.join('/') : '';
    window.location.href = `${window.location.origin}${basePath}/index.php`;
}

async function apiFetch(url, options = {}) {
    const res = await fetch(url, options);
    if (res.redirected || res.status === 401) {
        window.location.href = 'login.php';
        return null;
    }
    return res;
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

async function loadDashboard() {
    try {
        const [pRes, oRes] = await Promise.all([
            apiFetch(API_ADMIN + 'admin_product.php').then(r => r?.json()),
            apiFetch(API_ADMIN + 'admin_orders.php').then(r => r?.json()),
        ]);
        if (!pRes || !oRes) return;
        const products       = pRes.products || [];
        const orders         = oRes.orders   || [];
        const totalRevenue   = orders.reduce((s, o) => s + parseFloat(o.total_price), 0);
        const outOfStock     = products.filter(p => p.stock === 0).length;
        const activeProducts = products.filter(p => p.is_active).length;
        document.getElementById('statsGrid').innerHTML = `
            <div class="stat-card"><div class="stat-icon">📦</div><div class="stat-num">${activeProducts}</div><div class="stat-label">منتج نشط</div></div>
            <div class="stat-card"><div class="stat-icon">🛒</div><div class="stat-num">${orders.length}</div><div class="stat-label">إجمالي الطلبات</div></div>
            <div class="stat-card"><div class="stat-icon">💰</div><div class="stat-num">${totalRevenue.toLocaleString()}</div><div class="stat-label">إجمالي المبيعات (ليرة)</div></div>
            <div class="stat-card"><div class="stat-icon">⚠️</div><div class="stat-num">${outOfStock}</div><div class="stat-label">منتج نفد مخزونه</div></div>
        `;
    } catch (err) {
        showToast('❌ خطأ في تحميل الإحصائيات', true);
    }
}

async function loadProducts() {
    try {
        const res   = await apiFetch(API_ADMIN + 'admin_product.php');
        if (!res) return;
        const data  = await res.json();
        allProducts = data.products || [];
        renderProductsTable();
    } catch (err) {
        showToast('❌ خطأ في تحميل المنتجات', true);
    }
}

function renderProductsTable() {
    const tbody = document.getElementById('productsTable');
    if (allProducts.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:30px;color:#7f8c8d;">لا توجد منتجات</td></tr>';
        return;
    }
    tbody.innerHTML = allProducts.map(p => {
        const stockClass = p.stock === 0 ? 'stock-out' : p.stock <= 10 ? 'stock-low' : 'stock-ok';
        const stockLabel = p.stock === 0 ? '❌ نفد' : p.stock;
        const imgHTML    = p.image_url
            ? `<img src="${p.image_url}" class="img-preview" onerror="this.style.display='none'">`
            : `<span style="font-size:30px">${p.emoji}</span>`;
        return `
            <tr>
                <td>${p.id}</td>
                <td>${imgHTML}</td>
                <td><strong>${p.emoji} ${escapeHtml(p.name)}</strong></td>
                <td>${escapeHtml(p.category)}</td>
                <td>${p.price} ل</td>
                <td class="${stockClass}">${stockLabel}</td>
                <td><span class="badge ${p.is_active ? 'badge-active' : 'badge-inactive'}">${p.is_active ? 'ظاهر' : 'مخفي'}</span></td>
                <td>
                    <div class="actions-cell">
                        <button class="btn btn-edit" onclick="openEditModal(${p.id})">✏️ تعديل</button>
                        ${p.is_active
                            ? `<button class="btn btn-hide" onclick="toggleProduct(${p.id}, 0)">🙈 إخفاء</button>`
                            : `<button class="btn btn-show" onclick="toggleProduct(${p.id}, 1)">👁️ إظهار</button>`}
                        <button class="btn btn-delete" data-id="${p.id}" onclick="deleteProduct(this)">🗑️ حذف</button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function openAddModal() {
    editMode = false;
    document.getElementById('modalTitle').textContent        = '➕ إضافة منتج جديد';
    document.getElementById('editProductId').value           = '';
    document.getElementById('activeGroup').style.display    = 'none';
    ['pName','pPrice','pCategory','pEmoji','pStock','pImage','pDesc'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('pEmoji').value    = '📦';
    document.getElementById('pStock').value    = '0';
    document.getElementById('pCategory').value = 'عام';
    document.getElementById('productModal').classList.add('active');
}

function openEditModal(id) {
    const p = allProducts.find(x => x.id === id);
    if (!p) return;
    editMode = true;
    document.getElementById('modalTitle').textContent        = '✏️ تعديل المنتج';
    document.getElementById('editProductId').value           = p.id;
    document.getElementById('pName').value                   = p.name;
    document.getElementById('pPrice').value                  = p.price;
    document.getElementById('pCategory').value               = p.category;
    document.getElementById('pEmoji').value                  = p.emoji;
    document.getElementById('pStock').value                  = p.stock;
    document.getElementById('pImage').value                  = p.image_url || '';
    document.getElementById('pDesc').value                   = p.description || '';
    document.getElementById('pActive').value                 = p.is_active;
    document.getElementById('activeGroup').style.display    = 'flex';
    document.getElementById('productModal').classList.add('active');
}

function closeProductModal() {
    document.getElementById('productModal').classList.remove('active');
}

async function submitProduct() {
    const name  = document.getElementById('pName').value.trim();
    const price = parseFloat(document.getElementById('pPrice').value);
    if (!name || !price || price <= 0) { showToast('⚠️ الاسم والسعر مطلوبان', true); return; }

    const payload = {
        name,
        price,
        description : document.getElementById('pDesc').value.trim(),
        image_url   : document.getElementById('pImage').value.trim(),
        emoji       : document.getElementById('pEmoji').value.trim() || '📦',
        stock       : parseInt(document.getElementById('pStock').value) || 0,
        category    : document.getElementById('pCategory').value.trim() || 'عام',
    };

    let url = API_ROOT + 'add_product.php';
    if (editMode) {
        payload.id        = parseInt(document.getElementById('editProductId').value);
        payload.is_active = parseInt(document.getElementById('pActive').value);
        url               = API_ROOT + 'edit_product.php';
    }

    try {
        const res  = await apiFetch(url, {
            method  : 'POST',
            headers : { 'Content-Type': 'application/json' },
            body    : JSON.stringify(payload),
        });
        if (!res) return;
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            closeProductModal();
            loadProducts();
            loadDashboard();
        } else {
            showToast('❌ ' + data.message, true);
        }
    } catch (err) {
        showToast('❌ حدث خطأ، حاول مجدداً', true);
    }
}

async function toggleProduct(id, active) {
    const p = allProducts.find(x => x.id === id);
    if (!p) return;
    const payload = {
        id, is_active : active,
        name          : p.name,
        price         : p.price,
        description   : p.description || '',
        image_url     : p.image_url   || '',
        emoji         : p.emoji,
        stock         : p.stock,
        category      : p.category,
    };
    try {
        const res  = await apiFetch(API_ROOT + 'edit_product.php', {
            method  : 'POST',
            headers : { 'Content-Type': 'application/json' },
            body    : JSON.stringify(payload),
        });
        if (!res) return;
        const data = await res.json();
        if (data.success) {
            showToast(active ? '👁️ تم إظهار المنتج' : '🙈 تم إخفاء المنتج');
            loadProducts();
            loadDashboard();
        } else {
            showToast('❌ ' + data.message, true);
        }
    } catch (err) {
        showToast('❌ حدث خطأ', true);
    }
}

function deleteProduct(btn) {
    const id = parseInt(btn.dataset.id);
    const p  = allProducts.find(x => x.id === id);
    if (!p) return;
    if (!confirm(`هل أنت متأكد من حذف "${p.name}" نهائياً؟\n\nإذا كان له طلبات مرتبطة، استخدم الإخفاء بدلاً من الحذف.`)) return;
    apiFetch(API_ROOT + 'delete_product.php', {
        method  : 'POST',
        headers : { 'Content-Type': 'application/json' },
        body    : JSON.stringify({ id, action: 'delete' }),
    })
    .then(res => res?.json())
    .then(data => {
        if (!data) return;
        if (data.success) { showToast(data.message); loadProducts(); loadDashboard(); }
        else              { showToast('❌ ' + data.message, true); }
    })
    .catch(() => showToast('❌ حدث خطأ', true));
}

async function loadOrders() {
    try {
        const res  = await apiFetch(API_ADMIN + 'admin_orders.php');
        if (!res) return;
        const data = await res.json();
        allOrders  = data.orders || [];
        renderOrdersTable();
    } catch (err) {
        showToast('❌ خطأ في تحميل الطلبات', true);
    }
}

function renderOrdersTable() {
    const tbody = document.getElementById('ordersTable');
    if (allOrders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:30px;color:#7f8c8d;">لا توجد طلبات بعد</td></tr>';
        return;
    }
    tbody.innerHTML = allOrders.map(o => {
        const deliveryDate = o.delivery_date ? new Date(o.delivery_date).toLocaleString('ar-SY') : 'غير محدد';
        const statusOptions = `
            <select onchange="updateOrderStatus(${o.id}, this.value)" style="padding:4px;border-radius:4px;border:1px solid #ddd;">
                <option value="pending" ${o.status === 'pending' ? 'selected' : ''}>⏳ معلق</option>
                <option value="delivered" ${o.status === 'delivered' ? 'selected' : ''}>✅ تم التسليم</option>
                <option value="cancelled" ${o.status === 'cancelled' ? 'selected' : ''}>❌ ملغي</option>
            </select>
        `;
        return `
        <tr>
            <td><strong>#${o.id}</strong></td>
            <td>${escapeHtml(o.customer_name)}</td>
            <td dir="ltr">${escapeHtml(o.phone)}</td>
            <td><strong>${o.total_price} ل</strong></td>
            <td>${statusOptions}</td>
            <td>${deliveryDate}</td>
            <td>${new Date(o.created_at).toLocaleDateString('ar-SY')}</td>
            <td><button class="btn btn-edit" onclick="showOrderDetail(${o.id})">👁️ عرض</button></td>
        </tr>
    `}).join('');
}

function showOrderDetail(id) {
    const o = allOrders.find(x => x.id === id);
    if (!o) return;
    const itemsHTML = (o.items || []).map(item => `
        <div class="order-item-row">
            <span>${item.emoji} ${escapeHtml(item.name)} × ${item.quantity}</span>
            <span>${(item.unit_price * item.quantity).toLocaleString()} ليرة</span>
        </div>
    `).join('');
    document.getElementById('orderDetail').innerHTML = `
        <p><strong>👤 العميل:</strong> ${escapeHtml(o.customer_name)}</p>
        <p style="margin-top:8px"><strong>📞 الهاتف:</strong> <span dir="ltr">${escapeHtml(o.phone)}</span></p>
        <p style="margin-top:8px"><strong>📅 التاريخ:</strong> ${new Date(o.created_at).toLocaleString('ar-SY')}</p>
        <div class="order-items">${itemsHTML || '<p style="color:#7f8c8d;text-align:center">لا توجد تفاصيل</p>'}</div>
        <div style="text-align:center;margin-top:18px;font-size:20px;font-weight:900;color:#f39c12;">
            💰 المجموع: ${parseFloat(o.total_price).toLocaleString()} ليرة
        </div>
    `;
    document.getElementById('orderModal').classList.add('active');
}

function closeOrderModal() {
    document.getElementById('orderModal').classList.remove('active');
}

async function updateOrderStatus(orderId, status) {
    try {
        const res = await apiFetch(API_ADMIN + 'update_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, status: status }),
        });
        if (!res) return;
        const data = await res.json();
        if (data.success) {
            showToast('✅ تم تحديث حالة الطلب');
            loadOrders();
            loadDashboard();
        } else {
            showToast('❌ ' + data.message, true);
        }
    } catch (err) {
        showToast('❌ خطأ في التحديث', true);
    }
}

function showToast(msg, isError = false) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className   = 'toast show' + (isError ? ' error' : '');
    setTimeout(() => t.classList.remove('show'), 2800);
}

document.getElementById('productModal').addEventListener('click', function(e) { if (e.target === this) closeProductModal(); });
document.getElementById('orderModal').addEventListener('click', function(e)   { if (e.target === this) closeOrderModal(); });

loadDashboard();
</script>
</body>
</html>