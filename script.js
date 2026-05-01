// ═══════════════════════════════════════
//         دكان الأخوة - script.js
// ═══════════════════════════════════════

const API_BASE     = 'api/';
const WHATSAPP_NUM = '963997776917'; // ← غيّر هنا فقط لو تغير الرقم

// ── State ────────────────────────────────
let productsData  = [];
let cart          = [];
let soundOn       = true;
let isDark        = true;
let isSendingOrder = false; // حماية من النقر المزدوج
let currentCustomer = null; // بيانات الزبون المسجل

// ══════════════════════════════════════════
//               جلب البيانات من API
// ══════════════════════════════════════════

async function fetchProducts(category = null) {
    try {
        showLoading(true);
        const url = category && category !== 'الكل'
            ? `${API_BASE}products.php?category=${encodeURIComponent(category)}`
            : `${API_BASE}products.php`;

        const res  = await fetch(url);
        const data = await res.json();

        if (!data.success) throw new Error(data.message);

        productsData = data.products;
        renderProducts();
        renderCategories(data.categories);

    } catch (err) {
        showToast('❌ خطأ في تحميل المنتجات');
        console.error(err);
    } finally {
        showLoading(false);
    }
}

async function saveOrder(customerName, phone) {
    const items = cart.map(x => ({
        product_id : x.id,
        quantity   : x.qty,
    }));

    try {
        const res = await fetch(`${API_BASE}orders.php`, {
            method  : 'POST',
            headers : { 'Content-Type': 'application/json' },
            body    : JSON.stringify({ customer_name: customerName, phone, items }),
        });
        return await res.json();
    } catch (err) {
        // network error
        return { success: false, message: 'تعذر الاتصال بالخادم، تحقق من الإنترنت' };
    }
}

// ══════════════════════════════════════════
//               واجهة التحميل
// ══════════════════════════════════════════

function showLoading(show) {
    document.getElementById('loadingSpinner').style.display = show ? 'flex' : 'none';
}

// ══════════════════════════════════════════
//               التصنيفات
// ══════════════════════════════════════════

function renderCategories(categories) {
    const bar = document.getElementById('categoriesBar');
    bar.innerHTML = categories.map(cat => `
        <button class="cat-btn ${cat === 'الكل' ? 'active' : ''}"
                onclick="selectCategory('${cat}', this)">
            ${cat}
        </button>
    `).join('');
}

function selectCategory(cat, btn) {
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    fetchProducts(cat);
}

// ══════════════════════════════════════════
//               المنتجات
// ══════════════════════════════════════════

function getImgSrc(p) {
    // ✅ التصحيح: p.image_url وليس p.image
    if (p.image_url && p.image_url.trim() !== '') return p.image_url.trim();
    const emoji = encodeURIComponent(p.emoji || '📦');
    return `data:image/svg+xml;charset=utf-8,<svg xmlns='http://www.w3.org/2000/svg' width='200' height='200'><rect fill='%23f0f0f0' width='200' height='200'/><text x='100' y='120' font-size='80' text-anchor='middle'>${emoji}</text></svg>`;
}

function buildProductCard(p) {
    const outOfStock = p.stock === 0;
    const imgSrc     = getImgSrc(p);
    const card       = document.createElement('div');
    card.className   = `product-card${outOfStock ? ' out-of-stock' : ''}`;
    card.onclick     = () => openDetail(p.id);

    let badgeHTML = '';
    if (outOfStock)         badgeHTML = '<div class="stock-badge out">نفد المخزون</div>';
    else if (p.stock <= 10) badgeHTML = `<div class="stock-badge low">متبقي ${p.stock} فقط!</div>`;

    card.innerHTML = `
        ${badgeHTML}
        <div class="product-details">
            <div class="product-category-tag">${p.category || ''}</div>
            <div class="product-name">${p.emoji || ''} ${p.name}</div>
            <div class="product-price">${p.price} ليرة تركي</div>
            <div class="product-hint">${outOfStock ? '❌ غير متوفر' : '👆 اضغط للتفاصيل'}</div>
        </div>
    `;

    const img     = document.createElement('img');
    img.src       = imgSrc;
    img.alt       = p.name;
    img.className = 'product-img';
    img.loading   = 'lazy';
    img.onerror   = function() { this.style.display = 'none'; };
    card.insertBefore(img, card.firstChild);

    return card;
}

