@extends('layouts.founddesk_sidebar')

@section('title', 'Dashboard Founddesk')

@push('styles')
@include('founddesk.founddesk_styles')
<style>
#fdSplit{display:flex;gap:16px;align-items:flex-start}
#fdMain{flex:1;min-width:0}
#fdPanel{display:none;width:420px;flex-shrink:0;position:sticky;top:12px;max-height:calc(100vh - 32px);overflow:hidden;
         background:var(--sf);border:1px solid var(--ln);border-radius:16px;flex-direction:column;gap:0}
#fdPanel.open{display:flex}
@media(max-width:1023px){#fdSplit{flex-direction:column}#fdMain{width:100%}#fdPanel{width:100%;position:static;max-height:none}}
.fd-card{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:16px}
.fd-card h2{margin:0 0 2px;font-size:16px;font-weight:700}
.fd-card .sub{margin:0 0 12px;font-size:12.5px;color:var(--mut)}
.fd-chartbox{position:relative;width:100%;height:360px}
.fd-sel{min-height:40px;border:1px solid var(--ln);border-radius:12px;padding:0 12px;background:var(--sf);max-width:100%}
.fd-fbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.fd-leg{display:flex;gap:8px;flex-wrap:wrap}
.fd-lchip{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--ln);background:var(--sf);border-radius:99px;padding:6px 14px;font-size:12.5px;font-weight:600;cursor:pointer}
.fd-lchip i{width:10px;height:10px;border-radius:3px;display:inline-block}
.fd-lchip.off{opacity:.4;text-decoration:line-through}
.pn-hd{display:flex;gap:10px;align-items:flex-start;justify-content:space-between;padding:14px 16px;border-bottom:1px solid var(--ln)}
.pn-hd h3{margin:0;font-size:16px;font-weight:700}.pn-hd p{margin:2px 0 0;font-size:12.5px;color:var(--mut)}
.pn-x{border:0;background:none;font-size:24px;line-height:1;color:var(--mut);cursor:pointer;width:32px;height:32px;border-radius:8px}.pn-x:hover{background:var(--ph)}
.pn-body{padding:12px 16px;overflow-y:auto;flex:1;min-height:0;display:flex;flex-direction:column;gap:12px}
.pn-tabs{display:flex;background:var(--ph);border-radius:12px;padding:3px;gap:2px}
.pn-tabs button{flex:1;border:0;background:none;border-radius:9px;padding:8px 10px;font-size:13px;font-weight:500;color:var(--mut);cursor:pointer}
.pn-tabs button.on{background:var(--sf);color:var(--ink);font-weight:600}
.pn-sum{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.pn-sum div{background:var(--ph);border-radius:10px;padding:8px 10px}.pn-sum span{display:block;font-size:11.5px;color:var(--mut)}.pn-sum b{font-size:15px}
.pn-in{width:100%;min-height:40px;border:1px solid var(--ln);border-radius:10px;padding:0 12px;background:var(--sf)}
.pn-row{display:block;text-decoration:none;color:inherit;border-top:1px solid var(--ln);padding:10px 2px}
.pn-row:first-child{border-top:0}.pn-row:hover{background:var(--ph)}
.pn-row b{display:block;font-size:14px}.pn-row small{display:block;font-size:12.5px;color:var(--mut)}
.pn-row .d{float:right;font-size:12px;color:var(--mut);margin-left:8px}
.pn-pg{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 16px;border-top:1px solid var(--ln);font-size:12.5px;color:var(--mut)}
.pn-pg button{border:1px solid var(--ln);background:var(--sf);border-radius:8px;padding:5px 10px;cursor:pointer}.pn-pg button:disabled{opacity:.4;cursor:default}
</style>
@endpush

@section('content')
<div id="fdSplit">
<div id="fdMain" class="fd">
    <div class="fd-hd">
        <h1>Dashboard</h1>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route('founddesk.dashboard') }}" class="fd-fbar fd-noprint" id="fdFilter">
        <select name="tahun" class="fd-sel" aria-label="Tahun">
            @foreach($pilihanTahun as $y)
                <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
            @endforeach
        </select>
        <select name="category_id" class="fd-sel" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="location_id" class="fd-sel" aria-label="Lokasi">
            <option value="">Semua lokasi</option>
            @foreach($locations as $l)
                <option value="{{ $l->id }}" @selected((string) request('location_id') === (string) $l->id)>{{ $l->name }}</option>
            @endforeach
        </select>
        @if(request()->filled('category_id') || request()->filled('location_id') || $tahun !== $tahunIni)
            <a class="fd-btn gh" href="{{ route('founddesk.dashboard') }}">Reset</a>
        @endif
    </form>

    {{-- RINGKASAN --}}
    <div class="fd-strip">
        <div>
            <span>Serah terima {{ $tahun }}</span>
            <b>{{ number_format($totalSerahTahun, 0, ',', '.') }}</b>
        </div>
        <div>
            <span>Serah terima bulan ini</span>
            <b>{{ number_format($serahBulanIni, 0, ',', '.') }}</b>
        </div>
        <div>
            <span>Masih tersedia (saat ini)</span>
            <b>{{ number_format($tersediaSekarang, 0, ',', '.') }}</b>
        </div>
    </div>

    {{-- GRAFIK BULANAN --}}
    <div class="fd-card">
        <h2>Per bulan, {{ $tahun }}</h2>
        <p class="sub">Klik batang atau nama bulan untuk melihat daftar barangnya. Klik label di bawah untuk menampilkan/menyembunyikan.</p>
        <div class="fd-leg" style="margin-bottom:10px" id="fdLegend">
            <button type="button" class="fd-lchip" data-ds="0"><i style="background:#3A4BA0"></i>Serah terima</button>
            <button type="button" class="fd-lchip" data-ds="1"><i style="background:#0B6B57"></i>Masih tersedia</button>
        </div>
        @if(count($rows) > 0)
            <div class="fd-chartbox"><canvas id="fdChartBulanan" style="position:absolute;inset:0"></canvas></div>
        @else
            <div class="fd-empty">Belum ada data serah terima maupun barang tersedia di {{ $tahun }} untuk filter ini.</div>
        @endif
    </div>
