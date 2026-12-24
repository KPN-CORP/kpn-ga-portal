@extends('layouts.app_work_sidebar')

@section('title', 'Statistik Laporan Pekerjaan')
@section('breadcrumb', 'Statistik')

@section('content')
<div id="wrSplit" class="flex gap-4 items-start">
<div class="flex-1 min-w-0">
<div class="w-full py-1 h-full flex flex-col">

    <!-- FILTER -->
    <div class="bg-white rounded-3xl shadow-xl border p-3 md:p-4 mb-3 flex-shrink-0">
        <form method="GET" action="{{ route('work-reports.chart') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[170px]">
                <label class="block text-sm font-bold text-gray-700 mb-1">Jenis Grafik</label>
                <select name="chart_type" class="w-full border-0 bg-gray-100 focus:ring-2 focus:ring-amber-400 px-3 py-2 rounded-lg text-sm">
                    <option value="count" {{ ($chartType ?? 'count') == 'count' ? 'selected' : '' }}>Jumlah Laporan</option>
                    <option value="target" {{ ($chartType ?? 'count') == 'target' ? 'selected' : '' }}>Realisasi vs Target</option>
                </select>
            </div>
            <div class="flex-1 min-w-[130px]">
                <label class="block text-sm font-bold text-gray-700 mb-1">Tampilan</label>
                <select name="view" id="viewSelect" class="w-full border-0 bg-gray-100 focus:ring-2 focus:ring-green-400 px-3 py-2 rounded-lg text-sm">
                    <option value="month" {{ ($view ?? 'month') == 'month' ? 'selected' : '' }}>Per Bulan</option>
                    <option value="year" {{ ($view ?? 'month') == 'year' ? 'selected' : '' }}>Per Tahun</option>
                </select>
            </div>
            <div class="flex-1 min-w-[150px]" id="monthField" style="{{ ($view ?? 'month') == 'year' ? 'display:none' : '' }}">
                <label class="block text-sm font-bold text-gray-700 mb-1">Bulan</label>
                <select name="month" class="w-full border-0 bg-gray-100 focus:ring-2 focus:ring-blue-400 px-3 py-2 rounded-lg text-sm">
                    @foreach($months as $key => $label)
                        <option value="{{ $key }}" {{ $month == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-[130px]" id="yearField" style="{{ ($view ?? 'month') == 'year' ? '' : 'display:none' }}">
                <label class="block text-sm font-bold text-gray-700 mb-1">Tahun</label>
                <select name="year" class="w-full border-0 bg-gray-100 focus:ring-2 focus:ring-blue-400 px-3 py-2 rounded-lg text-sm">
                    @foreach($years ?? [] as $y)
                        <option value="{{ $y }}" {{ ($year ?? null) == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-[150px]">
                <label class="block text-sm font-bold text-gray-700 mb-1">Kategori</label>
                <select name="category_id" class="w-full border-0 bg-gray-100 focus:ring-2 focus:ring-pink-400 px-3 py-2 rounded-lg text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="font-bold shadow transition px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Tampilkan</button>
                <a href="{{ route('work-reports.chart', array_merge(($view ?? 'month') == 'year' ? ['view' => 'year', 'year' => $year] : ['month' => $month], ($chartType ?? 'count') == 'target' ? ['chart_type' => 'target'] : [])) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold px-6 py-2 rounded-2xl transition">Reset</a>
            </div>
        </form>
        <script>
            // Toggle antara filter Bulan / Tahun tanpa reload
            document.getElementById('viewSelect').addEventListener('change', function () {
                const isYear = this.value === 'year';
                document.getElementById('monthField').style.display = isYear ? 'none' : '';
                document.getElementById('yearField').style.display = isYear ? '' : 'none';
            });
        </script>
    </div>

    <!-- CHART CARD - FLEXIBLE GROW -->
    <div class="bg-white rounded-3xl shadow-xl border p-3 md:p-4 flex-1 flex flex-col min-h-0">
        @if(($chartType ?? 'count') === 'target')
            @php
                $tgtTotal = 0; $realTotal = 0; $rows = [];
                foreach ($chartLabels as $i => $label) {
                    $t = $targetData[$i] ?? null; $r = $chartData[$i] ?? 0;
                    if ($categoryId && $categories[$i]->id != $categoryId) continue;
                    // Kategori yang targetnya belum diisi (atau 0) tidak ditampilkan di perbandingan
                    if ($t === null || $t <= 0) continue;
                    // KPI terbalik (mis. Corrective Maintenance): makin sedikit makin baik => target / realisasi
                    $inv = (bool) ($categories[$i]->lower_is_better ?? false);
                    $pct = $inv ? ($r > 0 ? round($t / $r * 100, 1) : 100.0) : round($r / $t * 100, 1);
                    $tgtTotal += $t; $realTotal += $r;
                    $rows[] = ['id' => $categories[$i]->id, 'ci' => $i, 'label' => $label, 'target' => $t, 'real' => $r, 'pct' => $pct, 'inv' => $inv];
                }
                $totalPct = $tgtTotal > 0 ? round($realTotal / $tgtTotal * 100, 1) : null;
                $periodeLabel = ($view ?? 'month') === 'year' ? 'Tahun ' . $year : \Carbon\Carbon::parse($month)->isoFormat('MMMM Y');
            @endphp
            <div class="text-center mb-1 flex-shrink-0">
                <h2 class="text-2xl md:text-3xl font-black text-gray-800">Realisasi vs Target per Kategori</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Klik batang untuk melihat detail laporan di panel kanan &middot; {{ $periodeLabel }}
                    @if(($view ?? 'month') !== 'year') &middot; target bulanan = target tahun {{ $targetYear }} &divide; 12 @endif
                </p>
            </div>

            @if($tgtTotal > 0)
                <!-- FILTER KATEGORI: klik titik untuk sembunyikan/tampilkan, bisa pilih beberapa -->
                <div id="targetLegend" class="flex flex-wrap justify-center gap-2 mb-2 flex-shrink-0"></div>

                <div class="bg-gray-50/80 rounded-2xl p-1 md:p-2 flex-1 min-h-0">
                    <div class="relative w-full h-full" style="min-height: 320px;">
                        <canvas id="targetChart" style="position:absolute;inset:0"></canvas>
                    </div>
                </div>

                <div class="overflow-x-auto mt-3 flex-shrink-0">
                    <h3 class="text-lg font-black text-gray-800 mb-2 px-1">KPI Maintenance &amp; Facility Performance</h3>
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-gray-500 uppercase border-b">
                                <th class="py-1.5 px-3">Kategori</th>
                                <th class="py-1.5 px-3 text-right">Target</th>
                                <th class="py-1.5 px-3 text-right">Realisasi</th>
                                <th class="py-1.5 px-3 text-right">Pencapaian KPI</th>
                                <th class="py-1.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $row)
                                <tr class="border-b last:border-0" data-cid="{{ $row['id'] }}">
                                    <td class="py-1.5 px-3 font-medium text-gray-800">{{ $row['label'] }}</td>
                                    <td class="py-1.5 px-3 text-right">{{ rtrim(rtrim(number_format($row['target'], 1, ',', '.'), '0'), ',') }}</td>
                                    <td class="py-1.5 px-3 text-right">{{ $row['real'] }}</td>
                                    <td class="py-1.5 px-3 text-right font-semibold">{{ rtrim(rtrim(number_format($row['pct'], 1, ',', '.'), '0'), ',') }}%</td>
                                    <td class="py-1.5 px-3">
                                        @if($row['pct'] > 100)
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">{{ $statusLabels['status_over'] ?? '' }}</span>
                                        @elseif($row['pct'] == 100)
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">{{ $statusLabels['status_met'] ?? '' }}</span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">{{ $statusLabels['status_under'] ?? '' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="text-xs text-gray-400 mt-2 px-1">Pencapaian KPI = Realisasi &divide; Target. Untuk kategori bertanda KPI terbalik (mis. Corrective Maintenance) = Target &divide; Realisasi, karena makin sedikit perbaikan makin baik.</p>
                </div>
            @else
                <div class="flex-1 flex items-center justify-center">
                    <div class="text-center">
                        <div class="text-6xl mb-4">🎯</div>
                        <h3 class="text-2xl font-bold text-gray-600">Belum ada target {{ $categoryId ? 'untuk kategori ini pada ' : '' }}tahun {{ $targetYear }}</h3>
                        <p class="text-gray-400">
                            @if(auth()->user() && auth()->user()->canSetWorkTarget())
                                <a href="{{ route('work-reports.targets.index', ['year' => $targetYear]) }}" class="text-blue-600 underline">Isi target sekarang</a>
                            @else
                                Hubungi pengguna yang memiliki akses untuk mengisi target.
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        @else
        <div class="text-center mb-2 flex-shrink-0">
            <h2 class="text-2xl md:text-3xl font-black text-gray-800">Jumlah Laporan per Kategori</h2>
            <p class="text-sm text-gray-500 mt-1">Klik batang untuk melihat detail laporan di panel kanan</p>
        </div>

        @if(count($chartLabels) > 0 && array_sum($chartData) > 0)
            <!-- LEGEND YANG BISA DIKLIK: sembunyikan/tampilkan kategori tertentu -->
            <div id="categoryLegend" class="flex flex-wrap justify-center gap-2 mb-3 flex-shrink-0"></div>

            <div class="bg-gray-50/80 rounded-2xl p-2 md:p-4 flex-1 min-h-0">
                <!-- Container grafik mengisi sisa ruang -->
                <div class="relative w-full h-full" style="min-height: 400px;">
                    <canvas id="categoryChart" style="position:absolute;inset:0"></canvas>
                </div>
            </div>
        @else
            <div class="flex-1 flex items-center justify-center">
                <div class="text-center">
                    <div class="text-6xl mb-4">📉</div>
                    <h3 class="text-2xl font-bold text-gray-600">Belum ada data</h3>
                    <p class="text-gray-400">Coba ubah filter atau tambahkan laporan.</p>
                </div>
            </div>
        @endif
        @endif
    </div>
</div>

</div>{{-- /kolom grafik --}}

{{-- Panel detail (kanan) - ikut membagi halaman, tidak menimpa --}}
<aside id="wrPanel" aria-label="Detail laporan"
       style="display:none;width:460px;flex-shrink:0;position:sticky;top:1rem;max-height:calc(100vh - 2rem)"
       class="bg-white rounded-3xl shadow-xl border border-gray-200 flex-col overflow-hidden">
    <div class="flex items-start justify-between gap-3 px-4 pt-4 pb-3 border-b border-gray-100">
        <div class="min-w-0">
            <h3 id="wrTitle" class="text-base font-bold text-gray-900 truncate"></h3>
            <p id="wrPeriod" class="text-xs text-gray-400 mt-0.5"></p>
        </div>
        <button type="button" id="wrClose" class="w-8 h-8 rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-700 text-xl leading-none" aria-label="Tutup">&times;</button>
    </div>

    {{-- Tampilan daftar --}}
    <div id="wrListView" class="px-4 py-3 space-y-3 overflow-y-auto flex-1 min-h-0">
        <input type="search" id="wrSearch" placeholder="Cari lokasi, deskripsi, tanggal, atau pembuat"
               class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300" aria-label="Cari">
        <div id="wrSummary" class="grid grid-cols-3 gap-2"></div>
        <p class="text-[11px] text-gray-400">Klik baris untuk melihat detail laporan.</p>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] uppercase tracking-wider text-gray-400 text-left">
                    <th class="font-medium pb-2 px-1">Tanggal</th>
                    <th class="font-medium pb-2 px-1">Lokasi</th>
                    <th class="font-medium pb-2 px-1">Deskripsi</th>
                </tr>
            </thead>
            <tbody id="wrBody"></tbody>
        </table>
    </div>
    <div id="wrPager" class="flex items-center justify-between gap-2 px-4 py-3 border-t border-gray-100 text-xs text-gray-500">
        <button type="button" id="wrPrev" class="px-2.5 py-1 rounded-md border border-gray-200 hover:bg-gray-50 disabled:opacity-40">&lsaquo; Sebelumnya</button>
        <span id="wrPageInfo" class="text-center"></span>
        <button type="button" id="wrNext" class="px-2.5 py-1 rounded-md border border-gray-200 hover:bg-gray-50 disabled:opacity-40">Berikutnya &rsaquo;</button>
    </div>

    {{-- Tampilan detail satu laporan --}}
    <div id="wrDetail" class="px-4 py-3 overflow-y-auto flex-1 min-h-0" style="display:none"></div>
</aside>
</div>{{-- /wrSplit --}}
@endsection

@push('styles')
<style>
    /* isi grafik/tabel tidak boleh melebarkan halaman; halaman menyesuaikan lebar sisa */
    #wrSplit { contain: inline-size; }
    @media (max-width: 1023px) {
        /* stretch: tanpa ini kolom ikut melebar mengikuti isinya dan halaman jadi lebar di HP */
        #wrSplit { flex-direction: column; align-items: stretch; }
        #wrSplit > div { width: 100%; }
        #wrPanel { width: 100% !important; position: static !important; max-height: none !important; }
    }
</style>
@endpush

@push('scripts')
<!-- Chart.js & Plugin Datalabels -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

@php
    $periodeLabelJs = ($view ?? 'month') === 'year' ? 'Tahun ' . $year : \Carbon\Carbon::parse($month)->isoFormat('MMMM Y');
@endphp
<script>
// ===== Panel detail di kanan (klik batang grafik) =====
// Koreksi posisi mouse untuk Chart.js: layout memakai html{zoom:.8}, sehingga koordinat
// bawaan Chart.js meleset (kursor di batang B, tooltip & klik malah ke batang A).
window.wrZoomFix = {
    id: 'wrZoomFix',
    beforeEvent: function (chart, args) {
        const e = args.event, n = e && e.native;
        if (!n || typeof n.clientX !== 'number') return;
        const r = chart.canvas.getBoundingClientRect();
        if (!r.width || !r.height) return;
        e.x = (n.clientX - r.left) / r.width * chart.width;
        e.y = (n.clientY - r.top) / r.height * chart.height;
        args.inChartArea = chart.isPointInArea(e);
    }
};

window.WR = (function () {
    const REPORTS = @json($reportRows);
    const PERIOD = @json($periodeLabelJs);
    const PG = 10;
    const $ = id => document.getElementById(id);
    let st = null; // { cid, name, info, q, pg, detail }

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const angka = v => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 });

    function list() {
        const q = st.q.trim().toLowerCase();
        return REPORTS.filter(r => r.cid === st.cid && (!q ||
            [r.tgl_label, r.tgl, r.lokasi, r.desk, r.oleh, r.jam].join(' ').toLowerCase().includes(q)));
    }

    function photo(label, url) {
        return '<div><p class="text-xs text-gray-500 mb-1">' + label + '</p>' + (url
            ? '<a href="' + esc(url) + '" target="_blank" rel="noopener"><img src="' + esc(url) + '" alt="' + label + '" class="w-full h-32 object-cover rounded border border-gray-100"></a>'
            : '<div class="bg-gray-100 h-32 flex items-center justify-center text-gray-400 rounded text-xs">Tidak ada foto</div>') + '</div>';
    }

    function renderDetail() {
        const r = REPORTS.find(x => x.id === st.detail);
        if (!r) { st.detail = null; return render(); }
        const row = (k, v) => '<div class="flex gap-2 text-sm"><span class="w-24 flex-shrink-0 text-gray-400">' + k + '</span><span class="text-gray-800">' + esc(v || '-') + '</span></div>';
        $('wrDetail').innerHTML =
            '<button type="button" id="wrBack" class="text-sm text-blue-600 hover:underline mb-3">&lsaquo; Kembali ke daftar</button>' +
            '<span class="inline-block px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full mb-3">' + esc(r.kategori) + '</span>' +
            '<div class="grid grid-cols-2 gap-2 mb-4">' + photo('Progres', r.foto_progres) + photo('Selesai', r.foto_selesai) + '</div>' +
            '<div class="space-y-1.5">' +
                row('Tanggal', r.tgl_label) + row('Waktu', r.jam) + row('Lantai', r.lantai) + row('Lokasi', r.lok) + row('Dibuat oleh', r.oleh) + row('Dibuat', r.dibuat) +
            '</div>' +
            '<div class="mt-3 pt-3 border-t border-gray-100"><p class="text-xs text-gray-400 mb-1">Keterangan</p><p class="text-sm text-gray-800 whitespace-pre-line">' + esc(r.desk || '-') + '</p></div>' +
            (r.edit ? '<a href="' + esc(r.edit) + '" class="inline-block mt-4 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold">Edit laporan</a>' : '');
        $('wrBack').addEventListener('click', () => { st.detail = null; render(); });
    }

    function render() {
        $('wrTitle').textContent = st.name;
        $('wrPeriod').textContent = 'Periode ' + PERIOD;

        if (st.detail != null) {
            $('wrListView').style.display = 'none';
            $('wrPager').style.display = 'none';
            $('wrDetail').style.display = 'block';
            return renderDetail();
        }
        $('wrDetail').style.display = 'none';
        $('wrListView').style.display = '';
        $('wrPager').style.display = '';

        const all = list();
        const pages = Math.max(1, Math.ceil(all.length / PG));
        st.pg = Math.min(st.pg, pages - 1);
        const rows = all.slice(st.pg * PG, (st.pg + 1) * PG);

        // baris Input Harian (punya "jumlah") dihitung sebesar angkanya, laporan dihitung 1
        const milik = REPORTS.filter(r => r.cid === st.cid);
        const adaAngka = milik.some(r => r.jumlah != null);
        const cards = [[adaAngka ? 'Realisasi' : 'Jumlah Laporan', angka(milik.reduce((a, r) => a + (r.jumlah != null ? r.jumlah : 1), 0))]];
        if (st.info && st.info.target != null) {
            cards.push(['Target', angka(st.info.target)]);
            cards.push(['Pencapaian', st.info.pct + '%']);
        }
        $('wrSummary').innerHTML = cards.map(c =>
            '<div class="rounded-lg bg-gray-50 border border-gray-100 px-3 py-2"><p class="text-[11px] text-gray-400">' + esc(c[0]) +
            '</p><p class="text-base font-bold text-gray-900 mt-0.5">' + esc(c[1]) + '</p></div>').join('');

        $('wrBody').innerHTML = rows.length ? rows.map(r =>
            (r.jumlah != null
                ? '<tr class="border-t border-gray-100 align-top">'
                : '<tr data-id="' + r.id + '" class="border-t border-gray-100 align-top cursor-pointer hover:bg-blue-50 transition">') +
            '<td class="py-2 px-1 whitespace-nowrap text-gray-600">' + esc(r.tgl_label) +
                (r.jam ? '<div class="text-[11px] text-gray-400">' + esc(r.jam) + '</div>' : '') + '</td>' +
            '<td class="py-2 px-1 text-gray-700">' + esc(r.lokasi || '-') + '</td>' +
            '<td class="py-2 px-1 text-gray-700">' + esc(r.desk || '-') +
                '<div class="text-[11px] text-gray-400 mt-0.5">Oleh ' + esc(r.oleh) + '</div></td></tr>').join('')
            : '<tr><td colspan="3" class="py-8 text-center text-gray-400">Tidak ada laporan yang sesuai.</td></tr>';

        $('wrPageInfo').textContent = 'Halaman ' + (st.pg + 1) + ' dari ' + pages +
            (all.length ? ' · ' + (st.pg * PG + 1) + '-' + Math.min(all.length, (st.pg + 1) * PG) + ' dari ' + angka(all.length) : '');
        $('wrPrev').disabled = st.pg === 0;
        $('wrNext').disabled = st.pg >= pages - 1;
    }

    function open(cid, name, info) {
        // klik kategori yang sama lagi = tutup panel
        if (st && st.cid === Number(cid) && $('wrPanel').style.display === 'flex') { close(); return; }
        st = { cid: Number(cid), name: name, info: info || null, q: '', pg: 0, detail: null };
        $('wrSearch').value = '';
        $('wrPanel').style.display = 'flex';
        render();
        resizeCharts();
    }
    function close() { $('wrPanel').style.display = 'none'; st = null; resizeCharts(); }

    // grafik menyesuaikan lebar saat halaman terbagi / kembali penuh
    function resizeCharts() {
        setTimeout(() => {
            ['categoryChart', 'targetChart'].forEach(id => {
                const el = $(id), c = el && window.Chart && Chart.getChart(el);
                if (c) c.resize();
            });
        }, 30);
    }

    document.addEventListener('DOMContentLoaded', function () {
        $('wrClose').addEventListener('click', close);
        $('wrSearch').addEventListener('input', e => { if (st) { st.q = e.target.value; st.pg = 0; render(); } });
        $('wrPrev').addEventListener('click', () => { if (st) { st.pg--; render(); } });
        $('wrNext').addEventListener('click', () => { if (st) { st.pg++; render(); } });
        $('wrBody').addEventListener('click', e => {
            const tr = e.target.closest('tr[data-id]');
            if (tr && st) { st.detail = Number(tr.dataset.id); render(); }
        });
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape' || !st) return;
            if (st.detail != null) { st.detail = null; render(); } else close();
        });
    });

    return { open: open, close: close, current: () => (st ? st.cid : null) };
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;

    // Data ASLI (lengkap) - jangan diubah, dipakai sebagai sumber master
    const allLabels = @json($chartLabels);
    const allData = @json($chartData);
    const allColors = [
        '#3B82F6', '#8B5CF6', '#EC4899', '#F59E0B',
        '#10B981', '#EF4444', '#06B6D4', '#6366F1',
        '#84CC16', '#F97316'
    ];
    // pastikan tiap kategori dapat warna tetap meskipun kategori > 10
    const colors = allLabels.map((_, i) => allColors[i % allColors.length]);

    // index kategori yang sedang disembunyikan
    const hidden = new Set();

    function getVisibleDataset() {
        const labels = [];
        const data = [];
        const bg = [];
        const idx = [];
        allLabels.forEach((label, i) => {
            if (!hidden.has(i)) {
                labels.push(label);
                data.push(allData[i]);
                bg.push(colors[i]);
                idx.push(i);
            }
        });
        return { labels, data, bg, idx };
    }

    const allIds = @json($categoryIds);
    const initial = getVisibleDataset();
    let visibleIdx = initial.idx; // posisi batang -> index kategori asli (berubah saat legend disembunyikan)

    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: initial.labels,
            datasets: [{
                label: 'Jumlah Laporan',
                data: initial.data,
                backgroundColor: initial.bg,
                borderRadius: 8,
                borderSkipped: false,
                barPercentage: 0.6,
                categoryPercentage: 0.7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (e, els) => {
                if (!els.length) return;
                const i = visibleIdx[els[0].index];
                WR.open(allIds[i], allLabels[i], null);
            },
            onHover: (e, els) => { if (e.native && e.native.target) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            interaction: { mode: 'index', intersect: false },
            layout: {
                padding: {
                    top: 50,
                    bottom: 20,
                    left: 20,
                    right: 20
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: { enabled: true },
                datalabels: {
                    color: '#1F2937',
                    anchor: 'end',
                    align: 'end',
                    offset: 4,
                    font: {
                        weight: 'bold',
                        size: 14
                    },
                    formatter: function(value, ctx) {
                        // Persentase dihitung dari total bar yang sedang tampil saja
                        const visibleTotal = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                        let persen = visibleTotal > 0 ? ((value / visibleTotal) * 100).toFixed(1) : 0;
                        return value + ' (' + persen + '%)';
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#374151',
                        font: { size: 12, weight: 'bold' },
                        padding: 8
                    }
                },
                y: {
                    beginAtZero: true,
                    grace: '35%',
                    grid: {
                        color: 'rgba(0,0,0,0.06)',
                        drawBorder: false
                    },
                    ticks: {
                        stepSize: 2, // garis & angka sumbu Y hanya kelipatan 2 (0, 2, 4, ...)
                        color: '#6B7280',
                        font: { size: 11 }
                    }
                }
            }
        },
        plugins: [wrZoomFix, ChartDataLabels]
    });

    // Klik pada label kategori (sumbu X) juga membuka panel detail
    ctx.addEventListener('click', function (ev) {
        const area = chart.chartArea, xs = chart.scales.x;
        const r = ctx.getBoundingClientRect();
        const x = (ev.clientX - r.left) * chart.width / r.width, y = (ev.clientY - r.top) * chart.height / r.height;
        if (y <= area.bottom || x < area.left || x > area.right) return;
        const pos = Math.round(xs.getValueForPixel(x));
        if (pos < 0 || pos >= visibleIdx.length) return;
        const i = visibleIdx[pos];
        WR.open(allIds[i], allLabels[i], null);
    });
    ctx.style.cursor = 'pointer';

    // ===== LEGEND YANG BISA DIKLIK =====
    // Klik salah satu chip untuk menghapus/menampilkan kembali kategori itu
    // dari grafik, supaya bar yang tersisa otomatis merapat dan label
    // kategori yang disembunyikan ikut hilang.
    const legendEl = document.getElementById('categoryLegend');
    if (legendEl) {
        allLabels.forEach((label, i) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.dataset.index = i;
            chip.title = label; // nama muncul saat kursor diarahkan (hover)

            const dot = document.createElement('span');
            dot.className = 'w-5 h-5 rounded-full flex-shrink-0';
            dot.style.backgroundColor = colors[i];

            chip.appendChild(dot);
            legendEl.appendChild(chip);

            function refreshChipStyle() {
                const visible = !hidden.has(i);
                chip.className = 'flex items-center justify-center w-8 h-8 rounded-full border-2 transition select-none ' +
                    (visible
                        ? 'border-white shadow'
                        : 'border-gray-200 opacity-30');
            }

            chip.addEventListener('click', () => {
                if (hidden.has(i)) {
                    hidden.delete(i);
                } else {
                    hidden.add(i);
                }

                const updated = getVisibleDataset();
                visibleIdx = updated.idx;
                chart.data.labels = updated.labels;
                chart.data.datasets[0].data = updated.data;
                chart.data.datasets[0].backgroundColor = updated.bg;
                chart.update();

                refreshChipStyle();
            });

            refreshChipStyle();
        });
    }
});
</script>
@if(($chartType ?? 'count') === 'target')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('targetChart');
    if (!el) return;

    const allRows = @json($rows ?? []);
    const hidden = new Set();       // id kategori yang disembunyikan
    let rows = allRows.slice();     // baris yang sedang tampil (urutan = posisi batang)

    const realColor = p => (p !== null && p >= 100) ? '#10B981' : '#3B82F6';

    const chart = new Chart(el, {
        type: 'bar',
        data: {
            labels: rows.map(r => r.label),
            datasets: [
                {
                    label: 'Target',
                    data: rows.map(r => r.target),
                    backgroundColor: '#D1D5DB',
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.8,
                    categoryPercentage: 0.7,
                    datalabels: { color: '#6B7280' }
                },
                {
                    label: 'Realisasi',
                    data: rows.map(r => r.real),
                    backgroundColor: rows.map(r => realColor(r.pct)),
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.8,
                    categoryPercentage: 0.7,
                    datalabels: {
                        color: '#1F2937',
                        formatter: function (value, ctx) {
                            const r = rows[ctx.dataIndex];
                            return (!r || r.pct === null) ? value : value + ' (' + r.pct + '%)';
                        }
                    }
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (e, els) => {
                if (!els.length) return;
                const r = rows[els[0].index];
                if (r) WR.open(r.id, r.label, { target: r.target, pct: r.pct });
            },
            onHover: (e, els) => { if (e.native && e.native.target) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 40, bottom: 10, left: 10, right: 10 } },
            plugins: {
                legend: { display: true, position: 'top' },
                tooltip: { enabled: true },
                datalabels: {
                    anchor: 'end',
                    align: 'end',
                    offset: 2,
                    font: { weight: 'bold', size: 12 },
                    formatter: function (value) { return value === null ? '' : value; }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#374151', font: { size: 12, weight: 'bold' } } },
                y: { beginAtZero: true, grace: '25%', grid: { color: 'rgba(0,0,0,0.06)' }, ticks: { color: '#6B7280', precision: 0 } }
            }
        },
        plugins: [wrZoomFix, ChartDataLabels]
    });

    // Terapkan kategori yang dipilih ke grafik + tabel
    function apply() {
        rows = allRows.filter(r => !hidden.has(r.id));
        chart.data.labels = rows.map(r => r.label);
        chart.data.datasets[0].data = rows.map(r => r.target);
        chart.data.datasets[1].data = rows.map(r => r.real);
        chart.data.datasets[1].backgroundColor = rows.map(r => realColor(r.pct));
        chart.update();
        document.querySelectorAll('tr[data-cid]').forEach(tr => {
            tr.style.display = hidden.has(Number(tr.dataset.cid)) ? 'none' : '';
        });
        // panel detail ikut ditutup bila kategorinya disembunyikan
        if (window.WR && WR.current && hidden.has(WR.current())) WR.close();
    }

    // ===== FILTER KATEGORI: titik warna (sama dengan grafik jumlah), bisa pilih beberapa =====
    const palette = ['#3B82F6', '#8B5CF6', '#EC4899', '#F59E0B', '#10B981', '#EF4444', '#06B6D4', '#6366F1', '#84CC16', '#F97316'];
    const legendEl = document.getElementById('targetLegend');
    function styleChip(chip, id) {
        const on = !hidden.has(id);
        chip.className = 'flex items-center justify-center w-8 h-8 rounded-full border-2 transition select-none ' +
            (on ? 'border-white shadow' : 'border-gray-200 opacity-30');
        chip.setAttribute('aria-pressed', on ? 'true' : 'false');
    }
    if (legendEl) {
        allRows.forEach(r => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.title = r.label; // nama muncul saat kursor diarahkan (hover)
            chip.setAttribute('aria-label', r.label);

            const dot = document.createElement('span');
            dot.className = 'w-5 h-5 rounded-full flex-shrink-0';
            dot.style.backgroundColor = palette[(r.ci || 0) % palette.length];
            chip.appendChild(dot);

            chip.addEventListener('click', () => {
                if (hidden.has(r.id)) hidden.delete(r.id); else hidden.add(r.id);
                styleChip(chip, r.id);
                apply();
            });
            styleChip(chip, r.id);
            legendEl.appendChild(chip);
        });
    }

    // Klik label kategori (sumbu X) juga membuka panel detail
    el.addEventListener('click', function (ev) {
        const area = chart.chartArea, xs = chart.scales.x;
        const rc = el.getBoundingClientRect();
        const x = (ev.clientX - rc.left) * chart.width / rc.width, y = (ev.clientY - rc.top) * chart.height / rc.height;
        if (y <= area.bottom || x < area.left || x > area.right) return;
        const pos = Math.round(xs.getValueForPixel(x));
        const r = rows[pos];
        if (r) WR.open(r.id, r.label, { target: r.target, pct: r.pct });
    });
});
</script>
@endif