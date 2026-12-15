{{--
    Tampilan model Windows 11 (Fluent) untuk semua layout sidebar.
    - Bar atas menempel: konten "tenggelam" di bawahnya saat di-scroll, lalu muncul garis batas + efek acrylic.
    - Di-include dari sidebar-enhance. Hapus baris @include itu untuk mematikan.
--}}
<script>document.documentElement.classList.add('w11');</script>
<style>
    html.w11 {
        --w11-bg: #f3f3f3; --w11-card: #fff; --w11-line: #e5e5e5; --w11-accent: #0067c0;
        --w11-hover: rgba(0,0,0,.04); --w11-active: rgba(0,0,0,.065); --w11-bar-h: 3.25rem;
        --accent: 0 103 192; --accent-dark: 0 90 170;
    }
    html.w11 body { background: var(--w11-bg); font-family: 'Segoe UI Variable Text', 'Segoe UI', 'Inter', system-ui, sans-serif; }

    /* ---------- bar atas ---------- */
    .w11-bar {
        position: sticky; top: 0; z-index: 20; height: var(--w11-bar-h);
        display: flex; align-items: center; padding: 0 1.5rem;
        background: var(--w11-bg); border-bottom: 1px solid transparent;
        transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }
    .w11-bar.is-scrolled {
        background: rgba(243,243,243,.78);
        -webkit-backdrop-filter: blur(24px) saturate(1.6); backdrop-filter: blur(24px) saturate(1.6);
        border-bottom-color: #dcdcdc; box-shadow: 0 2px 8px rgba(0,0,0,.05);
    }
    .w11-bar span { font-size: .95rem; font-weight: 600; color: #1b1b1b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; opacity: 0; transform: translateY(6px); transition: opacity .15s ease, transform .15s ease; }
    .w11-bar.is-scrolled span, .w11-bar.is-titled span { opacity: 1; transform: none; }
    html.w11 main { padding-top: .25rem !important; }
    @media (max-width: 1023px) {
        html.w11 { --w11-bar-h: 4rem; }
        .w11-bar { padding-left: 4.5rem; padding-right: 1rem; }
        html.w11 .mobile-toggle, html.w11 #sidebar-toggle { top: .625rem; }
    }
    /* panel/header sticky milik halaman berhenti di bawah bar, bukan tertutup */
    html.w11 main [style*="position:sticky"], html.w11 #fdPanel, html.w11 .fd-panel { top: calc(var(--w11-bar-h) + .5rem) !important; }
    html.w11 main .sticky.top-0.shadow-sm { top: var(--w11-bar-h) !important; }

    /* halaman tanpa kartu putih: beri panel supaya sama dengan halaman lain */
    html.w11 main .w11-panel { background: var(--w11-card); border: 1px solid var(--w11-line); border-radius: .5rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,.04); }

    /* ---------- kartu & kontrol ---------- */
    html.w11 main .bg-white[class*="rounded"][class*="shadow"] { border: 1px solid var(--w11-line); border-radius: .5rem; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
    html.w11 main button[class*="rounded"]:not([class*="rounded-full"]),
    html.w11 main a[class*="bg-"][class*="rounded"]:not([class*="rounded-full"]) { border-radius: .3rem; }
    html.w11 main input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
    html.w11 main select, html.w11 main textarea { border-radius: .3rem; }
    html.w11 main input[class*="border"]:focus, html.w11 main select[class*="border"]:focus, html.w11 main textarea[class*="border"]:focus {
        outline: 2px solid transparent; box-shadow: inset 0 -2px 0 var(--w11-accent);
    }

    /* ---------- sidebar ala Settings Windows 11 ---------- */
    html.w11 .sidebar { background: var(--w11-bg); border-right-color: var(--w11-line); box-shadow: none; }
    html.w11 .sidebar > div { background: transparent; border-color: transparent !important; }
    html.w11 .sidebar .brand-badge { background: #fff; border-color: var(--w11-line); box-shadow: none; }
    html.w11 .sidebar .sidebar-link, html.w11 .sidebar .dropdown-toggle { border-radius: .35rem; }
    html.w11 .sidebar .sidebar-link:hover, html.w11 .sidebar .dropdown-toggle:hover { background: var(--w11-hover); transform: none; }
    html.w11 .sidebar .sidebar-link.active { background: var(--w11-active); color: #1b1b1b; box-shadow: none; }
    html.w11 .sidebar .sidebar-link.active::before { top: 30%; bottom: 30%; background: var(--w11-accent); box-shadow: none; }
    html.w11 .sidebar .nav-group.open { background: rgba(255,255,255,.7); box-shadow: inset 0 0 0 1px var(--w11-line); border-radius: .5rem; }
    html.w11 .sidebar .nav-group.open .dropdown-toggle i, html.w11 .sidebar .nav-group.open .dropdown-toggle span { color: #1b1b1b; }
    html.w11 .sidebar .nav-group.open .dropdown-toggle:hover { background: var(--w11-hover); }
    html.w11 .dropdown-child .sidebar-link { color: #3b3b3b; }
    html.w11 .dropdown-child .sidebar-link i { color: #6b6b6b; }
    html.w11 .dropdown-child .sidebar-link:hover { background: var(--w11-hover); color: #000; }
    html.w11 .dropdown-child .sidebar-link.active { background: var(--w11-active); color: #000; }
    html.w11 .dropdown-child .sidebar-link.active i { color: var(--w11-accent); }
    /* sub-menu mengambang saat sidebar diminimize */
    html.w11 .sb-fly-dark { background: rgba(249,249,249,.92); -webkit-backdrop-filter: blur(24px); backdrop-filter: blur(24px); border: 1px solid var(--w11-line); box-shadow: 0 8px 24px rgba(0,0,0,.14); border-radius: .5rem; }
    html.w11 .sb-fly-title { color: #5f5f5f; }

    @media (prefers-reduced-motion: reduce) { .w11-bar, .w11-bar span { transition: none; } }
    @media print { .w11-bar { display: none; } }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var main = document.querySelector('main');
        if (!main) return;
        // layout lama (layouts.sidebar): <main> belum punya pembungkus konten
        if (!main.parentElement.matches('[class*="ml-64"]')) {
            var wrap = document.createElement('div');
            wrap.style.cssText = 'flex:1;min-width:0';
            main.parentElement.insertBefore(wrap, main);
            wrap.appendChild(main);
        }
        var bar = document.createElement('div');
        bar.className = 'w11-bar';
        var label = document.createElement('span');
        label.setAttribute('aria-hidden', 'true');
        // judul: @section('title') -> <h1> halaman -> menu sidebar yang aktif
        var bersih = function (t) { return (t || '').replace(/[\p{Extended_Pictographic}\uFE0F]/gu, '').replace(/\s+/g, ' ').trim(); };
        // nama aplikasi / modul saja bukan judul halaman
        var UMUM = /^(GA Portal|E-Memo System|HSR Management|ID Card|Apartemen|Driver|DRMS|Messenger|Supplies|Work Reports|E-FinGrab)$/i;
        var dariTab = bersih(document.title).split(/\s+[-|–]\s+/).filter(function (x) { return x && !UMUM.test(x); }).join(' - ');
        var h1 = Array.prototype.find.call(main.querySelectorAll('h1'), function (el) { return el.getClientRects().length && bersih(el.textContent); });
        var menu = document.querySelector('.sidebar nav .sidebar-link.active');
        var menuTeks = menu && (menu.querySelector('span:not([class*="badge"])') || menu);
        var judul = dariTab || bersih(h1 && h1.textContent) || bersih(menuTeks && menuTeks.textContent) || bersih(document.title);
        label.textContent = judul;
        document.title = judul === 'GA Portal' ? judul : judul + ' - GA Portal';
        // halaman tanpa <h1>: judul di bar selalu tampil
        if (!h1) bar.classList.add('is-titled');
        bar.appendChild(label);
        main.parentElement.insertBefore(bar, main);

        var sync = function () { bar.classList.toggle('is-scrolled', window.scrollY > 4); };
        window.addEventListener('scroll', sync, { passive: true });
        sync();
    });
</script>
