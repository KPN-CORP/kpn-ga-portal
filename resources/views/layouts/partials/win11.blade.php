{{--
    Tampilan model Windows 11 (Fluent) untuk semua layout sidebar.
    - Bar atas menempel: konten "tenggelam" di bawahnya saat di-scroll, lalu muncul garis batas + efek acrylic.
    - Di-include dari sidebar-enhance. Hapus baris @include itu untuk mematikan.
    - [BARU] Saat di-scroll, tanggal hari ini muncul di kanan bar (bersama judul di kiri).
    - [BARU] Bar DISEMBUNYIKAN saat halaman di posisi paling atas; muncul (meluncur turun) saat di-scroll.
      Bar melayang di atas konten (position: fixed), jadi konten tidak bergeser saat bar muncul/hilang.
    - [BARU] Nama modul (sama dengan judul kotak di dashboard utama, App\Support\ModulAktif) tampil di bar:
      "E-Stationery · Edit Barang", dan di judul tab: "Edit Barang · E-Stationery - GA Portal".
--}}
<script>document.documentElement.classList.add('w11'); window.gaModul = @json(\App\Support\ModulAktif::nama());</script>
<style>
    html.w11 {
        --w11-bg: #f3f3f3; --w11-card: #fff; --w11-line: #e5e5e5; --w11-accent: #0067c0;
        --w11-hover: rgba(0,0,0,.04); --w11-active: rgba(0,0,0,.065); --w11-bar-h: 3.25rem;
        --accent: 0 103 192; --accent-dark: 0 90 170;
    }
    html.w11 body { background: var(--w11-bg); font-family: 'Segoe UI Variable Text', 'Segoe UI', 'Inter', system-ui, sans-serif; }
    /* [BARU XII-24] class font-sans (Tailwind) ikut huruf halaman; dulu di HP/Mac jadi huruf sistem, beda dengan teks lain */
    html.w11 .font-sans { font-family: inherit; }
    /* [BARU XII-24] judul halaman seragam di semua modul (dulu text-lg s.d. text-3xl, semibold/bold campur).
       Class .w11-judul dipasang JS di bawah pada judul paling atas halaman, bukan judul kartu/dialog. */
    /* [BARU XII-24] link bergaya tombol (ber-bg, padding, rounded): teks selalu di tengah. Dulu di baris tombol
       link ikut setinggi tombol lain tapi tulisannya menempel di atas. Link yang sudah flex/block/hidden tidak disentuh. */
    html.w11 main a[class*="bg-"][class*="px-"][class*="rounded"]:not(:is([class~="flex"], [class~="inline-flex"], [class~="block"], [class~="inline-block"], [class~="grid"], [class~="hidden"], [class~="table"], [class*=":flex"], [class*=":inline-flex"], [class*=":block"], [class*=":inline-block"], [class*=":grid"], [class*=":hidden"])) {
        display: inline-flex; align-items: center; justify-content: center;
    }
    /* [BARU XII-24] iPhone/iPad: kolom isian di bawah 16px membuat Safari memperbesar halaman saat diketuk (dan tidak kembali) */
    @supports (-webkit-touch-callout: none) {
        html.w11 :is(input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]), select, textarea) { font-size: max(16px, 1em); }
    }
    html.w11 main .w11-judul { font-size: 1.25rem !important; line-height: 1.75rem !important; font-weight: 600 !important; letter-spacing: normal !important; }

    /* ---------- bar atas ---------- */
    /* [UBAH] dulu sticky (selalu memakan tempat & kosong di atas). Sekarang melayang + tersembunyi di posisi atas */
    .w11-bar {
        position: fixed; top: 0; left: 0; right: 0; z-index: 40; height: var(--w11-bar-h);
        display: flex; align-items: center; padding: 0 1.5rem;
        background: var(--w11-bg); border-bottom: 1px solid transparent;
        transform: translateY(-100%); opacity: 0; pointer-events: none;
        transition: transform .2s ease, opacity .2s ease, background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }
    html.sb-on .w11-bar { left: var(--sb-w); }                              /* mulai dari tepi kanan sidebar (ikut minimize) */
    html.sb-ready.sb-on .w11-bar { transition: transform .2s ease, opacity .2s ease, left .1s cubic-bezier(.4, 0, .2, 1), background-color .15s ease, border-color .15s ease, box-shadow .15s ease; }
    .w11-bar.is-scrolled { transform: none; opacity: 1; pointer-events: auto; }
    .w11-bar.is-scrolled {
        background: rgba(243,243,243,.78);
        -webkit-backdrop-filter: blur(24px) saturate(1.6); backdrop-filter: blur(24px) saturate(1.6);
        border-bottom-color: #dcdcdc; box-shadow: 0 2px 8px rgba(0,0,0,.05);
    }
    .w11-bar > span { font-size: .95rem; font-weight: 600; color: #1b1b1b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; opacity: 0; transform: translateY(6px); transition: opacity .15s ease, transform .15s ease; }
    .w11-bar.is-scrolled > span, .w11-bar.is-titled > span { opacity: 1; transform: none; }
    /* [BARU] judul kepanjangan: tulisan berjalan bolak-balik (jeda di ujung), bukan terpotong "..." */
    .w11-bar .w11-jalan { display: inline-block; }
    .w11-bar > span.is-jalan { text-overflow: clip; -webkit-mask-image: linear-gradient(90deg, #000 92%, transparent); mask-image: linear-gradient(90deg, #000 92%, transparent); }
    .w11-bar > span.is-jalan .w11-jalan { animation: w11-jalan var(--w11-durasi, 8s) ease-in-out infinite alternate; }
    @keyframes w11-jalan { 0%, 15% { transform: translateX(0); } 85%, 100% { transform: translateX(var(--w11-geser, 0)); } }
    .w11-bar span .w11-modul { font-weight: 400; color: #5f5f5f; }          /* [BARU] nama modul sebelum judul */
    /* [BARU] tanggal hari ini: hanya tampil saat di-scroll */
    .w11-bar .w11-date { margin-left: auto; padding-left: 1rem; flex: none; font-size: .8125rem; font-weight: 400; color: #5f5f5f; }
    .w11-bar.is-titled:not(.is-scrolled) .w11-date { opacity: 0; transform: translateY(6px); }
    html.w11 main:not(main main) { padding-top: 1.5rem !important; }                    /* [UBAH] bar tidak lagi memakan tempat */
    /* [UBAH XII-24] tablet & HP: bar selalu tampil sebagai header (dulu pita kosong 4.5rem dengan tombol menu mengambang).
       Tombol menu ada di dalam bar dan sejajar dengan tepi kiri konten. Di posisi atas bar cukup menampilkan nama modul,
       judul halaman ikut muncul setelah di-scroll (judul di konten sudah tidak terlihat). */
    @media (max-width: 1023px) {
        html.w11 { --w11-bar-h: 3.5rem; --w11-tepi: 1.5rem; }
        .w11-bar { transform: none; opacity: 1; pointer-events: auto; padding-left: calc(var(--w11-tepi) + 3.25rem); padding-right: var(--w11-tepi); }
        .w11-bar > span { opacity: 1; transform: none; }
        .w11-bar.has-modul:not(.is-scrolled) .w11-hal { display: none; }
        .w11-bar.has-modul:not(.is-scrolled) .w11-modul { color: #1b1b1b; font-weight: 600; }
        html.w11 .mobile-toggle, html.w11 #sidebar-toggle { top: .5rem; left: var(--w11-tepi); width: 2.5rem; height: 2.5rem; border-radius: .5rem; }
        html.w11 main:not(main main) { padding: calc(var(--w11-bar-h) + .75rem) var(--w11-tepi) 1.5rem !important; }
        .w11-bar .w11-date { display: none; }                               /* HP: tanpa tanggal, ruang untuk judul */
    }
    @media (max-width: 639px) { html.w11 { --w11-tepi: 1rem; } }
    /* panel/header sticky milik halaman berhenti di bawah bar, bukan tertutup */
    html.w11 main [style*="position:sticky"], html.w11 #fdPanel, html.w11 .fd-panel { top: calc(var(--w11-bar-h) + .5rem) !important; }
    html.w11 main .sticky.top-0.shadow-sm { top: var(--w11-bar-h) !important; }

    /* halaman tanpa kartu putih: beri panel supaya sama dengan halaman lain */
    html.w11 main .w11-panel { background: var(--w11-card); border: 1px solid var(--w11-line); border-radius: .5rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,.04); }

    /* ---------- kartu & kontrol ---------- */
    html.w11 main .bg-white[class*="rounded"][class*="shadow"] { border: 1px solid var(--w11-line); border-radius: .5rem; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
    html.w11 main button[class*="rounded"]:not([class*="rounded-full"]),
    html.w11 main a[class*="bg-"][class*="rounded"]:not([class*="rounded-full"]) { border-radius: .3rem; }
    @media (min-width: 768px) { html.w11 main :is(a, button)[class*="md:rounded-none"] { border-radius: 0 !important; } }   /* tab garis bawah: garis lurus, tidak melengkung */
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

    @media (prefers-reduced-motion: reduce) {
        .w11-bar, .w11-bar span { transition: none !important; }
        .w11-bar > span.is-jalan { text-overflow: ellipsis; -webkit-mask-image: none; mask-image: none; }
        .w11-bar > span.is-jalan .w11-jalan { animation: none; }
    }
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
        var jalan = document.createElement('span');                        // [BARU] isi yang digeser saat kepanjangan
        jalan.className = 'w11-jalan';
        label.appendChild(jalan);
        // judul: section title -> <h1> halaman -> menu sidebar yang aktif
        var bersih = function (t) { return (t || '').replace(/[\p{Extended_Pictographic}\uFE0F]/gu, '').replace(/\s+/g, ' ').trim(); };
        // nama aplikasi / modul saja bukan judul halaman
        var UMUM = /^(GA Portal|E-Memo System|HSR Management|ID Card|Apartemen|Driver|DRMS|Messenger|Supplies|Work Reports|E-FinGrab)$/i;
        var modulKecil = bersih(window.gaModul || '').toLowerCase();
        // [UBAH XII-24] bagian judul tab yang sama dengan nama modul dibuang (dulu tampil "E-Stationery · E-Stationery - Judul")
        var dariTab = bersih(document.title).split(/\s+[-|–]\s+/).filter(function (x) { return x && !UMUM.test(x) && x.toLowerCase() !== modulKecil; }).join(' - ');
        var h1 = Array.prototype.find.call(main.querySelectorAll('h1'), function (el) { return el.getClientRects().length && bersih(el.textContent); });
        // [BARU XII-24] tandai judul halaman: h1/h2 pertama yang terlihat, di bagian atas konten, minimal seukuran text-lg,
        // dan bukan bagian dialog/modal -> ukurannya diseragamkan lewat .w11-judul
        var atasMain = main.getBoundingClientRect().top;
        var judulHal = Array.prototype.find.call(main.querySelectorAll('h1, h2'), function (el) {
            if (!el.getClientRects().length || !bersih(el.textContent)) return false;
            if (el.closest('.fixed, [role="dialog"], .modal')) return false;
            if (el.getBoundingClientRect().top - atasMain > 260) return false;
            return el.tagName === 'H1' || parseFloat(getComputedStyle(el).fontSize) >= 17;
        });
        if (judulHal) judulHal.classList.add('w11-judul');
        var menu = document.querySelector('.sidebar nav .sidebar-link.active');
        var menuTeks = menu && (menu.querySelector('span:not([class*="badge"])') || menu);
        var judul = dariTab || bersih(h1 && h1.textContent) || bersih(menuTeks && menuTeks.textContent) || bersih(document.title);
        // [BARU] nama modul dari dashboard utama: "E-Stationery · Edit Barang" (tidak ditulis kalau sama dengan judul)
        var modul = bersih(window.gaModul || '');
        if (modul && modul.toLowerCase() === judul.toLowerCase()) modul = '';
        if (modul) {
            var m = document.createElement('span');
            m.className = 'w11-modul';
            m.textContent = modul;
            jalan.appendChild(m);
            var sep = document.createElement('span');
            sep.className = 'w11-hal';
            sep.textContent = ' \u00B7 ';
            jalan.appendChild(sep);
        }
        var hal = document.createElement('span');
        hal.className = 'w11-hal';
        hal.textContent = judul;
        jalan.appendChild(hal);
        // judul halaman terlihat di konten -> di HP/tablet bar cukup nama modul
        if (modul && judulHal) bar.classList.add('has-modul');
        document.title = judul === 'GA Portal' ? judul : judul + (modul ? ' \u00B7 ' + modul : '') + ' - GA Portal';
        // halaman tanpa <h1>: judul di bar selalu tampil
        if (!h1) bar.classList.add('is-titled');
        bar.appendChild(label);
        // [BARU] tanggal hari ini (format Indonesia), muncul bersama judul saat di-scroll
        var tgl = document.createElement('span');
        tgl.className = 'w11-date';
        try {
            tgl.textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());
        } catch (e) { tgl.textContent = new Date().toLocaleDateString(); }
        bar.appendChild(tgl);
        main.parentElement.insertBefore(bar, main);

        // [BARU] cek kepanjangan: geser sejauh kelebihannya, kecepatan ~40px/detik (+ jeda di kedua ujung)
        var cekPanjang = function () {
            label.classList.remove('is-jalan');
            var lebih = jalan.scrollWidth - label.clientWidth;
            if (lebih > 4) {
                lebih += 16;                                                 // sedikit lewat supaya huruf terakhir tidak tertutup pudar
                label.style.setProperty('--w11-geser', -lebih + 'px');
                label.style.setProperty('--w11-durasi', Math.max(4, lebih / 40 / 0.7) + 's');
                label.classList.add('is-jalan');
            }
        };
        cekPanjang();
        if (window.ResizeObserver) new ResizeObserver(cekPanjang).observe(bar);
        else window.addEventListener('resize', cekPanjang);

        var sync = function () {
            var lama = bar.classList.contains('is-scrolled');
            bar.classList.toggle('is-scrolled', window.scrollY > 4);
            if (lama !== bar.classList.contains('is-scrolled')) cekPanjang();   // isi bar berubah (HP: judul muncul/hilang)
        };
        window.addEventListener('scroll', sync, { passive: true });
        sync();
    });
</script>