function renderProducts() {
    const grid = document.getElementById('productsGrid');
    grid.innerHTML = '';

    if (productsData.length === 0) {
        grid.innerHTML = '<div class="empty-products">لا توجد منتجات في هذا التصنيف</div>';
        return;
    }

    productsData.forEach(p => grid.appendChild(buildProductCard(p)));
}

function openDetail(id) {
    const p = productsData.find(x => x.id === id);
    if (!p) return;
    const outOfStock = p.stock === 0;

    const container  = document.getElementById('detailContent');
    container.innerHTML = '';

    const img     = document.createElement('img');
    img.src       = getImgSrc(p);
    img.alt       = p.name;
    img.className = 'detail-img';
    img.loading   = 'lazy';
    img.onerror   = function() { this.style.display = 'none'; };
    container.appendChild(img);

    const stockClass = outOfStock ? 'out' : p.stock <= 10 ? 'low' : 'ok';
    const stockText  = outOfStock
        ? '❌ نفد المخزون'
        : p.stock <= 10
            ? `⚠️ متبقي ${p.stock} فقط`
            : '✅ متوفر في المخزون';

    container.insertAdjacentHTML('beforeend', `
        <div class="detail-name">${p.emoji || ''} ${p.name}</div>
        <div class="detail-price">💰 ${p.price} ليرة تركي</div>
        <div class="detail-stock ${stockClass}">${stockText}</div>
        <div class="detail-desc">📝 ${p.description || 'لا يوجد وصف'}</div>
    `);

    const addBtn      = document.createElement('button');
    addBtn.className  = outOfStock ? 'add-btn disabled' : 'add-btn';
    addBtn.disabled   = outOfStock;
    addBtn.textContent = outOfStock ? '❌ غير متوفر' : '🛒 أضف إلى السلة';
    if (!outOfStock) addBtn.onclick = () => addFromDetail(p.id);
    container.appendChild(addBtn);

    document.getElementById('detailModal').classList.add('active');
}

function closeDetail() {
    document.getElementById('detailModal').classList.remove('active');
}

function addFromDetail(id) {
    addToCart(id);
    closeDetail();
}

// ══════════════════════════════════════════
//               السلة
// ══════════════════════════════════════════

function addToCart(id) {
    const p = productsData.find(x => x.id === id);
    if (!p || p.stock === 0) return;

    const existing = cart.find(x => x.id === id);
    if (existing) {
        if (existing.qty >= p.stock) {
            showToast(`⚠️ لا يمكن إضافة أكثر من ${p.stock}`);
            return;
        }
        existing.qty++;
    } else {
        cart.push({ id, name: p.name, price: p.price, qty: 1 });
    }

    saveCartToStorage();
    updateCartUI();
    showToast(`✅ تمت إضافة "${p.name}"`);
    playAddSound();
}

function removeFromCart(id) {
    cart = cart.filter(x => x.id !== id);
    saveCartToStorage();
    updateCartUI();
}

function changeQty(id, delta) {
    const item    = cart.find(x => x.id === id);
    const product = productsData.find(x => x.id === id);
    if (!item) return;

    item.qty += delta;
    if (item.qty <= 0) {
        removeFromCart(id);
        return;
    } else if (product && item.qty > product.stock) {
        item.qty = product.stock;
        showToast(`⚠️ الحد الأقصى ${product.stock}`);
    }

    saveCartToStorage();
    updateCartUI();
    playQtySound();
}

// ✅ حفظ السلة في localStorage
function saveCartToStorage() {
    try {
        localStorage.setItem('dokan_cart', JSON.stringify(cart));
    } catch (e) {}
}

function loadCartFromStorage() {
    try {
        const saved = localStorage.getItem('dokan_cart');
        if (saved) cart = JSON.parse(saved);
    } catch (e) {
        cart = [];
    }
}

