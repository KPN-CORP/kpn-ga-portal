@extends('layouts.app_supplies_sidebar')
@section('title', 'Grafik Supplies')

@section('content')
<style>
    /* Model sama dengan Dashboard Apartemen: grafik di kiri, detail di panel kanan */
    #gsSplit { contain: inline-size; }
    .gs-hero { position: relative; overflow: hidden; background: radial-gradient(900px 260px at 0 0, rgba(37,125,224,.10), transparent 70%), radial-gradient(700px 240px at 100% 0, rgba(106,76,226,.09), transparent 70%), #fff; }
    .gs-angka { font-size: 2.5rem; line-height: 1; font-weight: 700; letter-spacing: -.03em; color: #0f172a; font-variant-numeric: tabular-nums; }
    .gs-delta { display: inline-flex; align-items: center; gap: .35rem; padding: .25rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 600; background: #eef2f7; color: #334155; }
    .gs-kartu { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .6rem; }
    .gs-lantai { --w: #257de0; text-align: left; padding: .65rem .75rem; border-radius: .9rem; border: 1px solid #e5e9f0; background: #fff; transition: border-color .15s, box-shadow .15s, transform .15s; }
    .gs-lantai:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,23,42,.08); }
    .gs-lantai:focus-visible { outline: 2px solid #257de0; outline-offset: 2px; }
    .gs-lantai[aria-pressed="true"] { border-color: var(--w); box-shadow: 0 0 0 2px var(--w); }
    .gs-lantai svg { display: block; width: 100%; height: 30px; margin-top: .35rem; }
    @media (prefers-reduced-motion: reduce) { .gs-lantai, .gs-lantai:hover { transition: none; transform: none; } }
    .gs-lantai[aria-pressed="true"] .gs-nama::before { content: '\2713\00a0'; font-weight: 700; color: var(--w); }
    .gs-saring { display: inline-flex; align-items: center; gap: .5rem; }
    .gs-pilih { position: relative; }
    .gs-pilih summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: .6rem; min-width: 170px; max-width: 280px; padding: .5rem .75rem; border: 1px solid #d1d5db; border-radius: .5rem; background: #fff; font-size: .875rem; }
    .gs-pilih summary::-webkit-details-marker { display: none; }
    .gs-pilih summary:focus-visible { outline: 2px solid #257de0; outline-offset: 2px; }
    .gs-pilih summary span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .gs-pilih-isi { position: absolute; right: 0; top: calc(100% + 4px); z-index: 40; width: 300px; max-width: 85vw; padding: .6rem; background: #fff; border: 1px solid #e5e9f0; border-radius: .75rem; box-shadow: 0 12px 30px rgba(15,23,42,.14); }
    .gs-pilih-daftar { max-height: 320px; overflow-y: auto; }
    .gs-pilih label { display: flex; align-items: center; gap: .55rem; padding: .4rem .35rem; border-radius: .4rem; font-size: .875rem; cursor: pointer; }
    .gs-pilih label:hover { background: #f3f6fa; }
    .gs-pilih label:focus-within { background: #e8f1fd; }
    .gs-pilih-semua { width: 100%; text-align: left; padding: .4rem .35rem; font-size: .8rem; font-weight: 600; color: #257de0; }
    .gs-pilih-kosong { padding: 1rem .35rem; text-align: center; font-size: .875rem; color: #6b7280; }
    @media (max-width: 1023px) { .gs-pilih-isi { right: auto; left: 0; } }
    @media (max-width: 639px) {
        .gs-saring { display: flex; width: 100%; }
        .gs-saring > span { width: 4.5rem; flex: none; }
        .gs-pilih { flex: 1; min-width: 0; }
        .gs-pilih summary { max-width: none; }
        .gs-pilih-isi { right: 0; width: auto; max-width: none; }
    }
    #gsPanel { width: 420px; flex-shrink: 0; position: sticky; top: 1rem; max-height: calc(100vh - 2rem); }
    @media (min-width: 1280px) { #gsPanel { max-height: calc(125vh - 2rem); } } /* layout memakai html { zoom: .8 } */
    @media (max-width: 1023px) {
        #gsSplit { flex-direction: column; }
        #gsSplit > div { width: 100%; }
        #gsPanel { position: fixed; left: 0; right: 0; bottom: 0; top: auto; width: 100%; max-height: 75vh; z-index: 55; }
    }
</style>
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h2 class="text-xl font-semibold text-gray-800">Grafik Supplies</h2>
        <form method="GET" action="{{ route('supplies.laporan.grafik') }}" class="flex flex-wrap items-center gap-2">
            <label for="tahun" class="text-sm text-gray-600">Tahun</label>
            <select id="tahun" name="tahun" onchange="this.form.submit()" class="border rounded-lg px-3 py-2 text-sm">
                @foreach($daftarTahun as $t)
                <option value="{{ $t }}" {{ $t === $tahun ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
            </select>
            {{-- Searchable select, bisa centang lebih dari satu. Isinya dibuat di script; ikut terkirim saat tahun diganti.
                 Kelompok = tulisan dalam kurung di nama barang, misalnya (GAMA OB) --}}
            @foreach(['Kelompok', 'Lantai', 'Barang'] as $jenis)
            <div class="gs-saring">
                <span class="text-sm text-gray-600">{{ $jenis }}</span>
                <details class="gs-pilih" id="gsPilih{{ $jenis }}">
                    <summary><span></span><i class="fas fa-chevron-down text-xs text-gray-400" aria-hidden="true"></i></summary>
                    <div class="gs-pilih-isi">
                        <input type="search" autocomplete="off" placeholder="Ketik untuk mencari..." aria-label="Cari {{ strtolower($jenis) }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <button type="button" class="gs-pilih-semua">Semua {{ strtolower($jenis) }}</button>
                        <div class="gs-pilih-daftar"></div>
                        <div class="gs-pilih-kosong" style="display:none">Tidak ditemukan</div>
                    </div>
                </details>
            </div>
            @endforeach
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach(['gsTotal' => 'Total Permintaan', 'gsStatus' => 'Disetujui / Ditolak', 'gsPending' => 'Masih Pending'] as $id => $judul)
        <div class="bg-white border rounded-xl p-4">
            <p class="text-xs text-gray-500">{{ $judul }}</p>
            <p id="{{ $id }}" class="mt-1 text-2xl font-semibold text-gray-800">-</p>
        </div>
        @endforeach
    </div>

    <div id="gsSplit" class="flex gap-4 items-start">
        <div class="flex-1 min-w-0 space-y-4">
            {{-- 1. BULAN --}}
            <div class="gs-hero border rounded-xl p-4">
                <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 mb-2">Permintaan per bulan<span data-fokus></span></h3>
                        <div class="flex flex-wrap items-center gap-3">
                            <span id="gsBesar" class="gs-angka">0</span>
                            <span id="gsDelta" class="gs-delta"></span>
                        </div>
                        <p id="gsKet" class="text-xs text-gray-500 mt-1"></p>
                    </div>
                    <div id="gsGaris" class="flex flex-wrap items-center gap-4 text-xs text-gray-600"></div>
                </div>
                <div class="relative" style="height: 320px;"><canvas id="gBulan" role="img" aria-label="Permintaan per bulan"></canvas></div>
                <p class="text-xs text-gray-500 mt-4 mb-2">Centang satu lantai untuk fokus, atau beberapa lantai untuk membandingkan. Klik titik bulan di grafik untuk melihat detailnya.</p>
                <div id="gsLegend" class="gs-kartu"></div>
            </div>
            {{-- 2. LANTAI --}}
            <div class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900">Permintaan per lantai</h3>
                <p class="text-xs text-gray-500 mb-3">Klik batang untuk melihat barang yang dipakai lantai itu. Lantai diambil dari pilihan di form, lalu catatan, lalu posisi pemohon. <span id="gsTanpa"></span></p>
                <div class="relative" style="height: 280px;"><canvas id="gLantai" role="img" aria-label="Permintaan per lantai"></canvas></div>
            </div>
            {{-- 3. PEMAKAIAN BARANG PER LANTAI --}}
            <div id="gsKotakPakai" class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900">Pemakaian barang<span data-fokus></span></h3>
                <p class="text-xs text-gray-500 mb-3">Jumlah barang yang disetujui di tahun {{ $tahun }}, sesuai satuan masing-masing.</p>
                <div id="gsPakai" class="overflow-x-auto"></div>
            </div>
            {{-- 4. MUTASI: tampil bila ada barang dicentang --}}
            <div id="gsKotakMutasi" style="display:none" class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900 mb-3">Barang masuk dan keluar per bulan, semua lantai<span id="gsSatuan"></span></h3>
                <p id="gsMutasiKet" class="text-sm text-gray-500">Barang yang dicentang memiliki satuan berbeda, sehingga jumlahnya tidak bisa digabung. Centang barang dengan satuan yang sama.</p>
                <div id="gsMutasiGrafik" class="relative" style="height: 280px;"><canvas id="gMutasi" role="img" aria-label="Barang masuk dan keluar per bulan"></canvas></div>
            </div>
        </div>

        <aside id="gsPanel" aria-label="Detail permintaan" style="display:none" class="bg-white rounded-xl shadow border border-gray-200 flex-col overflow-hidden">
            <div class="flex items-start justify-between gap-3 p-4 border-b border-gray-100">
                <div class="min-w-0">
                    <h3 id="gsTitle" class="text-base font-bold text-gray-900 truncate"></h3>
                    <p id="gsCount" class="text-xs text-gray-500"></p>
                </div>
                <button type="button" id="gsClose" class="w-8 h-8 rounded-md text-gray-400 hover:bg-gray-100 text-xl leading-none" aria-label="Tutup">&times;</button>
            </div>
            <div class="px-4 py-3 overflow-y-auto flex-1 min-h-0">
                <input type="search" id="gsSearch" placeholder="Cari pemohon, barang, catatan" aria-label="Cari" class="w-full border rounded-lg px-3 py-2 text-sm mb-3">
                <div id="gsBarang" class="mb-4"></div>
                <h4 class="text-xs font-semibold text-gray-500 uppercase">Daftar permintaan</h4>
                <div id="gsList" class="divide-y divide-gray-100"></div>
            </div>
        </aside>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
(function () {
    const DATA   = {{ Js::from($baris) }};
    const MUTASI = {{ Js::from($mutasi) }};           // barang masuk/keluar per barang per bulan
    const BARANG = {{ Js::from($barang) }};
    const TAHUN  = {{ $tahun }};
    const LALU   = {{ Js::from($tahunLalu) }};      // permintaan tahun sebelumnya per lantai dan barang
    const JALAN  = {{ Js::from($bulanBerjalan) }};   // bulan yang masih berjalan, null untuk tahun lampau
    const BULAN  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const LABEL_BULAN = BULAN.map(b => b.slice(0, 3));
    const BIRU = '#257de0', ORANYE = '#f47230', ABU = '#C7CCD3';
    // Warna tetap per lantai, supaya tidak berubah saat tahun/barang diganti
    const WARNA = { 'Lantai 42': '#257de0', 'Lantai 45': '#f47230', 'Lantai 46': '#00b894', 'Lantai 47': '#f2a600', 'Arandra': '#ee7fac', 'Lantai 41': '#008a17', 'Lantai 43': '#6a4ce2', 'Lantai 48': '#ec4647', 'Lantai 3': '#8a5a2b' };
    const URUTAN = {{ Js::from($urutanLantai) }};
    const TANPA = 'Belum diketahui';

    const $ = id => document.getElementById(id);
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const angka = n => Number(n).toLocaleString('id-ID');
    const namaLantai = l => l === null ? TANPA : l;
    const warna = l => l === null ? ABU : (WARNA[l] || '#6B7280');

    // Urut seperti master lantai, "Tidak disebut" terakhir
    const urut = l => URUTAN.indexOf(l) < 0 ? 999 : URUTAN.indexOf(l);
    const LANTAI = [...new Set(DATA.map(b => b.lantai))].sort((a, b) => a === null ? 1 : b === null ? -1 : urut(a) - urut(b));
    // Lantai dan barang yang dicentang berlaku untuk seluruh halaman. Daftar kosong = semua.
    // Di dalam daftar lantai, null = belum diketahui (ditulis '-' di alamat dan checkbox)
    const SEMUA = undefined;
    const dariNilai = v => v === '-' ? null : v;
    const keNilai = l => l === null ? '-' : l;
    const PILIHAN = [...new Set([...URUTAN, ...LANTAI.filter(l => l !== null)])].concat([null]);
    const awalLantai = {{ Js::from($fokusLantai) }}.map(dariNilai), awalBarang = {{ Js::from($fokusBarang) }};
    let fokus = PILIHAN.filter(l => awalLantai.includes(l));
    let barang = BARANG.map(b => b.id).filter(id => awalBarang.includes(id));
    const cocokBarang = x => !barang.length || barang.includes(x.idBarang);
    let BARIS = DATA.filter(cocokBarang);   // permintaan untuk barang yang dicentang
    const tampil = () => fokus.length ? BARIS.filter(b => fokus.includes(b.lantai)) : BARIS;
    const warnaFokus = () => fokus.length === 1 ? warna(fokus[0]) : BIRU;
    const ringkas = (nama, jenis) => nama.length > 3 ? nama.length + ' ' + jenis : nama.join(', ');
    const namaFokus = () => ringkas(fokus.map(namaLantai), 'lantai');
    // Kelompok barang dari tulisan dalam kurung: "Nescafe (GAMA OB)2" => GAMA OB. Kelompok baru muncul sendiri
    const kelompok = b => ((b.nama.match(/\(([^)]+)\)/) || [])[1] || '').trim().toUpperCase();
    const KELOMPOK = [...new Set(BARANG.map(kelompok))].filter(Boolean).sort();
    const isiKelompok = k => BARANG.filter(b => kelompok(b) === k).map(b => b.id);
    /** Kelompok yang semua barangnya dicentang */
    const kelompokPenuh = () => KELOMPOK.filter(k => isiKelompok(k).every(id => barang.includes(id)));
    const namaBarang = () => {
        const k = kelompokPenuh();
        if (k.length && k.flatMap(isiKelompok).length === barang.length) return ringkas(k, 'kelompok');
        return ringkas(BARANG.filter(b => barang.includes(b.id)).map(b => b.nama), 'barang');
    };
    /** Satuan barang yang dicentang; null bila berbeda-beda (jumlahnya tidak bisa digabung). */
    const satuan = () => {
        const s = [...new Set(BARANG.filter(b => barang.includes(b.id)).map(b => b.satuan))];
        return s.length === 1 ? s[0] : null;
    };
    let sel = null, q = '';   // sel = { grafik, kunci, judul, cocok }

    Chart.register(ChartDataLabels);
    Chart.defaults.color = '#666666';
    Chart.defaults.locale = 'id-ID';
    Chart.defaults.set('plugins.datalabels', { display: false });

    // layout memakai html{zoom:.8}: koordinat mouse dikoreksi supaya klik kena batang yang benar
    const zoomFix = {
        id: 'gsZoomFix',
        beforeEvent(chart, args) {
            const e = args.event, n = e.native;
            if (!n || e.type === 'mouseout') return;
            const src = (n.touches && n.touches[0]) || (n.changedTouches && n.changedTouches[0]) || n;
            if (typeof src.clientX !== 'number') return;
            const r = chart.canvas.getBoundingClientRect();
            if (!r.width || !r.height) return;
            e.x = (src.clientX - r.left) / r.width * chart.width;
            e.y = (src.clientY - r.top) / r.height * chart.height;
            args.inChartArea = chart.isPointInArea(e);
        }
    };

    const labelNilai = { display: c => c.dataset.data[c.dataIndex] > 0, color: '#1F2937', anchor: 'end', offset: 2, font: { weight: 'bold' }, formatter: angka };

    // Tiap grafik: isi() menghasilkan { kunci, labels, datasets }; pilih() menentukan baris detail saat diklik
    const GRAFIK = {
        gBulan: {
            isi() {
                const kunci = BULAN.map((_, i) => i), nilai = jumlahFokus(perBulan), lalu = jumlahFokus(lalunya), w = warnaFokus();
                const awal = nilai.findIndex(n => n > 0), akhir = JALAN === null ? 11 : JALAN;
                // Bulan sebelum data pertama dan bulan yang belum datang dikosongkan, bukan digambar nol
                const potong = v => v.map((n, m) => awal < 0 || m < awal || m > akhir ? null : n), data = potong(nilai);
                const putus = { borderDash: c => JALAN !== null && c.p1DataIndex === JALAN ? [6, 5] : undefined };   // bulan berjalan belum selesai
                const dipilih = m => sel && sel.grafik === 'gBulan' && sel.kunci === m;
                // Beberapa lantai dicentang: satu garis per lantai supaya bisa dibandingkan
                if (fokus.length > 1) return { kunci, labels: LABEL_BULAN, datasets: fokus.map(l => ({
                    label: namaLantai(l), data: potong(perBulan(l)), borderColor: warna(l), borderWidth: 3, tension: .38, cubicInterpolationMode: 'monotone', fill: false, segment: putus,
                    pointRadius: kunci.map(m => dipilih(m) ? 7 : 4), pointHoverRadius: 7, pointBorderWidth: 2, pointBackgroundColor: kunci.map(m => dipilih(m) ? warna(l) : '#fff'), pointBorderColor: warna(l)
                })) };
                const ds = [{
                    label: String(TAHUN), data, borderColor: w, borderWidth: 3, tension: .38, cubicInterpolationMode: 'monotone', fill: true,
                    backgroundColor: c => {
                        const a = c.chart.chartArea;
                        if (!a) return w + '22';
                        const g = c.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);
                        g.addColorStop(0, w + '55'); g.addColorStop(1, w + '00');
                        return g;
                    },
                    segment: putus,
                    pointRadius: kunci.map(m => dipilih(m) ? 8 : 5), pointHoverRadius: 8, pointBorderWidth: 3, pointHoverBorderWidth: 3,
                    pointBackgroundColor: kunci.map(m => dipilih(m) ? w : '#fff'), pointBorderColor: w, pointHoverBackgroundColor: w, pointHoverBorderColor: '#fff',
                    datalabels: { ...labelNilai, align: 'top', offset: 8 }
                }];
                if (lalu.some(n => n > 0)) ds.push({ lalu: true, label: String(TAHUN - 1), data: lalu.map(n => n || null), borderColor: '#94a3b8', borderWidth: 2, borderDash: [4, 4], tension: .38, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 4, pointBackgroundColor: '#94a3b8', fill: false });
                return { kunci, labels: LABEL_BULAN, datasets: ds };
            },
            tipe: 'line',
            judul: k => BULAN[k] + ' ' + TAHUN, cocok: k => b => b.bulan === k,
            tooltip: {
                title: c => !c.length ? '' : BULAN[c[0].dataIndex] + (c[0].dataIndex === JALAN ? ' (berjalan)' : ''),
                label: c => ' ' + c.dataset.label + ': ' + angka(c.parsed.y) + ' permintaan',
                afterBody: c => fokus.length || !c.length ? [] : [''].concat(LANTAI.map(l => [l, perBulan(l)[c[0].dataIndex]]).filter(x => x[1]).sort((a, b) => b[1] - a[1]).map(x => namaLantai(x[0]) + ': ' + angka(x[1])))
            }
        },
        gLantai: {
            isi() {
                const kunci = LANTAI.filter(l => l !== null);   // semua lantai tetap tampil supaya mudah menambah pilihan
                return { kunci, labels: kunci.map(namaLantai), datasets: [{ label: 'Permintaan', data: kunci.map(l => BARIS.filter(b => b.lantai === l).length),
                    backgroundColor: kunci.map(l => !fokus.length || fokus.includes(l) ? warna(l) : warna(l) + '55'), borderRadius: 4, maxBarThickness: 48, datalabels: { ...labelNilai, align: 'top' } }] };
            },
            judul: k => namaLantai(k) + ' · Tahun ' + TAHUN, cocok: k => b => b.lantai === k
        },
        gMutasi: {
            isi: () => ({ kunci: [], labels: LABEL_BULAN, datasets: [['Masuk', 'masuk', BIRU], ['Keluar', 'keluar', ORANYE]].map(([label, k, w]) =>
                ({ label: label + (satuan() ? ' (' + satuan() + ')' : ''), data: BULAN.map((_, i) => MUTASI.filter(m => m.bulan === i && cocokBarang(m)).reduce((a, m) => a + m[k], 0)), backgroundColor: w, borderRadius: 4, maxBarThickness: 28 })) }),
            legenda: true
        }
    };

    const HITUNG = new Map();   // permintaan per bulan tiap lantai, dihitung ulang saat pilihan barang berubah
    function perBulan(l) {
        if (!HITUNG.has(l)) HITUNG.set(l, BULAN.map((_, m) => BARIS.filter(b => b.bulan === m && (l === SEMUA || b.lantai === l)).length));
        return HITUNG.get(l);
    }
    function lalunya(l) {
        return LALU.filter(x => cocokBarang(x) && (l === SEMUA || x.lantai === l)).reduce((a, x) => a.map((n, i) => n + x.bulan[i]), Array(12).fill(0));
    }
    /** Jumlah 12 bulan dari lantai yang dicentang; f = perBulan atau lalunya */
    function jumlahFokus(f) {
        return fokus.length ? fokus.map(f).reduce((a, x) => a.map((n, i) => n + x[i])) : f(SEMUA);
    }
    /** Perubahan dua bulan terakhir yang sudah selesai (Januari dibandingkan dengan Desember tahun sebelumnya). */
    function perubahan() {
        const m = JALAN === null ? 11 : JALAN - 1;
        if (m < 0) return null;
        const nilai = jumlahFokus(perBulan), kini = nilai[m], dulu = m > 0 ? nilai[m - 1] : jumlahFokus(lalunya)[11];
        return dulu ? { kini, dulu, persen: Math.round((kini - dulu) / dulu * 100), bulan: BULAN[m], sebelum: BULAN[(m + 11) % 12] } : null;
    }
    const arah = p => p > 0 ? 'naik ' + p + '%' : p < 0 ? 'turun ' + -p + '%' : 'sama';

    // Garis bantu tegak di bulan yang sedang ditunjuk
    const garisBantu = {
        id: 'gsGarisBantu',
        beforeDatasetsDraw(chart) {
            const a = chart.tooltip && chart.tooltip.getActiveElements()[0];
            if (!a) return;
            const { ctx, chartArea: k } = chart;
            ctx.save(); ctx.strokeStyle = '#cbd5e1'; ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(a.element.x, k.top); ctx.lineTo(a.element.x, k.bottom); ctx.stroke(); ctx.restore();
        }
    };
    const DIAM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const charts = {};
    Object.entries(GRAFIK).forEach(([id, g]) => {
        if (!$(id)) return;
        const isi = g.isi();
        g.kunci = isi.kunci;
        const nilai = { beginAtZero: true, grace: '15%', grid: { color: '#eef1f5' }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 6 } };
        const kategori = { offset: true, grid: { display: false }, border: { display: false }, ticks: { autoSkip: false } };
        charts[id] = new Chart($(id), {
            type: g.tipe || 'bar', plugins: g.tipe === 'line' ? [zoomFix, garisBantu] : [zoomFix], data: { labels: isi.labels, datasets: isi.datasets },
            options: {
                responsive: true, maintainAspectRatio: false, animation: DIAM ? false : { duration: 700, easing: 'easeOutQuart' },
                interaction: { mode: 'index', intersect: false },
                scales: { x: kategori, y: nilai },
                onClick: (e, els, c) => { if (g.cocok && els.length && !c.data.datasets[els[0].datasetIndex].lalu) buka(id, g.kunci[els[0].index]); },
                onHover: (e, els) => { if (g.cocok && e.native && e.native.target) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
                plugins: {
                    legend: { display: !!g.legenda, position: 'top', align: 'start' },
                    tooltip: { filter: c => (c.parsed.y || 0) > 0, callbacks: g.tooltip || {}, backgroundColor: 'rgba(15,23,42,.92)', padding: 12, cornerRadius: 12, titleFont: { size: 13 }, usePointStyle: true, boxPadding: 4 }
                }
            }
        });
    });

    function gambarUlang() {
        // Satu lantai + panel terbuka: daftar barangnya sudah ada di panel kanan, jadi tabel kiri disembunyikan supaya tidak dobel
        $('gsKotakPakai').style.display = sel && fokus.length === 1 ? 'none' : '';
        Object.entries(charts).forEach(([id, c]) => {
            const isi = GRAFIK[id].isi();
            GRAFIK[id].kunci = isi.kunci;
            c.data.labels = isi.labels; c.data.datasets = isi.datasets;
            c.update(DIAM ? 'none' : undefined);
            // Lebar menyesuaikan saat panel muncul/hilang. Ukuran diberikan langsung: resize() tanpa angka salah hitung karena zoom .8
            const kotak = c.canvas.parentElement;
            c.resize(kotak.clientWidth, kotak.clientHeight);
        });
    }

    const STATUS = { pending: ['bg-yellow-100 text-yellow-800', 'Pending'], disetujui: ['bg-green-100 text-green-800', 'Disetujui'], ditolak: ['bg-red-100 text-red-800', 'Ditolak'] };
    function isiPanel() {
        const semua = tampil().filter(sel.cocok), cari = q.trim().toLowerCase();
        const rows = semua.filter(b => !cari || [b.pemohon, b.barang, b.catatan, namaLantai(b.lantai), b.status].join(' ').toLowerCase().includes(cari));
        $('gsTitle').textContent = (fokus.length && sel.grafik !== 'gLantai' ? namaFokus() + ' · ' : '') + sel.judul;
        $('gsCount').textContent = angka(semua.length) + ' permintaan' + (cari ? ' · ' + angka(rows.length) + ' cocok' : '');
        const pakai = rekapPakai(rows), maks = Math.max(1, ...pakai.map(x => x.jumlah));
        $('gsBarang').innerHTML = pakai.length ? '<h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Barang yang dipakai</h4>' + pakai.map(x =>
            '<div class="mb-2"><div class="flex justify-between gap-3 text-sm"><span class="text-gray-700">' + esc(x.barang) + '</span><span class="font-semibold text-gray-900 whitespace-nowrap">' + angka(x.jumlah) + ' ' + esc(x.satuan) + '</span></div>' +
            '<div style="height:4px;border-radius:4px;background:#eef1f5"><div style="height:4px;border-radius:4px;background:' + BIRU + ';width:' + (x.jumlah / maks * 100) + '%"></div></div></div>').join('') : '';
        $('gsList').innerHTML = rows.length ? rows.map((b, i) => {
            const st = STATUS[b.status] || ['bg-gray-100 text-gray-800', b.status];
            return '<div class="py-3 flex gap-3"><div class="w-8 text-xs text-gray-400">' + (i + 1) + '</div><div class="min-w-0 flex-1">' +
                '<div class="flex items-center gap-2 flex-wrap"><span class="text-sm font-semibold text-gray-900">' + esc(b.pemohon) + '</span>' +
                '<span class="px-2 py-1 rounded-full text-xs ' + st[0] + '">' + esc(st[1]) + '</span></div>' +
                '<div class="text-sm text-gray-700">' + esc(b.barang) + ' · ' + angka(b.jumlah) + ' ' + esc(b.satuan) + (b.disetujui !== null ? ' (disetujui ' + angka(b.disetujui) + ')' : '') + '</div>' +
                '<div class="text-xs text-gray-500 flex items-center gap-1"><span style="width:8px;height:8px;border-radius:9px;flex:none;background:' + warna(b.lantai) + '"></span>' +
                    (b.lantai === null ? 'Lantai belum diketahui' : namaLantai(b.lantai)) + (b.catatan ? ' · ' + esc(b.catatan) : '') + '</div>' +
                '<div class="text-xs text-gray-400">' + esc(b.tanggal) + ' · ' + (b.menit === null ? 'menunggu ' : 'diproses dalam ') + esc(b.lama) + '</div>' +
                '</div></div>';
        }).join('') : '<div class="py-10 text-center text-sm text-gray-500">Tidak ada permintaan yang sesuai.</div>';
    }

    /** Total barang yang disetujui: [{ barang, satuan, jumlah, lantai: Map }] terbanyak dulu */
    function rekapPakai(rows) {
        const m = new Map();
        rows.forEach(b => {
            if (!b.pakai) return;
            const x = m.get(b.barang) || { barang: b.barang, satuan: b.satuan, jumlah: 0, lantai: new Map() };
            x.jumlah += b.pakai;
            x.lantai.set(b.lantai, (x.lantai.get(b.lantai) || 0) + b.pakai);
            m.set(b.barang, x);
        });
        return [...m.values()].sort((a, b) => b.jumlah - a.jumlah);
    }

    function isiHalaman() {
        const rows = tampil(), n = s => rows.filter(b => b.status === s).length;
        $('gsTotal').textContent = angka(rows.length);
        $('gsStatus').textContent = angka(n('disetujui')) + ' / ' + angka(n('ditolak'));
        $('gsPending').textContent = angka(n('pending'));
        document.querySelectorAll('[data-fokus]').forEach(e => { e.textContent = [namaFokus(), namaBarang()].filter(Boolean).map(t => ' - ' + t).join(''); });
        const tanpa = BARIS.filter(b => b.lantai === null).length;
        $('gsTanpa').textContent = tanpa ? angka(tanpa) + ' dari ' + angka(BARIS.length) + ' permintaan belum diketahui lantainya dan tidak masuk grafik ini.' : '';
        $('gsKotakMutasi').style.display = barang.length ? '' : 'none';
        $('gsMutasiGrafik').style.display = satuan() === null ? 'none' : '';
        $('gsMutasiKet').style.display = satuan() === null ? '' : 'none';
        $('gsSatuan').textContent = satuan() ? ' (' + satuan() + ')' : '';

        // Kepala grafik bulanan
        const d = perubahan(), banyak = fokus.length > 1, adaLalu = !banyak && jumlahFokus(lalunya).some(n => n > 0);
        const w = banyak ? '#64748b' : warnaFokus();
        $('gsBesar').textContent = angka(rows.length);
        $('gsKet').textContent = 'permintaan di tahun ' + TAHUN;
        $('gsDelta').style.display = d ? '' : 'none';
        if (d) $('gsDelta').innerHTML = '<i class="fas fa-arrow-' + (d.persen > 0 ? 'up' : d.persen < 0 ? 'down' : 'right') + '" aria-hidden="true"></i>' + d.bulan + ' ' + arah(d.persen) + ' dari ' + d.sebelum;
        const garis = (teks, gaya) => '<span class="inline-flex items-center gap-2"><span style="width:22px;border-top:' + gaya + '"></span>' + teks + '</span>';
        $('gsGaris').innerHTML = (banyak ? fokus.map(l => garis(esc(namaLantai(l)), '3px solid ' + warna(l))).join('') : garis(TAHUN, '3px solid ' + w)) + (JALAN !== null && JALAN > 0 ? garis(BULAN[JALAN] + ' masih berjalan', '3px dashed ' + w) : '') + (adaLalu ? garis(TAHUN - 1, '2px dashed #94a3b8') : '');

        const kolom = fokus.length ? fokus : LANTAI, pakai = rekapPakai(rows);
        $('gsPakai').innerHTML = pakai.length ? '<table class="w-full text-sm"><thead class="bg-gray-50"><tr><th class="px-3 py-2 text-left">Barang</th><th class="px-3 py-2 text-left">Satuan</th>' +
            kolom.map(l => '<th class="px-3 py-2 text-right whitespace-nowrap">' + esc(namaLantai(l)) + '</th>').join('') + (kolom.length > 1 ? '<th class="px-3 py-2 text-right">Total</th>' : '') + '</tr></thead><tbody class="divide-y">' +
            pakai.map(x => '<tr><td class="px-3 py-2">' + esc(x.barang) + '</td><td class="px-3 py-2 text-gray-500">' + esc(x.satuan) + '</td>' +
                kolom.map(l => '<td class="px-3 py-2 text-right">' + (x.lantai.has(l) ? angka(x.lantai.get(l)) : '<span class="text-gray-400">-</span>') + '</td>').join('') +
                (kolom.length > 1 ? '<td class="px-3 py-2 text-right font-semibold">' + angka(x.jumlah) + '</td>' : '') + '</tr>').join('') + '</tbody></table>'
            : '<p class="py-6 text-center text-sm text-gray-500">Belum ada pemakaian barang.</p>';
    }

    function terapkan() {
        BARIS = DATA.filter(cocokBarang);
        HITUNG.clear();
        // Panel "per lantai" mengikuti lantai yang dicentang; panel bulan tetap terbuka
        if (sel && sel.grafik === 'gLantai' && !fokus.includes(sel.kunci)) {
            if (fokus.length === 1) pilihDetail('gLantai', fokus[0]);
            else { sel = null; $('gsPanel').style.display = 'none'; }
        }
        const url = new URL(location.href);
        [...url.searchParams.keys()].filter(k => /^(lantai|id_barang)(\[|$)/.test(k)).forEach(k => url.searchParams.delete(k));
        fokus.forEach(l => url.searchParams.append('lantai[]', keNilai(l)));
        barang.forEach(id => url.searchParams.append('id_barang[]', id));
        try { history.replaceState(null, '', url); } catch (e) { /* alamat saja */ }
        legenda(); isiHalaman(); isiCentang();
        if (sel) isiPanel();
        gambarUlang();
    }
    function setFokus(daftar) { fokus = PILIHAN.filter(l => daftar.includes(l)); terapkan(); }
    function gantiCentang(l) { setFokus(fokus.includes(l) ? fokus.filter(x => x !== l) : [...fokus, l]); }

    function pilihDetail(grafik, kunci) {
        sel = { grafik, kunci, judul: GRAFIK[grafik].judul(kunci), cocok: GRAFIK[grafik].cocok(kunci) };
    }
    function buka(grafik, kunci) {
        // Membandingkan beberapa lantai: centang yang ada dipertahankan. Selain itu pindah fokus ke lantai yang diklik
        if (grafik === 'gLantai' && !fokus.includes(kunci)) { sel = null; setFokus(fokus.length > 1 ? [...fokus, kunci] : [kunci]); }
        if (sel && sel.grafik === grafik && sel.kunci === kunci) { tutup(); return; }   // klik lagi = tutup
        pilihDetail(grafik, kunci);
        q = ''; $('gsSearch').value = '';
        $('gsPanel').style.display = 'flex';
        isiPanel(); gambarUlang();
        $('gsList').parentElement.scrollTop = 0;
    }
    function tutup() { sel = null; $('gsPanel').style.display = 'none'; gambarUlang(); }

    /** Garis tren kecil di kartu lantai; tiap kartu memakai skala sendiri supaya bentuk trennya terlihat */
    function trenKecil(l) {
        const semua = perBulan(SEMUA), a = semua.findIndex(n => n > 0), z = JALAN === null ? 11 : JALAN;
        if (a < 0) return '';
        const v = perBulan(l).slice(a, z + 1), maks = Math.max(1, ...v), n = Math.max(1, v.length - 1);
        const t = v.map((x, i) => [(i / n * 116 + 2).toFixed(1), (27 - x / maks * 23).toFixed(1)]);
        const w = l === SEMUA ? BIRU : warna(l), garis = t.map(p => p.join(',')).join(' ');
        return '<svg viewBox="0 0 120 30" preserveAspectRatio="none" aria-hidden="true"><polygon points="2,30 ' + garis + ' ' + t[t.length - 1][0] + ',30" fill="' + w + '" opacity=".13"/><polyline points="' + garis + '" fill="none" stroke="' + w + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';
    }

    function legenda() {
        const kartu = (l, nama) => '<button type="button" class="gs-lantai" data-l="' + esc(l === SEMUA ? '' : keNilai(l)) + '" aria-pressed="' + ((l === SEMUA ? !fokus.length : fokus.includes(l))) + '" style="--w:' + (l === SEMUA ? BIRU : warna(l)) + '">' +
            '<span class="gs-nama text-xs text-gray-500">' + esc(nama) + '</span><span class="block text-lg font-semibold text-gray-900">' + angka(perBulan(l).reduce((a, b) => a + b, 0)) + '</span>' + trenKecil(l) + '</button>';
        $('gsLegend').innerHTML = LANTAI.length ? kartu(SEMUA, 'Semua lantai') + LANTAI.map(l => kartu(l, namaLantai(l))).join('') : '';
    }
    $('gsLegend').addEventListener('click', e => {
        const b = e.target.closest('button[data-l]');
        if (b) b.dataset.l === '' ? setFokus([]) : gantiCentang(dariNilai(b.dataset.l));
    });

    // Searchable select: opsi = [[nilai, teks]], ubah(daftar nilai tercentang, checkbox yang diklik)
    function buatPilih(id, nama, opsi, ubah) {
        const k = $(id), cari = k.querySelector('input[type=search]'), daftar = k.querySelector('.gs-pilih-daftar');
        daftar.innerHTML = opsi.map(([nilai, teks]) => '<label><input type="checkbox"' + (nama ? ' name="' + nama + '[]"' : '') + ' value="' + esc(nilai) + '"><span>' + esc(teks) + '</span></label>').join('');
        const label = [...daftar.children], kotak = label.map(l => l.firstElementChild);
        const terlihat = () => kotak.filter(c => c.parentElement.style.display !== 'none');
        const saring = () => {
            const kata = cari.value.trim().toLowerCase().split(/\s+/);
            label.forEach(l => { const t = l.textContent.toLowerCase(); l.style.display = kata.every(x => t.includes(x)) ? '' : 'none'; });
            k.querySelector('.gs-pilih-kosong').style.display = terlihat().length ? 'none' : '';
        };
        cari.addEventListener('input', saring);
        k.addEventListener('toggle', () => {
            cari.value = ''; saring();
            if (k.open && window.matchMedia('(hover: hover)').matches) cari.focus();   // di HP keyboard tidak langsung muncul
        });
        k.addEventListener('keydown', e => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') {   // jangan mengirim form; Enter = centang
                e.preventDefault();
                const c = e.target === cari ? (cari.value.trim() ? terlihat()[0] : null) : e.target;
                if (c) c.click();
            } else if (k.open && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                e.preventDefault();
                const urutan = [cari, ...terlihat()], i = urutan.indexOf(document.activeElement) + (e.key === 'ArrowDown' ? 1 : -1);
                urutan[Math.max(0, Math.min(urutan.length - 1, i))].focus();
            }
        });
        daftar.addEventListener('change', e => ubah(kotak.filter(c => c.checked).map(c => c.value), e.target));
        k.querySelector('.gs-pilih-semua').addEventListener('click', () => ubah([], null));
        document.addEventListener('click', e => { if (!k.contains(e.target)) k.open = false; });
        return { k, isi(dicentang, teks) { kotak.forEach(c => { c.checked = dicentang.includes(c.value); }); k.querySelector('summary span').textContent = teks; } };
    }
    const setBarang = daftar => { barang = daftar; terapkan(); };
    const pKelompok = buatPilih('gsPilihKelompok', '', KELOMPOK.map(k => [k, k]), (_, c) => {
        if (!c) return setBarang([]);
        const isi = isiKelompok(c.value), sisa = barang.filter(id => !isi.includes(id));
        setBarang(c.checked ? [...sisa, ...isi] : sisa);
    });
    const pLantai = buatPilih('gsPilihLantai', 'lantai', PILIHAN.map(l => [keNilai(l), namaLantai(l)]), v => setFokus(v.map(dariNilai)));
    const pBarang = buatPilih('gsPilihBarang', 'id_barang', BARANG.map(b => [b.id, b.nama]), v => setBarang(v.map(Number)));
    function isiCentang() {
        const penuh = kelompokPenuh();
        pKelompok.isi(penuh, ringkas(penuh, 'kelompok') || (barang.length ? 'Sebagian barang' : 'Semua kelompok'));
        pLantai.isi(fokus.map(keNilai), namaFokus() || 'Semua lantai');
        pBarang.isi(barang.map(String), namaBarang() || 'Semua barang');
    }
    $('gsClose').addEventListener('click', tutup);
    $('gsSearch').addEventListener('input', e => { q = e.target.value; if (sel) isiPanel(); });
    document.addEventListener('keydown', e => { if (e.key !== 'Escape') return;
        const terbuka = [pKelompok.k, pLantai.k, pBarang.k].find(k => k.open);
        if (terbuka) { terbuka.open = false; terbuka.querySelector('summary').focus(); } else if (sel) tutup();
    });
    legenda();
    isiHalaman();
    isiCentang();
    if (barang.length) gambarUlang();   // grafik mutasi baru punya ukuran setelah kotaknya tampil
})();
</script>
@endsection
