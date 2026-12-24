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
    $warnaTerima = '#0891b2';  // terima pengalihan

    // Grafik ke-2: lama pengerjaan per hari (hijau -> merah). h2 = 1 s.d. 2 hari, dst.
    $hari = [
        'h1' => ['label' => 'Kurang dari 1 hari', 'pendek' => '<1',             'warna' => '#059669'],
        'h2' => ['label' => '2 hari (1-2 hari)',  'pendek' => '2',              'warna' => '#10b981'],
        'h3' => ['label' => '3 hari (2-3 hari)',  'pendek' => '3',              'warna' => '#84cc16'],
        'h4' => ['label' => '4 hari (3-4 hari)',  'pendek' => '4',              'warna' => '#eab308'],
        'h5' => ['label' => '5 hari (4-5 hari)',  'pendek' => '5',              'warna' => '#f59e0b'],
        'h6' => ['label' => '6 hari (5-6 hari)',  'pendek' => '6',              'warna' => '#f97316'],
        'h7' => ['label' => '7 hari (6-7 hari)',  'pendek' => '7',              'warna' => '#ef4444'],
        'h8' => ['label' => "{$batasHari} hari ke atas", 'pendek' => "{$batasHari}up", 'warna' => '#b91c1c'],
    ];
    $totHari = array_fill_keys(array_keys($hari), 0);
    foreach ($baris as $b) { foreach ($hari as $hk => $_) { $totHari[$hk] += $b['hari'][$hk]; } }
    $totDiHari = array_sum($totHari);
@endphp