function updateCartUI() {
    const totalItems = cart.reduce((s, x) => s + x.qty, 0);
    const badge      = document.getElementById('cartBadge');
    badge.textContent = totalItems;

    if (totalItems > 0) {
        badge.style.transform = 'scale(1.4)';
        setTimeout(() => badge.style.transform = 'scale(1)', 200);
    }

    const itemsDiv = document.getElementById('cartItems');
    const totalDiv = document.getElementById('cartTotal');
    const sendBtn  = document.getElementById('sendOrderBtn');

    if (cart.length === 0) {
        itemsDiv.innerHTML     = '<div class="empty-msg">🛒 السلة فارغة</div>';
        totalDiv.style.display = 'none';
        sendBtn.style.display  = 'none';
    } else {
        itemsDiv.innerHTML = cart.map(x => `
            <div class="cart-item-row">
                <span><strong>${x.name}</strong> - ${x.price} ليرة</span>
                <div class="qty-controls">
                    <button class="qty-btn" onclick="changeQty(${x.id}, -1)">➖</button>
                    <span class="qty-num">${x.qty}</span>
                    <button class="qty-btn" onclick="changeQty(${x.id}, 1)">➕</button>
                </div>
            </div>
        `).join('');

        const total            = cart.reduce((s, x) => s + (x.price * x.qty), 0);
        totalDiv.textContent   = `💰 المجموع الكلي: ${total} ليرة تركي`;
        totalDiv.style.display = 'block';
        sendBtn.style.display  = 'block';
    }
}

function openCart() {
    document.getElementById('cartModal').classList.add('active');
    updateCartUI();
}

function closeCart() {
    document.getElementById('cartModal').classList.remove('active');
}

// ══════════════════════════════════════════
//          إرسال الطلب (واتساب + DB)
// ══════════════════════════════════════════

function openOrderForm() {
    closeCart();
    document.getElementById('orderFormModal').classList.add('active');
}

function closeOrderForm() {
    document.getElementById('orderFormModal').classList.remove('active');
}

async function confirmOrder() {
    // ✅ حماية من النقر المزدوج
    if (isSendingOrder) return;

    const customerName = document.getElementById('customerName').value.trim();
    const phone        = document.getElementById('customerPhone').value.trim();

    if (!customerName) { showToast('⚠️ أدخل اسمك'); return; }
    if (!phone)        { showToast('⚠️ أدخل رقم هاتفك'); return; }
    if (!/^\d{7,15}$/.test(phone)) { showToast('⚠️ رقم الهاتف غير صحيح'); return; }

    // تعطيل الزر أثناء الإرسال
    isSendingOrder = true;
    const btn      = document.getElementById('confirmOrderBtn');
    if (btn) { btn.disabled = true; btn.textContent = '⏳ جاري الإرسال...'; }

    try {
        const result = await saveOrder(customerName, phone);

        if (!result.success) {
            showToast(`❌ ${result.message}`);
            return;
        }

        const total = cart.reduce((s, x) => s + (x.price * x.qty), 0);
        const deliveryDate = new Date(Date.now() + 24 * 60 * 60 * 1000).toLocaleString('ar-SY');
        
        let msg  = `📋 *طلب جديد من دكان الأخوة* 📋\n`;
            msg += `👤 *الاسم:* ${customerName}\n`;
            msg += `📞 *الهاتف:* ${phone}\n`;
            msg += `🔖 *رقم الطلب:* #${result.order_id}\n`;
            msg += `🚚 *موعد التسليم المتوقع:* ${deliveryDate}\n\n`;
            msg += `🛒 *تفاصيل الطلب:*\n\n`;
        cart.forEach((x, i) => {
            msg += `${i + 1}. ${x.name} × ${x.qty} = ${x.price * x.qty} ليرة\n`;
        });
        msg += `\n━━━━━━━━━━━━━━━━\n`;
        msg += `💰 *المجموع: ${total} ليرة تركي*\n`;
        msg += `━━━━━━━━━━━━━━━━\n🙏 *شكراً لثقتكم!*`;

        window.open(`https://wa.me/${WHATSAPP_NUM}?text=${encodeURIComponent(msg)}`, '_blank');

        playSendSound();
        showToast('✅ تم إرسال الطلب بنجاح!');

        cart = [];
        saveCartToStorage();
        updateCartUI();
        closeOrderForm();
        fetchProducts();

    } catch (err) {
        showToast('❌ حدث خطأ، حاول مجدداً');
        console.error(err);
    } finally {
        // إعادة تفعيل الزر دائماً
        isSendingOrder = false;
        if (btn) { btn.disabled = false; btn.textContent = '✅ تأكيد وإرسال عبر واتساب'; }
    }
}

// ══════════════════════════════════════════
//               البحث
// ══════════════════════════════════════════

