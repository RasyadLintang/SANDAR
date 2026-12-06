@verbatim
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1e3a8a">
<title>SANDAR — Pre-Order Kantin Untidar</title>
<style>
:root {
    --primary: #1e3a8a;
    --primary-dark: #172554;
    --accent: #facc15;
    --bg: #f3f5fa;
    --text: #111827;
}
* { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
body { background: #dfe4ef; color: var(--text); font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
button, input, select { font: inherit; }
#app { max-width: 520px; margin: 0 auto; min-height: 100vh; background: var(--bg); position: relative; padding-bottom: 150px; }

.hero { background: linear-gradient(160deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; padding: 20px 18px 56px; border-radius: 0 0 28px 28px; }
.brand { display: flex; align-items: center; gap: 10px; }
.logo { width: 38px; height: 38px; border-radius: 12px; background: var(--accent); color: var(--primary-dark); font-weight: 900; display: grid; place-items: center; font-size: 20px; }
.brand b { font-size: 20px; letter-spacing: .04em; }
.brand small { display: block; font-size: 12px; opacity: .8; margin-top: 1px; }
.greet { margin-top: 18px; font-size: 22px; font-weight: 800; line-height: 1.25; }
.greet span { color: var(--accent); }
.search { margin: -26px 18px 0; position: relative; }
.search input { width: 100%; border: 0; border-radius: 14px; padding: 15px 16px 15px 44px; background: #fff; box-shadow: 0 6px 18px rgba(23,37,84,.15); outline: none; font-size: 15px; }
.search i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-style: normal; }

.pill-row { display: flex; gap: 8px; padding: 16px 18px 0; overflow-x: auto; }
.info-pill { background: #fff; border-radius: 12px; padding: 10px 14px; font-size: 13px; white-space: nowrap; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
.info-pill b { color: var(--primary); }

h2.sec { font-size: 17px; font-weight: 800; padding: 22px 18px 10px; }

.list { padding: 0 18px; display: flex; flex-direction: column; gap: 12px; }
.item { background: #fff; border-radius: 18px; padding: 12px; display: flex; gap: 14px; align-items: center; box-shadow: 0 1px 4px rgba(0,0,0,.06); cursor: pointer; }
.item:active { transform: scale(.99); }
.thumb { width: 84px; height: 84px; border-radius: 14px; background: linear-gradient(135deg, #dbe4ff, #fef3c7); display: grid; place-items: center; font-size: 40px; flex-shrink: 0; overflow: hidden; }
.thumb img { width: 100%; height: 100%; object-fit: cover; }
.item .info { flex: 1; min-width: 0; }
.nm { font-weight: 700; font-size: 15px; line-height: 1.3; }
.sl { font-size: 12px; color: #6b7280; margin-top: 3px; }
.pr { font-weight: 800; color: var(--primary); margin-top: 8px; }
.stk { font-size: 11px; color: #b45309; margin-top: 2px; }
.plus { width: 38px; height: 38px; border-radius: 50%; border: 0; background: var(--primary); color: #fff; font-size: 24px; line-height: 1; cursor: pointer; flex-shrink: 0; }
.empty { text-align: center; color: #6b7280; padding: 40px 18px; font-size: 14px; }

#cartbar { position: fixed; left: 0; right: 0; bottom: calc(70px + env(safe-area-inset-bottom, 0px)); max-width: 520px; margin: 0 auto; padding: 0 14px; z-index: 20; display: none; }
#cartbar button { width: 100%; border: 0; background: var(--primary); color: #fff; border-radius: 16px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; font-weight: 700; box-shadow: 0 8px 24px rgba(23,37,84,.35); cursor: pointer; }
#cartbar .cnt { background: var(--accent); color: var(--primary-dark); border-radius: 8px; padding: 2px 9px; margin-right: 10px; font-weight: 800; }

.tabbar { position: fixed; left: 0; right: 0; bottom: 0; max-width: 520px; margin: 0 auto; background: #fff; display: flex; border-top: 1px solid #e5e7eb; padding-bottom: env(safe-area-inset-bottom, 0px); z-index: 25; }
.tabbar button { flex: 1; border: 0; background: none; padding: 10px 0 9px; font-size: 11px; color: #6b7280; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 2px; }
.tabbar button span { font-size: 22px; }
.tabbar button.on { color: var(--primary); font-weight: 700; }

#backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.5); display: none; z-index: 40; }
#sheet { position: fixed; left: 0; right: 0; bottom: 0; max-width: 520px; margin: 0 auto; background: #fff; border-radius: 24px 24px 0 0; max-height: 90vh; overflow-y: auto; z-index: 50; display: none; padding: 8px 18px calc(20px + env(safe-area-inset-bottom, 0px)); }
.grab { width: 40px; height: 4px; border-radius: 4px; background: #d1d5db; margin: 6px auto 14px; }
.sheet-title { font-size: 19px; font-weight: 800; margin-bottom: 4px; }
.sheet-sub { color: #6b7280; font-size: 13px; margin-bottom: 14px; }
.big-emoji { height: 130px; border-radius: 18px; background: linear-gradient(135deg, #dbe4ff, #fef3c7); display: grid; place-items: center; font-size: 64px; margin-bottom: 14px; overflow: hidden; }
.big-emoji img { width: 100%; height: 100%; object-fit: cover; }
.label { font-weight: 700; font-size: 14px; margin: 16px 0 8px; }
.opt { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f1f4; cursor: pointer; font-size: 14px; }
.opt input { width: 20px; height: 20px; accent-color: var(--primary); margin-right: 12px; }
.opt .l { display: flex; align-items: center; }
.opt .p { color: #6b7280; }
.stepper { display: flex; align-items: center; gap: 14px; }
.stepper button { width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid var(--primary); background: #fff; color: var(--primary); font-size: 20px; cursor: pointer; line-height: 1; }
.stepper b { min-width: 20px; text-align: center; }
.qty-row { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; }
.btn { width: 100%; border: 0; border-radius: 14px; padding: 15px; background: var(--primary); color: #fff; font-weight: 800; font-size: 15px; cursor: pointer; margin-top: 18px; }
.btn.alt { background: var(--accent); color: var(--primary-dark); }
.btn.ghost { background: #eef1f8; color: var(--primary); }
.btn.danger { background: #fee2e2; color: #b91c1c; }
.btn:disabled { opacity: .6; }
.btnrow { display: flex; gap: 8px; }
.btnrow .btn { margin-top: 12px; padding: 12px; font-size: 14px; }
.cart-line { display: flex; justify-content: space-between; gap: 10px; padding: 12px 0; border-bottom: 1px solid #f1f1f4; }
.cart-line .t { font-weight: 700; font-size: 14px; }
.cart-line .a { font-size: 12px; color: #6b7280; margin-top: 2px; }
.cart-line .r { text-align: right; }
.cart-line .r .stepper { margin-top: 6px; justify-content: flex-end; }
.cart-line .r .stepper button { width: 28px; height: 28px; font-size: 17px; }
select, .field { width: 100%; padding: 13px 14px; border: 1.5px solid #e5e7eb; border-radius: 12px; background: #fff; outline: none; font-size: 15px; }
.field:focus, select:focus { border-color: var(--primary); }
.total-row { display: flex; justify-content: space-between; font-weight: 800; font-size: 17px; margin-top: 18px; }
.err { background: #fef2f2; color: #b91c1c; border-radius: 10px; padding: 10px 12px; font-size: 13px; margin-top: 12px; }
.form-row { margin-top: 12px; }
.link { background: none; border: 0; color: var(--primary); font-weight: 700; cursor: pointer; margin-top: 14px; width: 100%; font-size: 14px; }
.note { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 12px; padding: 12px 14px; font-size: 13px; margin-top: 16px; line-height: 1.45; }
.note.ok { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }

.order { background: #fff; border-radius: 18px; padding: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
.order .top { display: flex; justify-content: space-between; align-items: center; }
.order .q { font-weight: 800; font-size: 18px; color: var(--primary); }
.status { font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: #fef3c7; color: #92400e; }
.status.proses { background: #dbeafe; color: #1e40af; }
.status.siap { background: #dcfce7; color: #166534; }
.status.selesai { background: #e5e7eb; color: #374151; }
.status.batal { background: #fee2e2; color: #991b1b; }
.order .meta { font-size: 12px; color: #6b7280; margin: 4px 0 10px; }
.order .ln { font-size: 14px; padding: 3px 0; }
.order .ln small { color: #6b7280; display: block; }
.order .tot { display: flex; justify-content: space-between; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e5e7eb; font-weight: 800; }
.order .note { margin-top: 12px; }

.success { text-align: center; padding: 10px 0; }
.success .ok { width: 76px; height: 76px; border-radius: 50%; background: #dcfce7; color: #16a34a; font-size: 42px; display: grid; place-items: center; margin: 4px auto 12px; }
.success .qn { font-size: 40px; font-weight: 900; color: var(--primary); margin: 6px 0; }
.success .note { text-align: left; }

.acc { background: #fff; border-radius: 18px; padding: 20px; margin: 0 18px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
.avatar { width: 64px; height: 64px; border-radius: 50%; background: var(--primary); color: var(--accent); display: grid; place-items: center; font-size: 28px; font-weight: 800; margin-bottom: 12px; }
.role { display: inline-block; font-size: 12px; background: #dbeafe; color: #1e40af; border-radius: 999px; padding: 3px 10px; margin-top: 6px; font-weight: 700; }

#toast { position: fixed; top: 16px; left: 50%; transform: translateX(-50%); background: #111827; color: #fff; padding: 11px 18px; border-radius: 12px; font-size: 14px; z-index: 100; display: none; max-width: 90%; text-align: center; }
</style>
</head>
<body>
<div id="app">
    <div id="view"></div>
</div>

<div id="cartbar"></div>

<nav class="tabbar">
    <button id="tab-home" onclick="goTab('home')"><span>🏠</span>Beranda</button>
    <button id="tab-orders" onclick="goTab('orders')"><span>🧾</span>Pesanan</button>
    <button id="tab-account" onclick="goTab('account')"><span>👤</span>Akun</button>
</nav>

<div id="backdrop" onclick="closeSheet()"></div>
<div id="sheet"></div>
<div id="toast"></div>

<script>
const API = '/api/v1';
const PAY_METHODS = ['Tunai', 'QRIS', 'GoPay', 'OVO', 'ShopeePay', 'Transfer Bank'];
const LABEL = {
    'Menunggu Pembayaran': 'Belum Dibayar',
    'Diproses': 'Sedang Disiapkan',
    'Siap Diambil': 'Siap Diambil',
    'Selesai': 'Selesai',
    'Dibatalkan': 'Dibatalkan'
};

const S = {
    menus: [], addons: [], cart: [], q: '', tab: 'home',
    token: null, user: null, orders: [],
    sel: null, authMode: 'login', afterLogin: null,
    pickup: '', payPick: 'Tunai'
};

try {
    S.token = localStorage.getItem('sandar_token');
    S.user = JSON.parse(localStorage.getItem('sandar_user') || 'null');
    S.cart = JSON.parse(localStorage.getItem('sandar_cart') || '[]');
} catch (e) {}

const $ = (id) => document.getElementById(id);
const rp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const isStaff = () => !!(S.user && ['seller', 'admin'].includes(S.user.role));

function save() {
    try {
        S.token ? localStorage.setItem('sandar_token', S.token) : localStorage.removeItem('sandar_token');
        S.user ? localStorage.setItem('sandar_user', JSON.stringify(S.user)) : localStorage.removeItem('sandar_user');
        localStorage.setItem('sandar_cart', JSON.stringify(S.cart));
    } catch (e) {}
}

function toast(msg) {
    const t = $('toast');
    t.textContent = msg; t.style.display = 'block';
    clearTimeout(toast.t);
    toast.t = setTimeout(() => t.style.display = 'none', 2600);
}

async function api(path, opts = {}) {
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
    if (S.token) headers['Authorization'] = 'Bearer ' + S.token;
    const res = await fetch(API + path, {
        method: opts.method || 'GET',
        headers,
        body: opts.body ? JSON.stringify(opts.body) : undefined
    });
    let data = {};
    try { data = await res.json(); } catch (e) {}
    if (!res.ok) {
        if (res.status === 401 && S.token) { S.token = null; S.user = null; save(); }
        let msg = data.message || 'Terjadi kesalahan (' + res.status + ')';
        if (data.errors) msg = Object.values(data.errors)[0][0];
        throw new Error(msg);
    }
    return data;
}

function emoji(name) {
    const n = (name || '').toLowerCase();
    if (/(es |teh|kopi|jus|susu|minum|cokelat|coklat)/.test(n + ' ')) return '🥤';
    if (/(ayam|geprek|bebek)/.test(n)) return '🍗';
    if (/(mie|mi |bakso|soto)/.test(n + ' ')) return '🍜';
    if (/(nasi|goreng)/.test(n)) return '🍛';
    if (/(roti|burger)/.test(n)) return '🍔';
    if (/(gorengan|tahu|tempe|pisang)/.test(n)) return '🍤';
    return '🍽️';
}

/* ---------- Cart helpers ---------- */
const unit = (c) => c.price + c.addons.reduce((a, x) => a + x.price, 0);
const cartCount = () => S.cart.reduce((a, c) => a + c.qty, 0);
const cartTotal = () => S.cart.reduce((a, c) => a + unit(c) * c.qty, 0);
const cartKey = (c) => c.menu_id + ':' + c.addons.map(a => a.id).sort().join(',');

function renderCartBar() {
    const bar = $('cartbar');
    if (!S.cart.length) { bar.style.display = 'none'; return; }
    bar.style.display = 'block';
    bar.innerHTML = `<button onclick="openCart()">
        <span><span class="cnt">${cartCount()}</span>Lihat Keranjang</span>
        <span>${rp(cartTotal())}</span></button>`;
}

/* ---------- Tabs ---------- */
function goTab(t) {
    S.tab = t;
    window.scrollTo(0, 0);
    render();
    if (t === 'orders') loadOrders();
}

function render() {
    $('tab-orders').innerHTML = isStaff() ? '<span>📋</span>Kelola' : '<span>🧾</span>Pesanan';
    ['home', 'orders', 'account'].forEach(t => $('tab-' + t).classList.toggle('on', S.tab === t));
    if (S.tab === 'home') renderHome();
    else if (S.tab === 'orders') renderOrders();
    else renderAccount();
    renderCartBar();
}

/* ---------- Home ---------- */
function renderHome() {
    const first = S.user ? esc(S.user.name.split(' ')[0]) : 'Sobat';
    const q = S.q.trim().toLowerCase();
    const menus = S.menus.filter(m => m.name.toLowerCase().includes(q));

    let list;
    if (S.loading) list = '<div class="empty">Memuat menu...</div>';
    else if (S.loadError) list = `<div class="empty">${esc(S.loadError)}<br><br><button class="btn ghost" onclick="loadMenus()">Coba lagi</button></div>`;
    else if (!menus.length) list = '<div class="empty">Menu tidak ditemukan 🍽️</div>';
    else list = '<div class="list">' + menus.map(m => `
        <div class="item" onclick="openMenu(${m.id})">
            <div class="thumb">${m.image_url ? `<img src="${esc(m.image_url)}" alt="">` : emoji(m.name)}</div>
            <div class="info">
                <div class="nm">${esc(m.name)}</div>
                <div class="sl">🏪 ${esc(m.seller?.name ?? 'Kantin')}</div>
                <div class="pr">${rp(m.price)}</div>
                ${m.stock <= 5 ? `<div class="stk">Sisa ${m.stock} porsi</div>` : ''}
            </div>
            <button class="plus" aria-label="Tambah">+</button>
        </div>`).join('') + '</div>';

    $('view').innerHTML = `
        <div class="hero">
            <div class="brand"><div class="logo">S</div><div><b>SANDAR</b><small>Pre-order kantin Universitas Tidar</small></div></div>
            <div class="greet">Hai, ${first}!<br>Mau makan apa <span>hari ini?</span></div>
        </div>
        <div class="search"><i>🔍</i><input id="q" type="search" placeholder="Cari menu favoritmu" value="${esc(S.q)}" oninput="onSearch(this.value)"></div>
        <div class="pill-row">
            <div class="info-pill">📍 Ambil di <b>Kantin Untidar</b></div>
            <div class="info-pill">💵 Bayar <b>di kantin</b> saat ambil</div>
        </div>
        <h2 class="sec">Menu Tersedia</h2>
        ${list}`;
}

function onSearch(v) {
    S.q = v;
    renderHome();
    const el = $('q'); el.focus(); el.setSelectionRange(v.length, v.length);
}

async function loadMenus() {
    S.loading = true; S.loadError = null; if (S.tab === 'home') renderHome();
    try {
        const d = await api('/menus');
        S.menus = d.menus || []; S.addons = d.addons || [];
    } catch (e) { S.loadError = 'Gagal memuat menu: ' + e.message; }
    S.loading = false;
    if (S.tab === 'home') renderHome();
}

/* ---------- Sheet ---------- */
function openSheet(html) {
    $('sheet').innerHTML = '<div class="grab"></div>' + html;
    $('sheet').style.display = 'block';
    $('backdrop').style.display = 'block';
    document.body.style.overflow = 'hidden';
}
function closeSheet() {
    $('sheet').style.display = 'none';
    $('backdrop').style.display = 'none';
    document.body.style.overflow = '';
}

/* ---------- Menu detail ---------- */
function openMenu(id) {
    const m = S.menus.find(x => x.id === id);
    if (!m) return;
    S.sel = { menu: m, qty: 1, addons: [] };
    renderMenuSheet();
}

function renderMenuSheet() {
    const { menu: m, qty, addons } = S.sel;
    const addonTotal = S.addons.filter(a => addons.includes(a.id)).reduce((s, a) => s + a.price, 0);
    const total = (m.price + addonTotal) * qty;
    openSheet(`
        <div class="big-emoji">${m.image_url ? `<img src="${esc(m.image_url)}" alt="">` : emoji(m.name)}</div>
        <div class="sheet-title">${esc(m.name)}</div>
        <div class="sheet-sub">🏪 ${esc(m.seller?.name ?? 'Kantin')} · ${rp(m.price)} · Stok ${m.stock}</div>
        ${S.addons.length ? `<div class="label">Tambahan (opsional)</div>` + S.addons.map(a => `
            <label class="opt">
                <span class="l"><input type="checkbox" ${addons.includes(a.id) ? 'checked' : ''} onchange="toggleAddon(${a.id})">${esc(a.name)}</span>
                <span class="p">+ ${rp(a.price)}</span>
            </label>`).join('') : ''}
        <div class="qty-row">
            <b>Jumlah</b>
            <div class="stepper"><button onclick="selQty(-1)">−</button><b>${qty}</b><button onclick="selQty(1)">+</button></div>
        </div>
        <button class="btn" onclick="addToCart()">Tambah ke Keranjang · ${rp(total)}</button>`);
}

function toggleAddon(id) {
    const a = S.sel.addons, i = a.indexOf(id);
    i >= 0 ? a.splice(i, 1) : a.push(id);
    renderMenuSheet();
}
function selQty(d) {
    const n = S.sel.qty + d;
    if (n < 1) return;
    if (n > S.sel.menu.stock) { toast('Stok hanya ' + S.sel.menu.stock); return; }
    S.sel.qty = n; renderMenuSheet();
}
function addToCart() {
    const { menu: m, qty, addons } = S.sel;
    const line = {
        menu_id: m.id, name: m.name, price: m.price, qty,
        addons: S.addons.filter(a => addons.includes(a.id)).map(a => ({ id: a.id, name: a.name, price: a.price }))
    };
    const ex = S.cart.find(c => cartKey(c) === cartKey(line));
    if (ex) ex.qty = Math.min(ex.qty + qty, m.stock); else S.cart.push(line);
    save(); closeSheet(); renderCartBar(); toast('Masuk keranjang ✓');
}

/* ---------- Cart sheet ---------- */
function slots() {
    const out = [], d = new Date();
    d.setMinutes(Math.ceil((d.getMinutes() + 10) / 15) * 15, 0, 0);
    for (let i = 0; i < 10; i++) { out.push(d.toTimeString().slice(0, 5)); d.setMinutes(d.getMinutes() + 15); }
    return out;
}

function openCart(err) {
    if (!S.cart.length) { closeSheet(); return; }
    const sl = slots();
    if (!sl.includes(S.pickup)) S.pickup = sl[0];
    openSheet(`
        <div class="sheet-title">Keranjang</div>
        <div class="sheet-sub">Pesanan diambil di Kantin Untidar</div>
        ${S.cart.map((c, i) => `
            <div class="cart-line">
                <div>
                    <div class="t">${esc(c.name)}</div>
                    ${c.addons.length ? `<div class="a">+ ${c.addons.map(a => esc(a.name)).join(', ')}</div>` : ''}
                    <div class="a">${rp(unit(c))}</div>
                </div>
                <div class="r"><b>${rp(unit(c) * c.qty)}</b>
                    <div class="stepper"><button onclick="cartQty(${i},-1)">−</button><b>${c.qty}</b><button onclick="cartQty(${i},1)">+</button></div>
                </div>
            </div>`).join('')}
        <div class="label">Jam ambil</div>
        <select onchange="S.pickup=this.value">${sl.map(t => `<option ${t === S.pickup ? 'selected' : ''}>${t}</option>`).join('')}</select>
        <div class="note">💵 <b>Bayar langsung di kantin</b> saat mengambil pesanan. Penjual yang mencatat pembayarannya, jadi tidak perlu bayar lewat web.</div>
        <div class="total-row"><span>Total</span><span>${rp(cartTotal())}</span></div>
        ${err ? `<div class="err">${esc(err)}</div>` : ''}
        <button class="btn alt" id="pay-btn" onclick="checkout()">Pesan Sekarang</button>`);
}

function cartQty(i, d) {
    const c = S.cart[i];
    c.qty += d;
    if (c.qty <= 0) S.cart.splice(i, 1);
    save(); renderCartBar();
    S.cart.length ? openCart() : closeSheet();
}

async function checkout() {
    if (!S.token) { S.afterLogin = openCart; openAuth('login'); return; }
    const btn = $('pay-btn'); btn.disabled = true; btn.textContent = 'Memproses...';
    try {
        const created = await api('/orders', { method: 'POST', body: {
            pickup_time: S.pickup,
            payment_method: 'Bayar di kantin',
            items: S.cart.map(c => ({ menu_id: c.menu_id, quantity: c.qty, addon_ids: c.addons.map(a => a.id) }))
        }});
        S.cart = []; save(); renderCartBar();
        showSuccess(created.order);
        loadMenus();
    } catch (e) {
        openCart(e.message);
    }
}

function showSuccess(o) {
    openSheet(`<div class="success">
        <div class="ok">✓</div>
        <div class="sheet-title">Pesanan terkirim!</div>
        <div class="sheet-sub">Nomor antrean kamu</div>
        <div class="qn">${esc(o.queue_number)}</div>
        <div class="sheet-sub">Ambil jam <b>${esc(o.pickup_time)}</b> · Total ${rp(o.total_price)}</div>
        <div class="note">💵 Datang ke kantin sesuai jam ambil, sebutkan nomor antrean, lalu <b>bayar langsung ke penjual</b>.</div>
        <button class="btn" onclick="closeSheet();goTab('orders')">Lihat Pesanan Saya</button>
    </div>`);
}

/* ---------- Auth ---------- */
function openAuth(mode, err) {
    S.authMode = mode || 'login';
    const reg = S.authMode === 'register';
    openSheet(`
        <div class="sheet-title">${reg ? 'Daftar Akun' : 'Masuk ke SANDAR'}</div>
        <div class="sheet-sub">${reg ? 'Buat akun pembeli baru' : 'Masuk dulu untuk memesan'}</div>
        ${reg ? `<div class="form-row"><input class="field" id="a-name" placeholder="Nama lengkap"></div>` : ''}
        <div class="form-row"><input class="field" id="a-email" type="email" placeholder="Email"></div>
        <div class="form-row"><input class="field" id="a-pass" type="password" placeholder="Password (min. 6 karakter)"></div>
        ${err ? `<div class="err">${esc(err)}</div>` : ''}
        <button class="btn" id="a-btn" onclick="submitAuth()">${reg ? 'Daftar' : 'Masuk'}</button>
        ${reg ? '' : `<div class="btnrow">
            <button class="btn ghost" onclick="demoFill('buyer')">Demo pembeli</button>
            <button class="btn ghost" onclick="demoFill('seller')">Demo penjual</button>
        </div>`}
        <button class="link" onclick="openAuth('${reg ? 'login' : 'register'}')">${reg ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar'}</button>`);
}

function demoFill(role) {
    $('a-email').value = role + '@sandar.test';
    $('a-pass').value = 'password123';
}

async function submitAuth() {
    const reg = S.authMode === 'register';
    const body = { email: $('a-email').value.trim(), password: $('a-pass').value };
    if (reg) body.name = $('a-name').value.trim();
    const btn = $('a-btn'); btn.disabled = true; btn.textContent = 'Tunggu...';
    try {
        const d = await api(reg ? '/register' : '/login', { method: 'POST', body });
        S.token = d.token; S.user = d.user; save();
        closeSheet(); toast('Halo, ' + d.user.name + '!');
        const cb = S.afterLogin; S.afterLogin = null;
        render();
        if (cb && !isStaff()) cb(); else if (S.tab === 'orders') loadOrders();
    } catch (e) { openAuth(S.authMode, e.message); }
}

function logout() {
    api('/logout', { method: 'POST' }).catch(() => {});
    S.token = null; S.user = null; S.orders = []; save();
    toast('Kamu sudah keluar'); render();
}

/* ---------- Orders (pembeli & penjual) ---------- */
async function loadOrders(silent) {
    if (!S.token) return;
    if (!silent) { S.ordersLoading = true; S.ordersError = null; renderOrders(); }
    try {
        const d = await api(isStaff() ? '/seller/orders' : '/orders/my');
        S.orders = d.orders || [];
        S.ordersError = null;
    } catch (e) { if (!silent) S.ordersError = e.message; }
    S.ordersLoading = false;
    if (S.tab === 'orders' && $('sheet').style.display !== 'block') renderOrders();
}

function statusClass(s) {
    return { 'Diproses': 'proses', 'Siap Diambil': 'siap', 'Selesai': 'selesai', 'Dibatalkan': 'batal' }[s] || '';
}

function addonsOf(it) {
    let a = it.addons;
    if (typeof a === 'string') { try { a = JSON.parse(a); } catch (e) { a = []; } }
    return Array.isArray(a) ? a : [];
}

function orderItems(o) {
    return (o.items || []).map(it => `<div class="ln">${it.quantity}× ${esc(it.menu?.name ?? 'Menu')}
        ${addonsOf(it).length ? `<small>+ ${addonsOf(it).map(a => esc(a.name)).join(', ')}</small>` : ''}</div>`).join('');
}

function staffActions(o) {
    const cancel = `<button class="btn danger" onclick="cancelOrder(${o.id})">Batalkan</button>`;
    if (o.status === 'Menunggu Pembayaran')
        return `<div class="btnrow"><button class="btn" onclick="setStatus(${o.id},'Diproses')">Mulai Proses</button>${cancel}</div>`;
    if (o.status === 'Diproses')
        return `<div class="btnrow"><button class="btn" onclick="setStatus(${o.id},'Siap Diambil')">Siap Diambil</button>${cancel}</div>`;
    if (o.status === 'Siap Diambil')
        return `<div class="btnrow"><button class="btn alt" onclick="openPay(${o.id})">Terima Pembayaran</button>${cancel}</div>`;
    if (o.status === 'Selesai')
        return `<div class="note ok">✓ Dibayar via <b>${esc(o.payment_method || '-')}</b></div>`;
    return '';
}

function renderOrders() {
    const staff = isStaff();
    let body;
    if (!S.token) {
        body = `<div class="empty">Masuk dulu untuk melihat ${staff ? 'pesanan masuk' : 'pesananmu'}.<br><br><button class="btn" onclick="openAuth('login')">Masuk / Daftar</button></div>`;
    } else if (S.ordersLoading) body = '<div class="empty">Memuat pesanan...</div>';
    else if (S.ordersError) body = `<div class="empty">${esc(S.ordersError)}<br><br><button class="btn ghost" onclick="loadOrders()">Coba lagi</button></div>`;
    else if (!S.orders.length) body = staff
        ? '<div class="empty">Belum ada pesanan masuk.</div>'
        : '<div class="empty">Belum ada pesanan.<br>Yuk pesan makanan pertamamu! 🍛</div>';
    else body = '<div class="list">' + S.orders.map(o => `
        <div class="order">
            <div class="top"><span class="q">${esc(o.queue_number || '#' + o.id)}</span><span class="status ${statusClass(o.status)}">${esc(LABEL[o.status] || o.status)}</span></div>
            <div class="meta">${staff ? '👤 ' + esc(o.user?.name ?? '-') + ' · ' : ''}Ambil jam ${esc(o.pickup_time)}</div>
            ${orderItems(o)}
            <div class="tot"><span>Total</span><span>${rp(o.total_price)}</span></div>
            ${staff ? staffActions(o) : (
                o.status === 'Selesai' ? `<div class="note ok">✓ Sudah dibayar via <b>${esc(o.payment_method || '-')}</b></div>`
                : o.status === 'Dibatalkan' ? ''
                : `<div class="note">💵 Bayar langsung di kantin saat mengambil pesanan.</div>`)}
        </div>`).join('') + '</div>';

    $('view').innerHTML = `
        <div class="hero" style="padding-bottom:26px"><div class="greet" style="margin-top:0">${staff ? 'Pesanan Masuk' : 'Pesanan Saya'}</div></div>
        <div style="height:16px"></div>${body}`;
}

async function setStatus(id, status, payment) {
    try {
        const body = { status };
        if (payment) body.payment_method = payment;
        await api('/orders/' + id + '/status', { method: 'PATCH', body });
        closeSheet();
        toast('Status diperbarui ✓');
        loadOrders(true);
        const o = S.orders.find(x => x.id === id);
        if (o) { o.status = status; if (payment) o.payment_method = payment; renderOrders(); }
    } catch (e) { toast(e.message); }
}

function cancelOrder(id) {
    if (!confirm('Batalkan pesanan ini? Stok akan dikembalikan.')) return;
    setStatus(id, 'Dibatalkan');
}

function openPay(id) {
    const o = S.orders.find(x => x.id === id);
    if (!o) return;
    S.payPick = S.payPick || 'Tunai';
    openSheet(`
        <div class="sheet-title">Terima Pembayaran</div>
        <div class="sheet-sub">${esc(o.queue_number)} · ${esc(o.user?.name ?? '-')}</div>
        <div class="total-row" style="margin-top:0"><span>Total tagihan</span><span>${rp(o.total_price)}</span></div>
        <div class="label">Pembeli bayar pakai apa?</div>
        ${PAY_METHODS.map(m => `
            <label class="opt"><span class="l"><input type="radio" name="pm" ${m === S.payPick ? 'checked' : ''} onchange="S.payPick='${m}'">${m}</span></label>`).join('')}
        <button class="btn alt" onclick="setStatus(${o.id},'Selesai',S.payPick)">Pembayaran Diterima & Selesai</button>`);
}

/* ---------- Account ---------- */
function renderAccount() {
    const body = S.user ? `
        <div class="acc">
            <div class="avatar">${esc(S.user.name.charAt(0).toUpperCase())}</div>
            <div class="sheet-title">${esc(S.user.name)}</div>
            <div class="sheet-sub">${esc(S.user.email)}</div>
            <span class="role">${esc(S.user.role)}</span>
            ${S.user.role === 'seller' ? '<div class="sheet-sub" style="margin-top:12px">Akun penjual: buka tab Kelola untuk melihat dan memproses pesanan.</div>' : ''}
            <button class="btn ghost" onclick="logout()">Keluar</button>
        </div>` : `
        <div class="acc">
            <div class="avatar">👤</div>
            <div class="sheet-title">Belum masuk</div>
            <div class="sheet-sub">Masuk atau daftar untuk mulai memesan.</div>
            <button class="btn" onclick="openAuth('login')">Masuk</button>
            <button class="btn ghost" onclick="openAuth('register')">Daftar</button>
        </div>`;
    $('view').innerHTML = `
        <div class="hero" style="padding-bottom:26px"><div class="greet" style="margin-top:0">Akun</div></div>
        <div style="height:16px"></div>${body}`;
}

/* ---------- Start ---------- */
render();
loadMenus();
setInterval(() => {
    if (S.token && S.tab === 'orders' && $('sheet').style.display !== 'block') loadOrders(true);
}, 20000);
</script>
</body>
</html>
@endverbatim