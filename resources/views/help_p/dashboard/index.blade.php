{{-- resources/views/help_p/dashboard/index.blade.php --}}
@extends('layouts.app-help-sidebar')

@section('title', 'Dashboard')

@section('content')
@php
    $HT      = \App\Support\help_s\HelpTimeline::class;
    $periode = $HT::labelPeriode($rentang);

    // 3 kelompok yang dinilai (jadi batang). "Dialihkan" tidak dinilai, ditampilkan terpisah.
    $kelompok = [
        'cepat'  => ['label' => "Kurang dari {$batasHari} hari", 'warna' => '#059669'],
        'lewat'  => ['label' => "{$batasHari} hari ke atas",     'warna' => '#dc2626'],
        'vendor' => ['label' => 'Vendor',                        'warna' => '#7c3aed'],
    ];
    $warnaAlih  = '#d97706';   // dialihkan keluar
    $warnaTerima = '#0891b2';  // terima pengalihan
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
            <p class="text-xs font-medium text-slate-500">Total tiket selesai</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 tabular-nums">{{ number_format($totalSemua) }}</p>
            <p class="mt-1 text-xs text-slate-400 tabular-nums">{{ number_format($totalDinilai) }} dinilai + {{ number_format($tot['alih']) }} dialihkan</p>
        </div>
        @foreach($kelompok as $k => $info)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </p>
                <p class="mt-1.5 text-2xl font-semibold tabular-nums" style="color: {{ $info['warna'] }};">{{ number_format($tot[$k]) }}</p>
                <p class="mt-1 text-xs text-slate-400 tabular-nums">dari {{ number_format($totalDinilai) }} dinilai</p>
            </div>
        @endforeach
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500 inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $warnaAlih }};"></span>Tiket dialihkan (tidak dinilai)
            </p>
            <p class="mt-1.5 text-2xl font-semibold tabular-nums" style="color: {{ $warnaAlih }};">{{ number_format($tot['alih']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Dialihkan antar BU / eskalasi GA Corp</p>
        </div>
    </div>

    {{-- GRAFIK PER BU --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Tiket Selesai per Bisnis Unit</h3>
            <p class="text-xs text-slate-400 mt-0.5 max-w-2xl">
                BU = BU admin yang menyelesaikan tiket (data user). Hanya tiket yang dinilai; pengalihan ditulis terpisah di bawah nama BU dan di grafik berikutnya.
                Diurutkan dari "{{ $batasHari }} hari ke atas" terbanyak. Klik satu BU untuk memfilter.
            </p>
        </div>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
            @foreach($kelompok as $info)
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </span>
            @endforeach
        </div>

        @if(count($baris))
            @php
                // skala sumbu Y: 4 langkah, puncaknya >= nilai batang tertinggi
                $maks    = max(1, collect($baris)->flatMap(fn ($b) => [$b['cepat'], $b['lewat'], $b['vendor']])->max());
                $langkah = max(1, (int) ceil($maks / 4));
                $puncak  = $langkah * 4;
                $tinggi  = 240;   // px tinggi area batang
                $query   = request()->query();
            @endphp

            <div class="mt-4 overflow-x-auto">
                <div class="relative pt-7 pl-9" style="min-width: {{ max(320, count($baris) * 112) }}px;">

                    {{-- garis bantu + angka sumbu Y --}}
                    <div class="absolute left-9 right-0 pointer-events-none" style="top: 1.75rem; height: {{ $tinggi }}px;">
                        @for($i = 0; $i <= 4; $i++)
                            <div class="absolute inset-x-0 border-t {{ $i === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $i * 25 }}%;">
                                <span class="absolute -left-9 w-8 pr-1 -translate-y-1/2 text-right text-[11px] text-slate-400 tabular-nums">{{ $i * $langkah }}</span>
                            </div>
                        @endfor
                    </div>

                    {{-- batang per Bisnis Unit --}}
                    <div class="relative flex">
                        @foreach($baris as $b)
                            @php
                                $aktif = $b['id'] && (int) $bisnisUnitId === (int) $b['id'];
                                $href  = $b['id']
                                    ? route('help.dashboard', array_merge($query, ['bisnis_unit_id' => $aktif ? null : $b['id']]))
                                    : null;
                                $tag   = $href ? 'a' : 'div';
                            @endphp
                            <{{ $tag }} @if($href) href="{{ $href }}" @endif
                                class="flex-1 min-w-[6.5rem] rounded-lg px-1 {{ $aktif ? 'bg-violet-50' : ($href ? 'hover:bg-slate-50' : '') }}">
                                <div class="flex items-end justify-center gap-1.5" style="height: {{ $tinggi }}px;">
                                    @foreach($kelompok as $k => $info)
                                        @php $h = $b[$k] / $puncak * $tinggi; @endphp
                                        <div class="relative h-full w-7" title="{{ $b['label'] }} · {{ $info['label'] }}: {{ $b[$k] }} tiket">
                                            @if($b[$k] > 0)
                                                <div class="absolute bottom-0 inset-x-0 rounded-t" style="height: {{ $h }}px; background: {{ $info['warna'] }};"></div>
                                            @endif
                                            <span class="absolute left-1/2 -translate-x-1/2 text-[11px] tabular-nums {{ $b[$k] > 0 ? 'font-semibold text-slate-700' : 'text-slate-300' }}"
                                                  style="bottom: {{ $h + 3 }}px;">{{ number_format($b[$k]) }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="pt-2 pb-1 text-center">
                                    <p class="font-semibold text-slate-800 truncate">{{ $b['label'] }}</p>
                                    <p class="text-xs text-slate-400 tabular-nums">
                                        {{ number_format($b['total']) }} tiket
                                        @if($b['total'] < 5)<span class="ml-1 text-slate-400">· n kecil</span>@endif
                                    </p>
                                    @if($b['keluar'] > 0)
                                        <p class="text-[11px] tabular-nums" style="color: {{ $warnaAlih }};">{{ number_format($b['keluar']) }} dialihkan keluar</p>
                                    @endif
                                    @if($b['alih'] > 0)
                                        <p class="text-[11px] tabular-nums" style="color: {{ $warnaTerima }};">{{ number_format($b['alih']) }} terima pengalihan</p>
                                    @endif
                                </div>
                            </{{ $tag }}>
                        @endforeach
                    </div>
                </div>
            </div>

            <p class="mt-3 text-xs text-slate-400">
                Tiket yang dialihkan tidak dinilai dengan aturan {{ $batasHari }} hari dan tidak masuk batang.
                "n kecil" = kurang dari 5 tiket dinilai.
            </p>
        @else
            <p class="mt-4 py-10 text-center text-slate-400">Belum ada tiket selesai pada periode ini.</p>
        @endif
    </section>

    {{-- PENGALIHAN ANTAR BU --}}
    @if(count($baris))
        @php
            $seriPindah = [
                'keluar' => ['label' => 'Dialihkan keluar',   'warna' => $warnaAlih],
                'alih'   => ['label' => 'Terima pengalihan',  'warna' => $warnaTerima],
            ];
            $maks2    = max(1, collect($baris)->flatMap(fn ($b) => [$b['keluar'], $b['alih']])->max());
            $langkah2 = max(1, (int) ceil($maks2 / 4));
            $puncak2  = $langkah2 * 4;
        @endphp
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm mt-6">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Pengalihan Tiket antar Bisnis Unit</h3>
                <p class="text-xs text-slate-400 mt-0.5 max-w-2xl">
                    Dialihkan keluar = tiket yang diambil admin BU ini lalu dialihkan ke admin BU lain.
                    Terima pengalihan = tiket dari BU lain yang diselesaikan BU ini. Tidak dinilai dengan aturan {{ $batasHari }} hari.
                </p>
            </div>
            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                @foreach($seriPindah as $info)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                    </span>
                @endforeach
            </div>

            <div class="mt-4 overflow-x-auto">
                <div class="relative pt-7 pl-9" style="min-width: {{ max(320, count($baris) * 112) }}px;">
                    <div class="absolute left-9 right-0 pointer-events-none" style="top: 1.75rem; height: {{ $tinggi }}px;">
                        @for($i = 0; $i <= 4; $i++)
                            <div class="absolute inset-x-0 border-t {{ $i === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $i * 25 }}%;">
                                <span class="absolute -left-9 w-8 pr-1 -translate-y-1/2 text-right text-[11px] text-slate-400 tabular-nums">{{ $i * $langkah2 }}</span>
                            </div>
                        @endfor
                    </div>

                    <div class="relative flex">
                        @foreach($baris as $b)
                            <div class="flex-1 min-w-[6.5rem] px-1">
                                <div class="flex items-end justify-center gap-1.5" style="height: {{ $tinggi }}px;">
                                    @foreach($seriPindah as $k => $info)
                                        @php $h = $b[$k] / $puncak2 * $tinggi; @endphp
                                        <div class="relative h-full w-7" title="{{ $b['label'] }} · {{ $info['label'] }}: {{ $b[$k] }} tiket">
                                            @if($b[$k] > 0)
                                                <div class="absolute bottom-0 inset-x-0 rounded-t" style="height: {{ $h }}px; background: {{ $info['warna'] }};"></div>
                                            @endif
                                            <span class="absolute left-1/2 -translate-x-1/2 text-[11px] tabular-nums {{ $b[$k] > 0 ? 'font-semibold text-slate-700' : 'text-slate-300' }}"
                                                  style="bottom: {{ $h + 3 }}px;">{{ number_format($b[$k]) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="pt-2 pb-1 text-center font-semibold text-slate-800 truncate">{{ $b['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