function handleSearch() {
    const q   = document.getElementById('searchInput').value.trim();
    const sug = document.getElementById('suggestions');
    if (!q) { sug.classList.remove('active'); return; }

    // ✅ بحث غير حساس للأحرف الكبيرة والصغيرة
    const qLower   = q.toLowerCase();
    const filtered = productsData.filter(p =>
        p.name.toLowerCase().includes(qLower) ||
        (p.category && p.category.toLowerCase().includes(qLower))
    );

    sug.innerHTML = filtered.length > 0
        ? filtered.map(p => `
            <div class="suggestion-row" onclick="openDetail(${p.id})">
                <span class="suggestion-name">${p.emoji} ${p.name}</span>
                <span class="suggestion-price">${p.price} ليرة</span>
            </div>
          `).join('')
        : '<div class="suggestion-row"><span>لا توجد نتائج</span></div>';
    sug.classList.add('active');
}

// ══════════════════════════════════════════
//               الصوت والمظهر
// ══════════════════════════════════════════

function toggleTheme() {
    isDark = !isDark;
    document.body.classList.toggle('light-mode', !isDark);
    localStorage.setItem('dokan_theme', isDark ? 'dark' : 'light');
    showToast(isDark ? '🌙 الوضع الليلي' : '☀️ الوضع النهاري');
}

function toggleSound() {
    soundOn = !soundOn;
    document.getElementById('soundBtn').textContent = soundOn ? '🔊' : '🔇';
    localStorage.setItem('dokan_sound', soundOn ? 'on' : 'off');
    showToast(soundOn ? '🔊 الصوت مفعل' : '🔇 الصوت مكتوم');
}

function playAddSound() {
    if (!soundOn) return;
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const now = ctx.currentTime;
        const osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(600, now);
        osc.frequency.setValueAtTime(900, now + 0.1);
        gain.gain.setValueAtTime(0.2, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.2);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(now); osc.stop(now + 0.2);
    } catch (e) {}
}

function playQtySound() {
    if (!soundOn) return;
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const now = ctx.currentTime;
        const osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(440, now);
        gain.gain.setValueAtTime(0.15, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.1);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(now); osc.stop(now + 0.1);
    } catch (e) {}
}

function playSendSound() {
    if (!soundOn) return;
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const now = ctx.currentTime;
        [523, 659, 784, 1047].forEach((freq, i) => {
            const osc = ctx.createOscillator(), gain = ctx.createGain();
            osc.type = 'square';
            osc.frequency.setValueAtTime(freq, now + i * 0.15);
            gain.gain.setValueAtTime(0.1, now + i * 0.15);
            gain.gain.exponentialRampToValueAtTime(0.01, now + i * 0.15 + 0.2);
            osc.connect(gain); gain.connect(ctx.destination);
            osc.start(now + i * 0.15); osc.stop(now + i * 0.15 + 0.2);
        });
    } catch (e) {}
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}

// ══════════════════════════════════════════
//               Event Listeners
// ══════════════════════════════════════════

document.addEventListener('click', function(e) {
    const inp = document.getElementById('searchInput');
    const sug = document.getElementById('suggestions');
    if (e.target !== inp && !sug.contains(e.target)) sug.classList.remove('active');
});

document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) closeDetail();
});

document.getElementById('cartModal').addEventListener('click', function(e) {
    if (e.target === this) closeCart();
});

document.getElementById('orderFormModal').addEventListener('click', function(e) {
    if (e.target === this) closeOrderForm();
});

// ══════════════════════════════════════════
//               تشغيل التطبيق
// ══════════════════════════════════════════

(function init() {
    const savedTheme = localStorage.getItem('dokan_theme');
    const savedSound = localStorage.getItem('dokan_sound');

    if (savedTheme === 'light') {
        isDark = false;
        document.body.classList.add('light-mode');
    }

    if (savedSound === 'off') {
        soundOn = false;
        document.getElementById('soundBtn').textContent = '🔇';
    }

    loadCartFromStorage();
    updateCartUI();
    fetchProducts();
})();

// ══════════════════════════════════════════
//          التنقل بين الصفحات
// ══════════════════════════════════════════

function goToAuth() {
    // لأننا مسجلي دخول بالفعل، اذهب إلى صفحة الحساب
    window.location.href = 'my-account.php';
}