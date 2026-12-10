{{-- resources/views/help_p/dashboard/index.blade.php --}}
@extends('layouts.app-help-sidebar')

@section('title', 'Dashboard')

@section('content')
@php
    $HT      = \App\Support\help_s\HelpTimeline::class;
    $periode = $HT::labelPeriode($rentang);
    $fd      = fn ($d) => $HT::formatDurasi((int) $d);
    $pct     = fn ($n, $total) => $total > 0 ? round($n / $total * 100) : 0;

    // warna kelompok
    $kelompok = [
        'cepat'  => ['label' => "Kurang dari {$batasHari} hari", 'warna' => '#059669'],
        'lewat'  => ['label' => "{$batasHari} hari ke atas",     'warna' => '#dc2626'],
        'vendor' => ['label' => 'Vendor',                        'warna' => '#7c3aed'],
        'alih'   => ['label' => 'Dialihkan',                     'warna' => '#d97706'],
    ];
@endphp

<div class="text-sm text-slate-800 font-sans">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-end justify-between gap-2 mb-6">
        <div>
            <h2 class="text-xl md:text-2xl font-bold text-slate-900">Dashboard Tiket Selesai</h2>
            <p class="text-slate-500 mt-0.5">
                Tiket yang selesai pada {{ $periode }} · per Bisnis Unit admin yang menyelesaikan · waktu WIB
            </p>
        </div>
        <span class="text-xs text-slate-500 bg-slate-100 rounded-full px-3 py-1">{{ number_format($totalSemua) }} tiket selesai</span>
    </div>

    <div class="mb-6">
        @include('help_p.partials.grafik-filter', ['aksi' => 'help.dashboard', 'tampilStatus' => false])
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total selesai</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 tabular-nums">{{ number_format($totalSemua) }}</p>
            <p class="mt-1 text-xs text-slate-400">Semua kelompok</p>
        </div>
        @foreach($kelompok as $k => $info)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </p>
                <p class="mt-1.5 text-2xl font-semibold tabular-nums" style="color: {{ $info['warna'] }};">{{ number_format($tot[$k]) }}</p>
                <p class="mt-1 text-xs text-slate-400 tabular-nums">{{ $pct($tot[$k], $totalSemua) }}% dari total</p>
            </div>
        @endforeach
    </div>

    {{-- GRAFIK PER BU --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm mb-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Tiket Selesai per Bisnis Unit</h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    BU = BU admin yang menyelesaikan tiket (data user) · Dialihkan = tiket yang pernah dilempar ke petugas lain / GA Corp, tidak dinilai dengan aturan {{ $batasHari }} hari
                </p>
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                @foreach($kelompok as $info)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                    </span>
                @endforeach
            </div>
        </div>

        @if(count($baris))
            @php
                // skala sumbu Y: 4 langkah, puncaknya >= nilai batang tertinggi
                $maks    = max(1, collect($baris)->flatMap(fn ($b) => [$b['cepat'], $b['lewat'], $b['vendor'], $b['alih']])->max());
                $langkah = max(1, (int) ceil($maks / 4));
                $puncak  = $langkah * 4;
                $tinggi  = 240;   // px tinggi area batang
            @endphp

            <div class="mt-4 overflow-x-auto">
                <div class="relative pt-6 pl-9" style="min-width: {{ max(320, count($baris) * 140) }}px;">

                    {{-- garis bantu + angka sumbu Y --}}
                    <div class="absolute left-9 right-0" style="top: 1.5rem; height: {{ $tinggi }}px;">
                        @for($i = 0; $i <= 4; $i++)
                            <div class="absolute inset-x-0 border-t {{ $i === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $i * 25 }}%;">
                                <span class="absolute -left-9 w-8 pr-1 -translate-y-1/2 text-right text-[11px] text-slate-400 tabular-nums">{{ $i * $langkah }}</span>
                            </div>
                        @endfor
                    </div>

                    {{-- batang per Bisnis Unit --}}
                    <div class="relative flex">
                        @foreach($baris as $b)
                            <div class="flex-1 min-w-[8rem]">
                                <div class="relative flex items-end justify-center gap-1.5" style="height: {{ $tinggi }}px;">
                                    @foreach($kelompok as $k => $info)
                                        @php $h = $b[$k] / $puncak * 100; @endphp
                                        <div class="relative h-full w-7" title="{{ $b['label'] }} · {{ $info['label'] }}: {{ $b[$k] }} tiket ({{ $pct($b[$k], $b['total']) }}%)">
                                            @if($b[$k] > 0)
                                                <div class="absolute bottom-0 inset-x-0 rounded-t" style="height: {{ $h }}%; background: {{ $info['warna'] }};"></div>
                                            @endif
                                            <span class="absolute left-1/2 -translate-x-1/2 text-[11px] font-medium tabular-nums {{ $b[$k] > 0 ? 'text-slate-700' : 'text-slate-300' }}"
                                                  style="bottom: calc({{ $h }}% + 2px);">{{ number_format($b[$k]) }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-2 px-1 text-center">
                                    <span class="inline-flex items-center justify-center gap-1.5 max-w-full">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $b['warna'] }};"></span>
                                        <span class="font-medium text-slate-800 truncate">{{ $b['label'] }}</span>
                                    </span>
                                    <p class="text-xs text-slate-400 tabular-nums">{{ number_format($b['total']) }} tiket</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <p class="mt-4 py-10 text-center text-slate-400">Belum ada tiket selesai pada periode ini.</p>
        @endif
    </section>

    {{-- TIKET DIALIHKAN --}}
    @if(count($alihan))
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm mb-6">
            <h3 class="text-sm font-semibold text-slate-900">Tiket Dialihkan</h3>
            <p class="text-xs text-slate-400 mt-0.5">15 tiket dengan waktu terlama sebelum dilempar · {{ $periode }} · "Sebelum" = dari diajukan sampai dilempar pertama kali</p>

            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-xs text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-3 font-medium">Tiket</th>
                            <th class="py-2 pr-3 font-medium">BU penyelesai</th>
                            <th class="py-2 pr-3 font-medium">Dari → Ke</th>
                            <th class="py-2 pr-3 font-medium text-right">Sebelum dilempar</th>
                            <th class="py-2 pr-3 font-medium text-right">Sesudah dilempar</th>
                            <th class="py-2 font-medium text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($alihan as $t)
                            <tr>
                                <td class="py-2 pr-3">
                                    <a href="{{ route('help.proses.show', $t['id']) }}" class="font-medium text-blue-600 hover:underline">{{ $t['nomor'] }}</a>
                                    <p class="text-xs text-slate-400 truncate max-w-xs">{{ $t['judul'] }}</p>
                                </td>
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $t['bu'] }}</td>
                                <td class="py-2 pr-3">
                                    <span class="inline-block text-[11px] rounded px-1.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200">{{ $t['jenis'] }}</span>
                                    <span class="whitespace-nowrap">{{ $t['dari'] ?: '-' }} → {{ $t['ke'] }}</span>
                                </td>
                                <td class="py-2 pr-3 text-right tabular-nums whitespace-nowrap">{{ $fd($t['sebelum']) }}</td>
                                <td class="py-2 pr-3 text-right tabular-nums whitespace-nowrap">{{ $fd($t['sesudah']) }}</td>
                                <td class="py-2 text-right tabular-nums whitespace-nowrap">{{ $fd($t['detik']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- TIKET TERLAMA (7 hari ke atas & vendor) --}}
    @if(count($terlama))
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Tiket Terlama</h3>
            <p class="text-xs text-slate-400 mt-0.5">10 tiket selesai terlama dari kelompok {{ $batasHari }} hari ke atas dan Vendor · {{ $periode }}</p>

            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-xs text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-3 font-medium">Tiket</th>
                            <th class="py-2 pr-3 font-medium">BU penyelesai</th>
                            <th class="py-2 pr-3 font-medium">Kategori</th>
                            <th class="py-2 pr-3 font-medium">Kelompok</th>
                            <th class="py-2 font-medium text-right">Lama</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($terlama as $t)
                            <tr>
                                <td class="py-2 pr-3">
                                    <a href="{{ route('help.proses.show', $t['id']) }}" class="font-medium text-blue-600 hover:underline">{{ $t['nomor'] }}</a>
                                    <p class="text-xs text-slate-400 truncate max-w-xs">{{ $t['judul'] }}</p>
                                </td>
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $t['bu'] }}</td>
                                <td class="py-2 pr-3">{{ $t['kategori'] ?: '-' }}</td>
                                <td class="py-2 pr-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs">
                                        <span class="w-2 h-2 rounded-full" style="background: {{ $kelompok[$t['k']]['warna'] }};"></span>{{ $kelompok[$t['k']]['label'] }}
                                    </span>
                                </td>
                                <td class="py-2 text-right tabular-nums whitespace-nowrap">{{ $fd($t['detik']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
