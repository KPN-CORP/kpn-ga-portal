@extends('layouts.app_supplies_sidebar')
@section('title', 'Grafik Supplies')

@section('content')
@php $angka = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ','); @endphp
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
            <label for="gsLantai" class="text-sm text-gray-600">Lantai</label>
            <select id="gsLantai" name="lantai" class="border rounded-lg px-3 py-2 text-sm"></select>
            <label for="id_barang" class="text-sm text-gray-600">Barang</label>
            <select id="id_barang" name="id_barang" onchange="this.form.submit()" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach($barang as $b)
                <option value="{{ $b->id }}" {{ $barangDipilih?->id === $b->id ? 'selected' : '' }}>{{ $b->nama_barang }} {{ $b->kode_barang }}</option>
                @endforeach
            </select>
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
                <p class="text-xs text-gray-500 mt-4 mb-2">Pilih lantai untuk fokus. Klik titik bulan di grafik untuk melihat detailnya.</p>
                <div id="gsLegend" class="gs-kartu"></div>
            </div>
            {{-- 2. LANTAI --}}
            <div class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900">Permintaan per lantai</h3>
                <p class="text-xs text-gray-500 mb-3">Klik batang untuk fokus ke satu lantai dan melihat barang yang dipakai. Lantai diambil dari pilihan di form, lalu catatan, lalu posisi pemohon.@if($tanpaLantai) {{ $angka($tanpaLantai) }} dari {{ $angka($baris->count()) }} permintaan belum diketahui lantainya dan tidak masuk grafik ini.@endif</p>
                <div class="relative" style="height: 280px;"><canvas id="gLantai" role="img" aria-label="Permintaan per lantai"></canvas></div>
            </div>
            {{-- 3. PEMAKAIAN BARANG PER LANTAI --}}
            <div id="gsKotakPakai" class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900">Pemakaian barang<span data-fokus></span></h3>
                <p class="text-xs text-gray-500 mb-3">Jumlah barang yang disetujui di tahun {{ $tahun }}, sesuai satuan masing-masing.</p>
                <div id="gsPakai" class="overflow-x-auto"></div>
            </div>
            @if($barangDipilih)
            <div class="bg-white border rounded-xl p-4">
                <h3 class="text-base font-semibold text-gray-900 mb-3">Barang masuk dan keluar per bulan, semua lantai ({{ $barangDipilih->satuan ?? '-' }})</h3>
                <div class="relative" style="height: 280px;"><canvas id="gMutasi" role="img" aria-label="Barang masuk dan keluar per bulan"></canvas></div>
            </div>
            @endif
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
    const BARIS  = {{ Js::from($baris) }};
    const MUTASI = {{ Js::from($mutasiBulan) }};
    const SATUAN = {{ Js::from($barangDipilih?->satuan ?? '') }};
    const TAHUN  = {{ $tahun }};
    const LALU   = {{ Js::from($tahunLalu) }};      // permintaan tahun sebelumnya per lantai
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
    const LANTAI = [...new Set(BARIS.map(b => b.lantai))].sort((a, b) => a === null ? 1 : b === null ? -1 : urut(a) - urut(b));
    // Fokus lantai berlaku untuk seluruh halaman dan bertahan sampai pengguna memilih "Semua lantai".
    // SEMUA = tanpa fokus, null = lantai belum diketahui
    const SEMUA = undefined;
    const dariNilai = v => v === '' ? SEMUA : v === '-' ? null : v;
    const keNilai = l => l === SEMUA ? '' : l === null ? '-' : l;
    let fokus = dariNilai({{ Js::from($fokusLantai) }});
    const PILIHAN = [...new Set([...URUTAN, ...LANTAI.filter(l => l !== null)])].concat([null]);
    if (fokus !== SEMUA && !PILIHAN.includes(fokus)) fokus = SEMUA;
    const tampil = () => fokus === SEMUA ? BARIS : BARIS.filter(b => b.lantai === fokus);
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
                const kunci = BULAN.map((_, i) => i), nilai = perBulan(fokus), lalu = lalunya(fokus), w = fokus === SEMUA ? BIRU : warna(fokus);
                const awal = nilai.findIndex(n => n > 0), akhir = JALAN === null ? 11 : JALAN;
                // Bulan sebelum data pertama dan bulan yang belum datang dikosongkan, bukan digambar nol
                const data = nilai.map((n, m) => awal < 0 || m < awal || m > akhir ? null : n);
                const dipilih = m => sel && sel.grafik === 'gBulan' && sel.kunci === m;
                const ds = [{
                    label: String(TAHUN), data, borderColor: w, borderWidth: 3, tension: .38, cubicInterpolationMode: 'monotone', fill: true,
                    backgroundColor: c => {
                        const a = c.chart.chartArea;
                        if (!a) return w + '22';
                        const g = c.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);
                        g.addColorStop(0, w + '55'); g.addColorStop(1, w + '00');
                        return g;
                    },
                    segment: { borderDash: c => JALAN !== null && c.p1DataIndex === JALAN ? [6, 5] : undefined },   // bulan berjalan belum selesai
                    pointRadius: kunci.map(m => dipilih(m) ? 8 : 5), pointHoverRadius: 8, pointBorderWidth: 3, pointHoverBorderWidth: 3,
                    pointBackgroundColor: kunci.map(m => dipilih(m) ? w : '#fff'), pointBorderColor: w, pointHoverBackgroundColor: w, pointHoverBorderColor: '#fff',
                    datalabels: { ...labelNilai, align: 'top', offset: 8 }
                }];
                if (lalu.some(n => n > 0)) ds.push({ label: String(TAHUN - 1), data: lalu.map(n => n || null), borderColor: '#94a3b8', borderWidth: 2, borderDash: [4, 4], tension: .38, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 4, pointBackgroundColor: '#94a3b8', fill: false });
                return { kunci, labels: LABEL_BULAN, datasets: ds };
            },
            tipe: 'line',
            judul: k => BULAN[k] + ' ' + TAHUN, cocok: k => b => b.bulan === k,
            tooltip: {
                title: c => BULAN[c[0].dataIndex] + (c[0].dataIndex === JALAN ? ' (berjalan)' : ''),
                label: c => ' ' + c.dataset.label + ': ' + angka(c.parsed.y) + ' permintaan',
                afterBody: c => fokus !== SEMUA ? [] : [''].concat(LANTAI.map(l => [l, perBulan(l)[c[0].dataIndex]]).filter(x => x[1]).sort((a, b) => b[1] - a[1]).map(x => namaLantai(x[0]) + ': ' + angka(x[1])))
            }
        },
        gLantai: {
            isi() {
                const kunci = LANTAI.filter(l => l !== null);   // semua lantai tetap tampil supaya mudah pindah fokus
                return { kunci, labels: kunci.map(namaLantai), datasets: [{ label: 'Permintaan', data: kunci.map(l => BARIS.filter(b => b.lantai === l).length),
                    backgroundColor: kunci.map(l => fokus === SEMUA || fokus === l ? warna(l) : warna(l) + '55'), borderRadius: 4, maxBarThickness: 48, datalabels: { ...labelNilai, align: 'top' } }] };
            },
            judul: () => 'Tahun ' + TAHUN, cocok: () => () => true   // lantainya sudah disaring oleh fokus
        },
        gMutasi: {
            isi: () => ({ kunci: [], labels: LABEL_BULAN, datasets: [['Masuk', 'masuk', BIRU], ['Keluar', 'keluar', ORANYE]].map(([label, k, w]) =>
                ({ label: label + (SATUAN ? ' (' + SATUAN + ')' : ''), data: MUTASI.map(m => m[k]), backgroundColor: w, borderRadius: 4, maxBarThickness: 28 })) }),
            legenda: true
        }
    };

    const HITUNG = new Map();   // permintaan per bulan tiap lantai, dihitung sekali
    function perBulan(l) {
        if (!HITUNG.has(l)) HITUNG.set(l, BULAN.map((_, m) => BARIS.filter(b => b.bulan === m && (l === SEMUA || b.lantai === l)).length));
        return HITUNG.get(l);
    }
    function lalunya(l) {
        if (l !== SEMUA) return LALU[l === null ? '-' : l] || Array(12).fill(0);
        return Object.values(LALU).reduce((a, x) => a.map((n, i) => n + x[i]), Array(12).fill(0));
    }
    /** Perubahan dua bulan terakhir yang sudah selesai (Januari dibandingkan dengan Desember tahun sebelumnya). */
    function perubahan(l) {
        const m = JALAN === null ? 11 : JALAN - 1;
        if (m < 0) return null;
        const kini = perBulan(l)[m], dulu = m > 0 ? perBulan(l)[m - 1] : lalunya(l)[11];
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
                onClick: (e, els) => { if (g.cocok && els.length && els[0].datasetIndex === 0) buka(id, g.kunci[els[0].index]); },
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
        $('gsKotakPakai').style.display = sel && fokus !== SEMUA ? 'none' : '';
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
        $('gsTitle').textContent = (fokus === SEMUA ? '' : namaLantai(fokus) + ' · ') + sel.judul;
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
        document.querySelectorAll('[data-fokus]').forEach(e => { e.textContent = fokus === SEMUA ? '' : ' - ' + namaLantai(fokus); });
        $('gsLantai').value = keNilai(fokus);

        // Kepala grafik bulanan
        const d = perubahan(fokus), adaLalu = lalunya(fokus).some(n => n > 0);
        const w = fokus === SEMUA ? BIRU : warna(fokus);
        $('gsBesar').textContent = angka(rows.length);
        $('gsKet').textContent = 'permintaan di tahun ' + TAHUN;
        $('gsDelta').style.display = d ? '' : 'none';
        if (d) $('gsDelta').innerHTML = '<i class="fas fa-arrow-' + (d.persen > 0 ? 'up' : d.persen < 0 ? 'down' : 'right') + '" aria-hidden="true"></i>' + d.bulan + ' ' + arah(d.persen) + ' dari ' + d.sebelum;
        const garis = (teks, gaya) => '<span class="inline-flex items-center gap-2"><span style="width:22px;border-top:' + gaya + '"></span>' + teks + '</span>';
        $('gsGaris').innerHTML = garis(TAHUN, '3px solid ' + w) + (JALAN !== null && JALAN > 0 ? garis(BULAN[JALAN] + ' masih berjalan', '3px dashed ' + w) : '') + (adaLalu ? garis(TAHUN - 1, '2px dashed #94a3b8') : '');


        const kolom = fokus === SEMUA ? LANTAI : [fokus], pakai = rekapPakai(rows);
        $('gsPakai').innerHTML = pakai.length ? '<table class="w-full text-sm"><thead class="bg-gray-50"><tr><th class="px-3 py-2 text-left">Barang</th><th class="px-3 py-2 text-left">Satuan</th>' +
            kolom.map(l => '<th class="px-3 py-2 text-right whitespace-nowrap">' + esc(namaLantai(l)) + '</th>').join('') + (kolom.length > 1 ? '<th class="px-3 py-2 text-right">Total</th>' : '') + '</tr></thead><tbody class="divide-y">' +
            pakai.map(x => '<tr><td class="px-3 py-2">' + esc(x.barang) + '</td><td class="px-3 py-2 text-gray-500">' + esc(x.satuan) + '</td>' +
                kolom.map(l => '<td class="px-3 py-2 text-right">' + (x.lantai.has(l) ? angka(x.lantai.get(l)) : '<span class="text-gray-400">-</span>') + '</td>').join('') +
                (kolom.length > 1 ? '<td class="px-3 py-2 text-right font-semibold">' + angka(x.jumlah) + '</td>' : '') + '</tr>').join('') + '</tbody></table>'
            : '<p class="py-6 text-center text-sm text-gray-500">Belum ada pemakaian barang.</p>';
    }

    function setFokus(l) {
        fokus = l;
        // Panel "per lantai" tidak punya arti tanpa fokus; panel bulan/barang/pemohon tetap terbuka mengikuti lantai baru
        if (sel && sel.grafik === 'gLantai' && fokus === SEMUA) { sel = null; $('gsPanel').style.display = 'none'; }
        const url = new URL(location.href);
        fokus === SEMUA ? url.searchParams.delete('lantai') : url.searchParams.set('lantai', keNilai(fokus));
        try { history.replaceState(null, '', url); } catch (e) { /* alamat saja */ }
        legenda(); isiHalaman();
        if (sel) isiPanel();
        gambarUlang();
    }

    function buka(grafik, kunci) {
        if (grafik === 'gLantai' && fokus !== kunci) { sel = null; setFokus(kunci); }
        if (sel && sel.grafik === grafik && sel.kunci === kunci) { tutup(); return; }   // klik lagi = tutup
        sel = { grafik, kunci, judul: GRAFIK[grafik].judul(kunci), cocok: GRAFIK[grafik].cocok(kunci) };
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
        const kartu = (l, nama) => '<button type="button" class="gs-lantai" data-l="' + esc(keNilai(l)) + '" aria-pressed="' + (fokus === l) + '" style="--w:' + (l === SEMUA ? BIRU : warna(l)) + '">' +
            '<span class="text-xs text-gray-500">' + esc(nama) + '</span><span class="block text-lg font-semibold text-gray-900">' + angka(perBulan(l).reduce((a, b) => a + b, 0)) + '</span>' + trenKecil(l) + '</button>';
        $('gsLegend').innerHTML = LANTAI.length ? kartu(SEMUA, 'Semua lantai') + LANTAI.map(l => kartu(l, namaLantai(l))).join('') : '';
    }
    $('gsLegend').addEventListener('click', e => {
        const b = e.target.closest('button[data-l]');
        if (b) setFokus(dariNilai(b.dataset.l));
    });
    $('gsLantai').innerHTML = '<option value="">Semua lantai</option>' + PILIHAN.map(l => '<option value="' + esc(keNilai(l)) + '">' + esc(namaLantai(l)) + '</option>').join('');
    $('gsLantai').addEventListener('change', e => setFokus(dariNilai(e.target.value)));
    $('gsClose').addEventListener('click', tutup);
    $('gsSearch').addEventListener('input', e => { q = e.target.value; if (sel) isiPanel(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && sel) tutup(); });
    legenda();
    isiHalaman();
})();
</script>
@endsection
