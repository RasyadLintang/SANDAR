<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SANDAR — Katalog & Pre-Order</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #020617;
            color: #f1f5f9;
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .wrap { max-width: 960px; margin: 0 auto; padding: 16px; }
        header {
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 12px; padding-bottom: 24px; border-bottom: 1px solid #1e293b;
            flex-wrap: wrap;
        }
        .eyebrow { color: #f59e0b; font-size: 12px; font-weight: 700; letter-spacing: .12em; }
        h1 { font-size: 32px; margin: 4px 0; }
        .sub { color: #94a3b8; font-size: 14px; }
        .sub code { color: #fbbf24; font-family: ui-monospace, Consolas, monospace; }
        .actions { display: flex; gap: 10px; align-items: center; }
        .badge {
            padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;
            background: #064e3b55; color: #34d399; border: 1px solid #065f46;
        }
        .badge.off { background: #7f1d1d55; color: #f87171; border-color: #991b1b; }
        button {
            background: #f59e0b; color: #1c1917; border: 0; border-radius: 10px;
            padding: 10px 18px; font-weight: 700; cursor: pointer; font-size: 14px;
        }
        button:hover { background: #fbbf24; }
        h2 { font-size: 18px; margin: 32px 0 16px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 16px; }
        .card {
            background: #0f172a; border: 1px solid #1e293b; border-radius: 16px; padding: 20px;
        }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .name { font-size: 17px; font-weight: 700; }
        .seller { color: #94a3b8; font-size: 13px; margin: 6px 0 16px; }
        .tag {
            font-size: 12px; padding: 4px 12px; border-radius: 999px;
            background: #064e3b88; color: #34d399; white-space: nowrap;
        }
        .tag.off { background: #7f1d1d88; color: #f87171; }
        .card hr { border: 0; border-top: 1px solid #1e293b; margin-bottom: 14px; }
        .price { color: #fbbf24; font-weight: 700; font-size: 17px; }
        .stock { color: #94a3b8; font-size: 13px; }
        .addons { display: flex; flex-wrap: wrap; gap: 12px; }
        .addon {
            background: #0f172a; border: 1px solid #1e293b; border-radius: 12px;
            padding: 10px 16px; font-size: 14px; font-weight: 600;
        }
        .addon span { color: #fbbf24; margin-left: 10px; }
        #error-box {
            display: none; margin-top: 20px; padding: 14px; border-radius: 12px;
            background: #7f1d1d55; border: 1px solid #991b1b; color: #fca5a5; font-size: 14px;
        }
        .muted { color: #64748b; font-size: 14px; }
        @media (max-width: 480px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <div>
            <div class="eyebrow">SANDAR WEB INTERFACE</div>
            <h1>Dashboard Menu & Pre-Order</h1>
            <div class="sub">Data langsung dari endpoint <code>/api/v1/menus</code></div>
        </div>
        <div class="actions">
            <span id="status-badge" class="badge">Memuat...</span>
            <button id="refresh-btn" type="button">Refresh</button>
        </div>
    </header>

    <div id="error-box"></div>

    <h2>Daftar Menu</h2>
    <div id="menu-list" class="grid"><p class="muted">Memuat menu...</p></div>

    <h2>Add-ons Tersedia</h2>
    <div id="addon-list" class="addons"><p class="muted">Memuat add-ons...</p></div>
</div>

<script>
    const rupiah = (n) => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0
    }).format(n || 0);

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    async function loadMenus() {
        const badge = document.getElementById('status-badge');
        const errBox = document.getElementById('error-box');
        const menuList = document.getElementById('menu-list');
        const addonList = document.getElementById('addon-list');

        errBox.style.display = 'none';
        badge.textContent = 'Memuat...';
        badge.className = 'badge';

        try {
            const res = await fetch('/api/v1/menus', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            badge.textContent = 'API Online';

            const menus = data.menus || [];
            menuList.innerHTML = menus.length ? menus.map(m => `
                <div class="card">
                    <div class="row">
                        <div class="name">${esc(m.name)}</div>
                        <span class="tag ${m.is_available ? '' : 'off'}">${m.is_available ? 'Tersedia' : 'Habis'}</span>
                    </div>
                    <div class="seller">Seller: ${esc(m.seller?.name ?? '-')}</div>
                    <hr>
                    <div class="row">
                        <div class="price">${rupiah(m.price)}</div>
                        <div class="stock">Stok: ${esc(m.stock)}</div>
                    </div>
                </div>`).join('') : '<p class="muted">Belum ada menu.</p>';

            const addons = data.addons || [];
            addonList.innerHTML = addons.length ? addons.map(a => `
                <div class="addon">${esc(a.name)}<span>${rupiah(a.price)}</span></div>
            `).join('') : '<p class="muted">Belum ada add-on.</p>';
        } catch (e) {
            badge.textContent = 'API Offline';
            badge.className = 'badge off';
            errBox.textContent = 'Gagal memuat data: ' + e.message;
            errBox.style.display = 'block';
        }
    }

    document.getElementById('refresh-btn').addEventListener('click', loadMenus);
    loadMenus();
</script>
</body>
</html>