<div id="hdSplit" class="flex gap-4 items-start">
<div class="flex-1 min-w-0">
<div class="text-sm text-slate-800 font-sans">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-end justify-between gap-2 mb-6">
        <div>
            <h2 class="text-xl md:text-2xl font-bold text-slate-900">Dashboard Tiket Selesai</h2>
            <p class="text-slate-500 mt-0.5">
                Tiket yang selesai pada {{ $periode }} · per Bisnis Unit admin yang menyelesaikan · waktu WIB
            </p>
        </div>
        <span class="text-xs text-slate-500 bg-slate-100 rounded-full px-3 py-1"><span data-t="semua">{{ number_format($totalSemua) }}</span> tiket selesai</span>
    </div>

    <div class="mb-6">
        @include('help_p.partials.grafik-filter', ['aksi' => 'help.dashboard', 'tampilStatus' => false, 'tampilCari' => false])
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total tiket selesai</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 tabular-nums" data-t="semua">{{ number_format($totalSemua) }}</p>
            <p class="mt-1 text-xs text-slate-400 tabular-nums"><span data-t="dinilai">{{ number_format($totalDinilai) }}</span> dinilai + {{ number_format($tot['alih']) }} dialihkan</p>
        </div>
        @foreach($kelompok as $k => $info)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm cursor-pointer select-none" data-toggle="1:{{ $k }}" role="button" tabindex="0" title="Klik untuk sembunyikan/tampilkan">
                <p class="text-xs font-medium text-slate-500 inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </p>
                <p class="mt-1.5 text-2xl font-semibold tabular-nums" style="color: {{ $info['warna'] }};">{{ number_format($tot[$k]) }}</p>
                <p class="mt-1 text-xs text-slate-400 tabular-nums">dari <span data-t="dinilai">{{ number_format($totalDinilai) }}</span> dinilai</p>
            </div>
        @endforeach
    </div>

    {{-- GRAFIK PER BU --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Tiket Selesai per Bisnis Unit</h3>
            <p class="text-xs text-slate-400 mt-0.5 max-w-2xl">
                BU = BU admin yang menyelesaikan tiket (data user). Hanya tiket yang dinilai; pengalihan yang diterima ditulis di bawah nama BU.
                Diurutkan dari "{{ $batasHari }} hari ke atas" terbanyak. Klik batang untuk melihat daftar tiket di panel kanan; klik nama BU untuk memfilter; klik warna di legenda untuk sembunyikan/tampilkan.
            </p>
        </div>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
            @foreach($kelompok as $k => $info)
                <button type="button" class="inline-flex items-center gap-1.5 cursor-pointer hover:underline" data-toggle="1:{{ $k }}" title="Klik untuk sembunyikan/tampilkan">
                    <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </button>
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
                                <span class="absolute -left-9 w-8 pr-1 -translate-y-1/2 text-right text-[11px] text-slate-400 tabular-nums"><span data-y="1" data-i="{{ $i }}">{{ $i * $langkah }}</span></span>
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
                            <div data-col="1" class="flex-1 min-w-[6.5rem] rounded-lg px-1 {{ $aktif ? 'bg-violet-50' : '' }}">
                                <div class="flex items-end justify-center gap-1.5" style="height: {{ $tinggi }}px;">
                                    @foreach($kelompok as $k => $info)
                                        @php $h = $b[$k] / $puncak * $tinggi; @endphp
                                        <div class="relative h-full w-7" data-g="1" data-s="{{ $k }}" data-n="{{ $b[$k] }}" title="{{ $b['label'] }} · {{ $info['label'] }}: {{ $b[$k] }} tiket">
                                            @if($b[$k] > 0)
                                                <button type="button" class="hd-bar absolute bottom-0 inset-x-0 rounded-t cursor-pointer hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-slate-400"
                                                        data-bu="{{ $b['id'] ?? 'lain' }}" data-k="{{ $k }}" data-label="{{ $b['label'] }}"
                                                        aria-label="{{ $b['label'] }} · {{ $info['label'] }}: {{ $b[$k] }} tiket"
                                                        style="height: {{ $h }}px; min-height: 6px; background: {{ $info['warna'] }};"></button>
                                            @endif
                                            <span class="absolute left-1/2 -translate-x-1/2 text-[11px] tabular-nums pointer-events-none {{ $b[$k] > 0 ? 'font-semibold text-slate-700' : 'text-slate-300' }}"
                                                  style="bottom: {{ $h + 3 }}px;">{{ number_format($b[$k]) }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="pt-2 pb-1 text-center">
                                    @if($href)
                                        <a href="{{ $href }}" class="block font-semibold text-slate-800 truncate hover:underline" title="{{ $aktif ? 'Hapus filter BU' : 'Filter dashboard ke BU ini' }}">{{ $b['label'] }}</a>
                                    @else
                                        <p class="font-semibold text-slate-800 truncate">{{ $b['label'] }}</p>
                                    @endif
                                    <p class="text-xs text-slate-400 tabular-nums">
                                        <span data-bt>{{ number_format($b['total']) }}</span> tiket
                                        <span data-kecil class="ml-1" @if($b['total'] >= 5) style="display:none" @endif>· n kecil</span>
                                    </p>
                                    @if($b['alih'] > 0)
                                        <button type="button" class="hd-bar text-[11px] tabular-nums underline decoration-dotted hover:opacity-80"
                                                data-bu="{{ $b['id'] ?? 'lain' }}" data-k="alih" data-label="{{ $b['label'] }}"
                                                style="color: {{ $warnaTerima }};">{{ number_format($b['alih']) }} terima pengalihan</button>
                                    @endif
                                </div>
                            </div>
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

    {{-- GRAFIK 2: LAMA PENGERJAAN PER HARI, PER BU --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Lama Pengerjaan per Bisnis Unit</h3>
                <p class="text-xs text-slate-400 mt-0.5 max-w-2xl">
                    Sebaran lama pengerjaan (dibuat sampai selesai) per BU admin yang menyelesaikan tiket. Angka di bawah batang = hari ke-berapa
                    (mis. "2" = selesai antara 1 sampai 2 hari). Tiket vendor dan tiket dialihkan tidak dihitung, sama seperti aturan grafik di atas.
                    Klik batang untuk melihat daftar tiket di panel kanan.
                </p>
            </div>
            <span class="text-xs text-slate-500 bg-slate-100 rounded-full px-3 py-1 tabular-nums"><span data-t="hari">{{ number_format($totDiHari) }}</span> tiket</span>
        </div>

        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
            @foreach($hari as $hk => $info)
                <button type="button" class="inline-flex items-center gap-1.5 cursor-pointer hover:underline" data-toggle="2:{{ $hk }}" title="Klik untuk sembunyikan/tampilkan">
                    <span class="w-2.5 h-2.5 rounded-sm" style="background: {{ $info['warna'] }};"></span>{{ $info['label'] }}
                </button>
            @endforeach
        </div>

        @if($totDiHari > 0)
            @php
                $maksH    = max(1, collect($baris)->flatMap(fn ($b) => array_values($b['hari']))->max());
                $langkahH = max(1, (int) ceil($maksH / 4));
                $puncakH  = $langkahH * 4;
                $tinggiH  = 240;
            @endphp

            <div class="mt-4 overflow-x-auto">
                <div class="relative pt-7 pl-9" style="min-width: {{ max(320, count($baris) * 232) }}px;">

                    <div class="absolute left-9 right-0 pointer-events-none" style="top: 1.75rem; height: {{ $tinggiH }}px;">
                        @for($i = 0; $i <= 4; $i++)
                            <div class="absolute inset-x-0 border-t {{ $i === 0 ? 'border-slate-300' : 'border-slate-100' }}" style="bottom: {{ $i * 25 }}%;">
                                <span class="absolute -left-9 w-8 pr-1 -translate-y-1/2 text-right text-[11px] text-slate-400 tabular-nums"><span data-y="2" data-i="{{ $i }}">{{ $i * $langkahH }}</span></span>
                            </div>
                        @endfor
                    </div>

                    <div class="relative flex">
                        @foreach($baris as $b)
                            @php $aktif = $b['id'] && (int) $bisnisUnitId === (int) $b['id']; @endphp
                            <div data-col="2" class="flex-1 min-w-[14rem] rounded-lg px-1 {{ $aktif ? 'bg-violet-50' : '' }}">
                                <div class="flex items-end justify-center gap-1" style="height: {{ $tinggiH }}px;">
                                    @foreach($hari as $hk => $info)
                                        @php $n = $b['hari'][$hk]; $h = $n / $puncakH * $tinggiH; @endphp
                                        <div class="relative h-full w-6" data-g="2" data-s="{{ $hk }}" data-n="{{ $n }}" title="{{ $b['label'] }} · {{ $info['label'] }}: {{ $n }} tiket">
                                            @if($n > 0)
                                                <button type="button" class="hd-bar absolute bottom-0 inset-x-0 rounded-t cursor-pointer hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-slate-400"
                                                        data-bu="{{ $b['id'] ?? 'lain' }}" data-k="{{ $hk }}" data-label="{{ $b['label'] }}"
                                                        aria-label="{{ $b['label'] }} · {{ $info['label'] }}: {{ $n }} tiket"
                                                        style="height: {{ $h }}px; min-height: 6px; background: {{ $info['warna'] }};"></button>
                                            @endif
                                            <span class="absolute left-1/2 -translate-x-1/2 text-[10px] tabular-nums pointer-events-none {{ $n > 0 ? 'font-semibold text-slate-700' : 'text-slate-300' }}"
                                                  style="bottom: {{ $h + 3 }}px;">{{ number_format($n) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                {{-- label hari di bawah tiap batang --}}
                                <div class="flex justify-center gap-1 border-t border-slate-300 pt-1">
                                    @foreach($hari as $hk => $info)
                                        <span data-g="2" data-label-s="{{ $hk }}" class="w-6 text-center text-[10px] text-slate-500 tabular-nums">{{ $info['pendek'] }}</span>
                                    @endforeach
                                </div>
                                <div class="pt-1.5 pb-1 text-center">
                                    <p class="font-semibold text-slate-800 truncate">{{ $b['label'] }}</p>
                                    <p class="text-xs text-slate-400 tabular-nums">
                                        <span data-bt>{{ number_format($b['totalHari']) }}</span> tiket
                                        <span data-kecil class="ml-1" @if($b['totalHari'] >= 5) style="display:none" @endif>· n kecil</span>
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <p class="mt-3 text-xs text-slate-400">
                BU, periode, dan filter mengikuti grafik di atas. "n kecil" = kurang dari 5 tiket.
            </p>
        @else
            <p class="mt-4 py-10 text-center text-slate-400">Belum ada tiket selesai pada periode ini.</p>
        @endif
    </section>
</div>
</div>{{-- /kolom grafik --}}

{{-- Panel detail (kanan) - ikut membagi halaman, tidak menimpa --}}
<aside id="hdPanel" aria-label="Detail tiket"
       style="display:none;width:460px;flex-shrink:0;position:sticky;top:1rem;max-height:calc(100vh - 2rem)"
       class="bg-white rounded-xl shadow-sm border border-slate-200 flex-col overflow-hidden">
    <div class="flex items-start justify-between gap-3 px-4 pt-4 pb-3 border-b border-slate-100">
        <div class="min-w-0">
            <h3 id="hdTitle" class="text-base font-bold text-slate-900 truncate"></h3>
            <p id="hdSub" class="text-xs text-slate-400 mt-0.5"></p>
        </div>
        <button type="button" id="hdClose" class="w-8 h-8 rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 text-xl leading-none" aria-label="Tutup">&times;</button>
    </div>
    <div id="hdListView" class="px-4 py-3 space-y-3 overflow-y-auto flex-1 min-h-0">
        <input type="search" id="hdSearch" placeholder="Cari nomor tiket, judul, atau penyelesai" aria-label="Cari"
               class="w-full border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
        <p class="text-[11px] text-slate-400">Klik baris untuk melihat detail tiket.</p>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] uppercase tracking-wider text-slate-400 text-left">
                    <th class="font-medium pb-2 px-1">Tiket</th>
                    <th class="font-medium pb-2 px-1">Selesai</th>
                    <th class="font-medium pb-2 px-1 text-right">Durasi</th>
                </tr>
            </thead>
            <tbody id="hdBody"></tbody>
        </table>
    </div>
    <div id="hdPager" class="flex items-center justify-between gap-2 px-4 py-3 border-t border-slate-100 text-xs text-slate-500">
        <button type="button" id="hdPrev" class="px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 disabled:opacity-40">&lsaquo; Sebelumnya</button>
        <span id="hdPageInfo" class="text-center"></span>
        <button type="button" id="hdNext" class="px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 disabled:opacity-40">Berikutnya &rsaquo;</button>
    </div>
    <div id="hdDetail" class="px-4 py-3 overflow-y-auto flex-1 min-h-0" style="display:none"></div>
</aside>
</div>{{-- /hdSplit --}}
@endsection

@push('styles')
<style>
    #hdSplit { contain: inline-size; }
    @media (max-width: 1023px) {
        /* stretch: tanpa ini kolom grafik melebar mengikuti min-width grafik dan seluruh halaman ikut lebar di HP */
        #hdSplit { flex-direction: column; align-items: stretch; }
        #hdSplit > div { width: 100%; }
        #hdPanel { width: 100% !important; position: static !important; max-height: none !important; }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const DATA  = @json($daftarTiket);
    const KEL   = @json(collect($kelompok)->map(fn ($i) => $i['label'])->all() + ['alih' => 'Tiket dialihkan (terima pengalihan)'] + collect($hari)->map(fn ($i) => $i['label'])->all());
    const WARNA = @json(collect($kelompok)->map(fn ($i) => $i['warna'])->all() + ['alih' => $warnaTerima] + collect($hari)->map(fn ($i) => $i['warna'])->all());
    const PERIODE = @json($periode);
    const PG = 10;
    const $ = id => document.getElementById(id);
    let st = null; // { bu, k, label, q, pg, detail }

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const durasi = d => {
        const h = Math.floor(d / 3600);
        return h >= 24 ? Math.floor(h / 24) + ' hr ' + (h % 24) + ' jam' : h + ' jam ' + Math.floor((d % 3600) / 60) + ' mnt';
    };
    const list = () => {
        const q = st.q.trim().toLowerCase();
        return DATA.filter(r => r.bu === st.bu && (r.k === st.k || r.h === st.k) && (!q ||
            [r.nomor, r.judul, r.penutup, r.kategori].join(' ').toLowerCase().includes(q)))
            .sort((a, b) => b.durasi - a.durasi);
    };

    function renderDetail() {
        const r = DATA.find(x => x.id === st.detail && x.bu === st.bu && (x.k === st.k || x.h === st.k));
        if (!r) { st.detail = null; return render(); }
        const row = (k, v) => '<div class="flex gap-2 text-sm"><span class="w-24 flex-shrink-0 text-slate-400">' + k + '</span><span class="text-slate-800">' + esc(v || '-') + '</span></div>';
        $('hdDetail').innerHTML =
            '<button type="button" id="hdBack" class="text-sm text-blue-600 hover:underline mb-3">&lsaquo; Kembali ke daftar</button>' +
            '<p class="font-semibold text-slate-900">' + esc(r.nomor) + '</p>' +
            '<p class="text-sm text-slate-700 mb-3">' + esc(r.judul) + '</p>' +
            '<div class="space-y-1.5">' +
                row('Kategori', r.kategori) + row('Status', r.status) + row('Penyelesai', r.penutup) +
                row('Dibuat', r.dibuat) + row('Selesai', r.selesai) + row('Durasi', durasi(r.durasi)) +
            '</div>' +
            '<a href="' + esc(r.url) + '" class="inline-block mt-4 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Buka tiket</a>';
        $('hdBack').addEventListener('click', () => { st.detail = null; render(); });
    }

    function render() {
        $('hdTitle').textContent = st.label;
        $('hdSub').innerHTML = '<span style="color:' + WARNA[st.k] + '">&#9679;</span> ' + esc(KEL[st.k]) + ' · ' + esc(PERIODE);

        if (st.detail != null) {
            $('hdListView').style.display = 'none';
            $('hdPager').style.display = 'none';
            $('hdDetail').style.display = 'block';
            return renderDetail();
        }
        $('hdDetail').style.display = 'none';
        $('hdListView').style.display = '';
        $('hdPager').style.display = '';

        const all = list();
        const pages = Math.max(1, Math.ceil(all.length / PG));
        st.pg = Math.min(st.pg, pages - 1);
        const rows = all.slice(st.pg * PG, (st.pg + 1) * PG);

        $('hdBody').innerHTML = rows.length ? rows.map(r =>
            '<tr data-id="' + r.id + '" class="border-t border-slate-100 align-top cursor-pointer hover:bg-slate-50 transition">' +
            '<td class="py-2 px-1 text-slate-700"><div class="font-medium">' + esc(r.nomor) + '</div>' +
                '<div class="text-xs text-slate-500">' + esc(r.judul) + '</div>' +
                '<div class="text-[11px] text-slate-400 mt-0.5">Oleh ' + esc(r.penutup) + '</div></td>' +
            '<td class="py-2 px-1 whitespace-nowrap text-slate-600">' + esc(r.selesai) + '</td>' +
            '<td class="py-2 px-1 whitespace-nowrap text-right tabular-nums text-slate-700">' + durasi(r.durasi) + '</td></tr>').join('')
            : '<tr><td colspan="3" class="py-8 text-center text-slate-400">Tidak ada tiket yang sesuai.</td></tr>';

        $('hdPageInfo').textContent = 'Halaman ' + (st.pg + 1) + ' dari ' + pages +
            (all.length ? ' · ' + (st.pg * PG + 1) + '-' + Math.min(all.length, (st.pg + 1) * PG) + ' dari ' + all.length : '');
        $('hdPrev').disabled = st.pg === 0;
        $('hdNext').disabled = st.pg >= pages - 1;
    }

    function open(bu, k, label) {
        // klik batang yang sama lagi = tutup panel
        if (st && st.bu === bu && st.k === k && $('hdPanel').style.display === 'flex') return close();
        st = { bu: bu, k: k, label: label, q: '', pg: 0, detail: null };
        $('hdSearch').value = '';
        $('hdPanel').style.display = 'flex';
        render();
        document.querySelectorAll('.hd-bar').forEach(b =>
            b.style.outline = (b.dataset.bu === bu && b.dataset.k === k) ? '2px solid #0f172a' : '');
    }
    function close() {
        $('hdPanel').style.display = 'none'; st = null;
        document.querySelectorAll('.hd-bar').forEach(b => b.style.outline = '');
    }

    // ---- sembunyikan / tampilkan warna; grafik 1 dan 2 berdiri sendiri ----
    const ALIH = @json($tot['alih']);
    const off = new Set(); // isi: "1:cepat", "2:h3", dst
    const fmt = n => n.toLocaleString('en-US');

    function terapkan() {
        [1, 2].forEach(g => {
            const bars = [...document.querySelectorAll('[data-g="' + g + '"][data-s]')];
            const tampil = bars.filter(el => !off.has(g + ':' + el.dataset.s));
            const langkah = Math.max(1, Math.ceil(Math.max(1, ...tampil.map(el => +el.dataset.n)) / 4));

            bars.forEach(el => {
                el.style.display = off.has(g + ':' + el.dataset.s) ? 'none' : '';
                const h = +el.dataset.n / (langkah * 4) * 240;
                const btn = el.querySelector('button');
                if (btn) btn.style.height = h + 'px';
                el.querySelector('span').style.bottom = (h + 3) + 'px';
            });
            document.querySelectorAll('[data-g="' + g + '"][data-label-s]').forEach(el =>
                el.style.display = off.has(g + ':' + el.dataset.labelS) ? 'none' : '');
            document.querySelectorAll('[data-y="' + g + '"]').forEach(el => el.textContent = el.dataset.i * langkah);

            document.querySelectorAll('[data-col="' + g + '"]').forEach(col => {
                const n = [...col.querySelectorAll('[data-s]')]
                    .filter(el => el.style.display !== 'none')
                    .reduce((a, el) => a + +el.dataset.n, 0);
                col.querySelector('[data-bt]').textContent = fmt(n);
                col.querySelector('[data-kecil]').style.display = n < 5 ? '' : 'none';
            });

            const total = tampil.reduce((a, el) => a + +el.dataset.n, 0);
            const isi = (k, v) => document.querySelectorAll('[data-t="' + k + '"]').forEach(el => el.textContent = fmt(v));
            if (g === 1 && bars.length) { isi('dinilai', total); isi('semua', total + ALIH); }
            if (g === 2 && bars.length) isi('hari', total);
        });

        document.querySelectorAll('[data-toggle]').forEach(el => {
            const mati = off.has(el.dataset.toggle);
            el.style.opacity = mati ? '0.4' : '';
            el.style.textDecoration = mati ? 'line-through' : '';
            el.setAttribute('aria-pressed', mati ? 'false' : 'true');
        });
    }

    function toggle(key) {
        off.has(key) ? off.delete(key) : off.add(key);
        // tutup panel kalau warna yang sedang dibuka disembunyikan
        if (st && off.has((st.k[0] === 'h' ? '2:' : '1:') + st.k)) close();
        terapkan();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-toggle]').forEach(el => {
            el.addEventListener('click', () => toggle(el.dataset.toggle));
            if (el.tagName !== 'BUTTON') el.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(el.dataset.toggle); }
            });
        });
        document.querySelectorAll('.hd-bar').forEach(b =>
            b.addEventListener('click', () => open(b.dataset.bu, b.dataset.k, b.dataset.label)));
        $('hdClose').addEventListener('click', close);
        $('hdSearch').addEventListener('input', e => { if (st) { st.q = e.target.value; st.pg = 0; render(); } });
        $('hdPrev').addEventListener('click', () => { if (st) { st.pg--; render(); } });
        $('hdNext').addEventListener('click', () => { if (st) { st.pg++; render(); } });
        $('hdBody').addEventListener('click', e => {
            const tr = e.target.closest('tr[data-id]');
            if (tr && st) { st.detail = Number(tr.dataset.id); render(); }
        });
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape' || !st) return;
            if (st.detail != null) { st.detail = null; render(); } else close();
        });
    });
})();
</script>
@endpush