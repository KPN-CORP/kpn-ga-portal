@extends('layouts.founddesk_sidebar')

@section('title', 'Dashboard Founddesk')

@push('styles')
@include('founddesk.founddesk_styles')
<style>
.fd-card{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:16px}
.fd-card h2{margin:0 0 2px;font-size:16px;font-weight:700}
.fd-card .sub{margin:0 0 12px;font-size:12.5px;color:var(--mut)}
.fd-chartbox{position:relative;width:100%;height:340px}
.fd-yearsel{min-height:40px;border:1px solid var(--ln);border-radius:12px;padding:0 12px;background:var(--sf)}
.fd-legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12.5px;color:var(--mut)}
.fd-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px}
</style>
@endpush

@section('content')
<div class="fd">
    <div class="fd-hd">
        <h1>Dashboard</h1>
        <form method="GET" action="{{ route('founddesk.dashboard') }}" class="fd-noprint">
            <select name="tahun" class="fd-yearsel" aria-label="Tahun" onchange="this.form.submit()">
                @foreach($pilihanTahun as $y)
                    <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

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

    <div class="fd-legend">
        <span><i style="background:#3A4BA0"></i>Serah terima (menurut tanggal serah terima)</span>
        <span><i style="background:#0B6B57"></i>Masih tersedia (menurut tanggal ditemukan)</span>
    </div>

    {{-- GRAFIK BULANAN --}}
    <div class="fd-card">
        <h2>Per bulan, {{ $tahun }}</h2>
        <p class="sub">Jumlah serah terima dan barang yang masih tersedia di setiap bulan</p>
        <div class="fd-chartbox"><canvas id="fdChartBulanan" style="position:absolute;inset:0"></canvas></div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const TAHUN = @json($tahun);
    const C_SERAH = '#3A4BA0', C_SEDIA = '#0B6B57';

    // layout memakai html{zoom:.8}: koordinat mouse Chart.js dikoreksi supaya tooltip tepat di batang yang dituju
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

    function buat(id, labels, serah, sedia, judulTooltip) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Serah terima', data: serah, backgroundColor: C_SERAH, borderRadius: 6, borderSkipped: false },
                    { label: 'Masih tersedia', data: sedia, backgroundColor: C_SEDIA, borderRadius: 6, borderSkipped: false }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                layout: { padding: { top: 24, left: 8, right: 8 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: c => judulTooltip(c[0].dataIndex),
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
    }

    buat('fdChartBulanan', @json($labels), @json($serahBulanan), @json($tersediaBulanan),
         i => BULAN[i] + ' ' + TAHUN);
});
</script>
@endpush