</div>

{{-- PANEL DETAIL (kanan) --}}
<aside id="fdPanel" class="fd" aria-label="Detail barang">
    <div class="pn-hd">
        <div><h3 id="pnTitle"></h3><p id="pnSub"></p></div>
        <button type="button" class="pn-x" id="pnClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="pn-body">
        <div class="pn-tabs" role="tablist">
            <button type="button" id="pnTabSerah" data-s="serah">Serah terima</button>
            <button type="button" id="pnTabSedia" data-s="sedia">Masih tersedia</button>
        </div>
        <div class="pn-sum" id="pnSum"></div>
        <input type="search" class="pn-in" id="pnSearch" placeholder="Cari barang, kode, kategori, lokasi, penerima" aria-label="Cari">
        <div id="pnList"></div>
    </div>
    <div class="pn-pg">
        <button type="button" id="pnPrev">&lsaquo; Sebelumnya</button>
        <span id="pnInfo"></span>
        <button type="button" id="pnNext">Berikutnya &rsaquo;</button>
    </div>
</aside>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Filter: kirim otomatis saat dropdown diganti
    document.querySelectorAll('#fdFilter select').forEach(s => s.addEventListener('change', () => s.form.submit()));

    const canvas = document.getElementById('fdChartBulanan');
    if (!canvas || !window.Chart) return;

    const ROWS  = @json($rows);
    const TAHUN = @json($tahun);
    const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const C_SERAH = '#3A4BA0', C_SEDIA = '#0B6B57';
    const PG = 10;
    const $ = id => document.getElementById(id);
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const tgl = s => { const p = s.split('-'); return p[2] + ' ' + BULAN[+p[1]-1].slice(0,3) + ' ' + p[0]; };

    // ===== Panel detail =====
    const st = { m: null, s: 'serah', q: '', pg: 0 };

    function rowsNow() {
        const q = st.q.trim().toLowerCase();
        return ROWS.filter(r => r.m === st.m && r.s === st.s && (!q ||
            [r.nama, r.kode, r.kat, r.lok, r.penerima, r.no, tgl(r.tgl)].join(' ').toLowerCase().includes(q)));
    }

    function render() {
        const all = ROWS.filter(r => r.m === st.m && r.s === st.s);
        const list = rowsNow();
        const pages = Math.max(1, Math.ceil(list.length / PG));
        st.pg = Math.min(Math.max(st.pg, 0), pages - 1);

        $('pnTitle').textContent = BULAN[st.m - 1] + ' ' + TAHUN;
        $('pnSub').textContent = st.s === 'serah' ? 'Barang yang diserahterimakan' : 'Barang yang masih tersedia (ditemukan bulan ini)';
        $('pnTabSerah').classList.toggle('on', st.s === 'serah');
        $('pnTabSedia').classList.toggle('on', st.s === 'sedia');

        // ringkasan: jumlah + kategori terbanyak
        const cnt = {};
        all.forEach(r => cnt[r.kat] = (cnt[r.kat] || 0) + 1);
        const top = Object.entries(cnt).sort((a, b) => b[1] - a[1])[0];
        $('pnSum').innerHTML = '<div><span>Jumlah</span><b>' + all.length + '</b></div>' +
            '<div><span>Kategori terbanyak</span><b>' + (top ? esc(top[0]) + ' (' + top[1] + ')' : '-') + '</b></div>';

        const slice = list.slice(st.pg * PG, st.pg * PG + PG);
        $('pnList').innerHTML = slice.length ? slice.map(r =>
            '<a class="pn-row" href="' + esc(r.url) + '">' +
              '<span class="d">' + esc(tgl(r.tgl)) + '</span>' +
              '<b>' + esc(r.nama) + '</b>' +
              '<small>' + esc(r.kode) + ' &middot; ' + esc(r.kat) + ' &middot; ' + esc(r.lok) + '</small>' +
              (r.penerima ? '<small>Penerima: ' + esc(r.penerima) + (r.no ? ' &middot; ' + esc(r.no) : '') + '</small>' : '') +
            '</a>').join('')
            : '<div class="fd-empty">Tidak ada data.</div>';

        $('pnInfo').textContent = list.length ? ('Hal. ' + (st.pg + 1) + ' / ' + pages + ' (' + list.length + ')') : '';
        $('pnPrev').disabled = st.pg <= 0;
        $('pnNext').disabled = st.pg >= pages - 1;
    }

    function openPanel(month, series) {
        st.m = month; if (series) st.s = series; st.q = ''; st.pg = 0;
        $('pnSearch').value = '';
        $('fdPanel').classList.add('open');
        render();
    }
    $('pnClose').addEventListener('click', () => $('fdPanel').classList.remove('open'));
    $('pnPrev').addEventListener('click', () => { st.pg--; render(); });
    $('pnNext').addEventListener('click', () => { st.pg++; render(); });
    $('pnSearch').addEventListener('input', e => { st.q = e.target.value; st.pg = 0; render(); });
    document.querySelectorAll('.pn-tabs button').forEach(b => b.addEventListener('click', () => { st.s = b.dataset.s; st.pg = 0; render(); }));

    // ===== Grafik =====
    // layout memakai html{zoom:.8}: koordinat mouse Chart.js dikoreksi supaya tooltip & klik tepat di batang yang dituju
    const zoomFix = {
        id: 'fdZoomFix',
        beforeEvent(chart, args) {
            const e = args.event, n = e && e.native;
            if (!n || typeof n.clientX !== 'number') return;
            const r = chart.canvas.getBoundingClientRect();
            if (!r.width || !r.height) return;
            e.x = (n.clientX - r.left) / r.width * chart.width;
            e.y = (n.clientY - r.top) / r.height * chart.height;
            args.inChartArea = chart.isPointInArea(e);
        }
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [
                { label: 'Serah terima',   data: @json($serahBulanan),    backgroundColor: C_SERAH, borderRadius: 6, borderSkipped: false },
                { label: 'Masih tersedia', data: @json($tersediaBulanan), backgroundColor: C_SEDIA, borderRadius: 6, borderSkipped: false }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            layout: { padding: { top: 24, left: 8, right: 8 } },
            onClick: (e, els) => {
                if (!els.length) return;
                openPanel(els[0].index + 1, els[0].datasetIndex === 0 ? 'serah' : 'sedia');
            },
            onHover: (e, els) => { if (e.native && e.native.target) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: c => BULAN[c[0].dataIndex] + ' ' + TAHUN,
                        label: c => ' ' + c.dataset.label + ': ' + c.parsed.y
                    }
                },
                datalabels: {
                    anchor: 'end', align: 'end', offset: 1, color: '#1F2937',
                    font: { weight: 'bold', size: 11 },
                    display: c => c.dataset.data[c.dataIndex] > 0
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#374151', font: { weight: 'bold' } } },
                y: { beginAtZero: true, grace: '15%', ticks: { precision: 0, color: '#6B7280' }, grid: { color: 'rgba(0,0,0,0.06)' } }
            }
        },
        plugins: [zoomFix, ChartDataLabels]
    });

    // Klik pada nama bulan (sumbu X) juga membuka panel
    canvas.addEventListener('click', function (ev) {
        const area = chart.chartArea, xs = chart.scales.x;
        const r = canvas.getBoundingClientRect();
        const x = (ev.clientX - r.left) * chart.width / r.width, y = (ev.clientY - r.top) * chart.height / r.height;
        if (y <= area.bottom || x < area.left || x > area.right) return;
        const pos = Math.round(xs.getValueForPixel(x));
        if (pos < 0 || pos > 11) return;
        openPanel(pos + 1, null);
    });

    // Legend: klik untuk menampilkan / menyembunyikan satu seri
    document.querySelectorAll('#fdLegend .fd-lchip').forEach(chip => {
        chip.addEventListener('click', () => {
            const i = +chip.dataset.ds;
            const show = !chart.isDatasetVisible(i);
            chart.setDatasetVisibility(i, show);
            chip.classList.toggle('off', !show);
            chart.update();
        });
    });
});
</script>
@endpush
