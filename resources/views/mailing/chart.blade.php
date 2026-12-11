@extends('layouts.app-mailing-sidebar')

@section('title', 'Grafik Mailing Room')
@section('breadcrumb', 'Grafik Mailing Room')

@section('content')
@php
    $namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
@endphp
<div class="space-y-4 text-sm text-gray-800">

    {{-- HEADER + PILIH TAHUN --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Data Serah Terima Dokumen</h1>
            <p class="text-xs text-gray-500">Jumlah dokuemn yang sudah diserahkan ke user (status Selesai) per bulan, berdasarkan tanggal diserahkan</p>
            <span class="inline-block mt-1 px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-md">
                <i class="fas fa-user-shield mr-1"></i> Khusus admin
            </span>
        </div>
        <form method="GET" action="{{ route('mailing.chart') }}" class="flex items-center gap-2">
            <label for="tahun" class="text-xs text-gray-500">Tahun</label>
            <select id="tahun" name="tahun" onchange="this.form.submit()"
                    class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                @foreach($years as $th)
                    <option value="{{ $th }}" {{ $th == $tahun ? 'selected' : '' }}>{{ $th }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- RINGKASAN --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3">
            <p class="text-xs text-gray-500">Total diserahkan {{ $tahun }}</p>
            <p class="text-2xl font-bold text-gray-900 mt-0.5">{{ number_format($total, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3">
            <p class="text-xs text-gray-500">{{ $tahun === (int) now()->format('Y') ? 'Bulan ini' : 'Bulan terakhir' }} ({{ $namaBulan[$bulanBerjalan - 1] ?? '-' }})</p>
            <p class="text-2xl font-bold text-gray-900 mt-0.5">{{ number_format($jmlBulanIni, 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-400">mailing diserahkan</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3">
            <p class="text-xs text-gray-500">Bulan tertinggi</p>
            @if($bulanTertinggi !== null)
                <p class="text-2xl font-bold text-gray-900 mt-0.5">{{ $namaBulan[$bulanTertinggi] }}</p>
                <p class="text-[11px] text-gray-400">{{ number_format($maxJml, 0, ',', '.') }} mailing</p>
            @else
                <p class="text-2xl font-bold text-gray-300 mt-0.5">-</p>
            @endif
        </div>
    </div>

    {{-- GRAFIK --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        @if($total > 0)
            <div class="relative w-full" style="height:380px">
                <canvas id="mailingChart" style="position:absolute;inset:0"></canvas>
            </div>
        @else
            <div class="py-16 text-center text-gray-400">
                <div class="text-5xl mb-3">📭</div>
                <p class="font-semibold text-gray-500">Belum ada mailing yang diserahkan di {{ $tahun }}</p>
            </div>
        @endif
    </div>
</div>
@endsection

@if($total > 0)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('mailingChart');
    if (!canvas || !window.Chart) return;

    const LABELS = @json($labels);
    const COUNTS = @json($counts);
    const TAHUN  = @json($tahun);
    const BULAN  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    // layout memakai html{zoom:.8}: koordinat mouse Chart.js dikoreksi supaya tooltip tepat di batang yang dituju
    const zoomFix = {
        id: 'mlZoomFix',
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

    new Chart(canvas, {
        type: 'bar',
        data: { labels: LABELS, datasets: [{ label: 'Diserahkan ke user', data: COUNTS, backgroundColor: '#7FA7E0',
                borderRadius: 8, borderSkipped: false, barPercentage: 0.65, categoryPercentage: 0.8 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            layout: { padding: { top: 28, left: 8, right: 8 } },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: c => BULAN[c[0].dataIndex] + ' ' + TAHUN, label: c => ' ' + c.parsed.y + ' mailing diserahkan' } },
                datalabels: { anchor: 'end', align: 'end', offset: 2, color: '#1F2937', font: { weight: 'bold', size: 12 },
                              display: c => c.dataset.data[c.dataIndex] > 0 }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#374151', font: { weight: 'bold' } } },
                y: { beginAtZero: true, grace: '15%', ticks: { precision: 0, color: '#6B7280' }, grid: { color: 'rgba(0,0,0,0.06)' } }
            }
        },
        plugins: [zoomFix, ChartDataLabels]
    });
});
</script>
@endpush
@endif
