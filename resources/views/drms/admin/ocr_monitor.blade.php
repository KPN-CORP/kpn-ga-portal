@extends('layouts.app_car_sidebar')
@section('title', 'Monitor OCR')

@section('content')
@php
    $warna = [
        'hijau'  => 'bg-green-50 border-green-200 text-green-800',
        'kuning' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'merah'  => 'bg-red-50 border-red-200 text-red-800',
        'abu'    => 'bg-gray-50 border-gray-200 text-gray-700',
    ][$status[0]];
    $label = [
        'benar'  => ['Benar', 'bg-green-100 text-green-700'],
        'beda'   => ['Dikoreksi driver', 'bg-red-100 text-red-700'],
        'kosong' => ['Tidak terbaca', 'bg-yellow-100 text-yellow-700'],
        'gagal'  => ['Gagal diproses', 'bg-red-100 text-red-700'],
        'cek'    => ['Tidak wajar', 'bg-yellow-100 text-yellow-700'],
        'belum'  => ['Belum ada pembanding', 'bg-gray-100 text-gray-700'],
        'antre'  => ['Sedang diproses', 'bg-gray-100 text-gray-700'],
    ];
    $peran = ['start' => 'Km awal', 'finish' => 'Km akhir', 'sesudah' => 'Sesudah isi', 'struk' => 'Struk'];
    $angka = fn ($v, $d = 0) => rtrim(rtrim(number_format($v, $d, ',', '.'), $d ? '0' : ''), ',');
    $field = 'border border-gray-300 rounded-lg px-3 py-2 text-sm';
@endphp
<div class="container mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold">Monitor OCR</h1>
        <p class="text-gray-600 text-sm">Hasil baca foto odometer dan struk, dibandingkan dengan angka yang dikirim driver.</p>
    </div>

    <div class="border rounded-lg p-4 mb-4 {{ $warna }}" role="status">
        <p class="font-semibold">{{ $status[1] }}</p>
        <p class="text-sm">{{ $status[2] }}</p>
    </div>

    <form method="GET" action="{{ route('drms.admin.ocr-monitor') }}" class="bg-white rounded-lg shadow p-4 mb-4 flex flex-wrap gap-3 items-end">
        <div>
            <label for="periode" class="block text-xs font-medium text-gray-700 mb-1">Periode</label>
            <input type="text" id="periode" readonly class="{{ $field }} w-56 bg-white cursor-pointer" placeholder="Pilih tanggal">
            <input type="hidden" id="dari" name="dari" value="{{ $dari }}" aria-label="Dari tanggal" class="{{ $field }}">
            <input type="hidden" id="sampai" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal" class="{{ $field }}">
        </div>
        <div>
            <label for="jenis" class="block text-xs font-medium text-gray-700 mb-1">Jenis foto</label>
            <select id="jenis" name="jenis" class="{{ $field }}" onchange="this.form.submit()">
                @foreach(['' => 'Semua', 'odometer' => 'Odometer', 'receipt' => 'Struk'] as $k => $v)<option value="{{ $k }}" {{ $jenis === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="hasil" class="block text-xs font-medium text-gray-700 mb-1">Tampilkan</label>
            <select id="hasil" name="hasil" class="{{ $field }}" onchange="this.form.submit()">
                @foreach(['' => 'Semua hasil', 'benar' => 'Benar', 'beda' => 'Dikoreksi driver', 'kosong' => 'Tidak terbaca atau gagal', 'belum' => 'Belum ada pembanding'] as $k => $v)<option value="{{ $k }}" {{ $hasil === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
        </div>
    </form>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-4">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-xs text-gray-500">Foto masuk</p>
            <p class="text-2xl font-bold">{{ $ringkas['total'] }}</p>
            <p class="text-xs text-gray-500">
                @if($ringkas['antre']){{ $ringkas['antre'] }} masih antre @elseif($ringkas['detik'] !== null)umumnya selesai {{ $ringkas['detik'] }} detik @endif
            </p>
        </div>
        @foreach([
            'benar'  => ['Benar', 'text-green-600', 'sama dengan isian driver'],
            'beda'   => ['Dikoreksi driver', 'text-red-600', 'driver mengisi angka lain'],
            'kosong' => ['Tidak terbaca', 'text-yellow-600', 'termasuk gagal diproses'],
            'belum'  => ['Belum ada pembanding', 'text-gray-700', 'form belum dikirim'],
        ] as $k => [$judul, $teks, $ket])
            <a href="{{ route('drms.admin.ocr-monitor', ['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis, 'hasil' => $k]) }}" class="block bg-white rounded-lg shadow p-4 hover:bg-gray-50">
                <p class="text-xs text-gray-500">{{ $judul }}</p>
                <p class="text-2xl font-bold {{ $teks }}">{{ $ringkas[$k] }}</p>
                <p class="text-xs text-gray-500">{{ $ket }}</p>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase border-b">
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pengirim</th>
                    <th class="px-4 py-3">Foto</th>
                    <th class="px-4 py-3">Hasil OCR</th>
                    <th class="px-4 py-3">Isian driver</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftar as $j)
                    @php $r = $j->result ?? []; $n = $j->nilai; $isian = $n['isian']; $diubah = $n['awal'] && $n['awal'] != $isian; @endphp
                    <tr class="border-b align-top">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $j->created_at->isoFormat('D MMM Y HH:mm') }}<div class="text-xs text-gray-400">#{{ $j->id }}</div></td>
                        <td class="px-4 py-3">{{ $j->user->name ?? '-' }}<div class="text-xs text-gray-500">{{ $j->vehicle->plate_number ?? 'Kendaraan tidak tercatat' }}</div></td>
                        <td class="px-4 py-3">
                            @if($j->lokasiFoto())
                                <a href="{{ route('drms.admin.ocr-monitor.foto', $j->id) }}" target="_blank" rel="noopener" title="Buka foto ukuran penuh">
                                    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-ga-src="{{ route('drms.admin.ocr-monitor.foto', $j->id) }}" alt="Foto {{ $j->kind === 'odometer' ? 'odometer' : 'struk' }} #{{ $j->id }}" class="w-32 h-24 object-cover rounded border">
                                </a>
                            @else
                                <div class="text-xs text-gray-400">{{ isset($j->context['isian']) ? 'Foto sudah diganti atau dihapus' : 'Foto tidak disimpan' }}</div>
                            @endif
                            <div class="text-xs text-gray-500 mt-1">{{ $j->kind === 'odometer' ? 'Odometer' : 'Struk' }}@if($j->kind === 'odometer' && isset($j->context['isian'])) · {{ $peran[$j->context['isian']['peran']] ?? '' }}@endif</div>
                        </td>
                        <td class="px-4 py-3">
                            @if($j->status !== 'done')
                                -
                            @elseif($j->kind === 'odometer')
                                <span class="font-semibold">{{ isset($r['value']) ? $angka($r['value']) . ' km' : '-' }}</span>
                                @if(isset($r['last_km']))<div class="text-xs text-gray-500">km terakhir {{ $angka($r['last_km']) }}</div>@endif
                            @else
                                <span class="font-semibold">{{ isset($r['total']) ? 'Rp ' . $angka($r['total']) : 'Total -' }}</span>
                                <div class="text-xs text-gray-500">
                                    @if(isset($r['liters'])){{ $angka($r['liters'], 3) }} liter @endif
                                    @if(isset($r['kwh'])){{ $angka($r['kwh'], 2) }} kWh @endif
                                    {{ $r['fuel_type'] ?? '' }}
                                </div>
                            @endif
                            @if(!empty($r['raw']))
                                <details class="mt-1 text-xs text-gray-500">
                                    <summary class="cursor-pointer text-blue-600">Teks yang terbaca</summary>
                                    <div class="mt-1 max-w-md">{{ implode(' | ', $r['raw']) }}</div>
                                </details>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if(!$isian)
                                <span class="text-gray-400">-</span>
                            @elseif($j->kind === 'odometer')
                                <span class="font-semibold">{{ isset($isian['km']) ? $angka($isian['km']) . ' km' : 'Belum diisi' }}</span>
                                @if($diubah && isset($n['awal']['km']))<div class="text-xs text-gray-500">awalnya dikirim {{ $angka($n['awal']['km']) }} km</div>@endif
                            @else
                                <span class="font-semibold">{{ isset($isian['total']) ? 'Rp ' . $angka($isian['total']) : 'Belum diisi' }}</span>
                                @if(isset($isian['jumlah']))<div class="text-xs text-gray-500">{{ $angka($isian['jumlah'], 2) }} liter/kWh</div>@endif
                                @if($diubah)<div class="text-xs text-gray-500">awalnya dikirim Rp {{ $angka($n['awal']['total'] ?? 0) }}, {{ $angka($n['awal']['jumlah'] ?? 0, 2) }} liter/kWh</div>@endif
                            @endif
                            @if(($j->context['isian']['log'] ?? '') === 'trip' && $j->logIsian?->needsRevision())
                                <div class="text-xs text-red-700 mt-1 max-w-xs">Diminta revisi admin: {{ $j->logIsian->verification_notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium {{ $label[$n['kode']][1] }}">{{ $label[$n['kode']][0] }}</span>
                            @foreach($n['catatan'] as $m)<div class="text-xs text-gray-600 mt-1 max-w-xs">{{ $m }}</div>@endforeach
                            @if($n['kode'] === 'belum')
                                <div class="text-xs text-gray-600 mt-1 max-w-xs">{{ $j->image_path ? 'Form belum dikirim, atau driver mengganti fotonya.' : 'Foto lama, isian driver belum dicatat.' }}</div>
                            @elseif($n['kode'] === 'gagal' && $j->error)
                                <div class="text-xs text-gray-600 mt-1 max-w-xs" style="overflow-wrap:anywhere">{{ $j->error }}</div>
                            @endif
                            @if($j->score !== null)<div class="text-xs text-gray-400 mt-1">Keyakinan {{ round($j->score * 100) }}%</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada foto untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftar->links() }}</div>
    <p class="text-xs text-gray-500 mt-4">"Benar" berarti angka OCR sama dengan yang dikirim driver. Driver bisa saja tidak memeriksa saran OCR, jadi cocokkan dengan fotonya bila ragu.</p>
</div>
{{-- Periode: satu kalender, klik tanggal awal lalu tanggal akhir (flatpickr, sama dengan halaman messenger) --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/l10n/id.min.js"></script>
<script>
(function () {
    var input = document.getElementById('periode'), dari = document.getElementById('dari'), sampai = document.getElementById('sampai');

    // Kalender gagal dimuat (CDN terblokir): pakai dua kolom tanggal bawaan browser
    if (typeof flatpickr === 'undefined') {
        input.style.display = 'none';
        [dari, sampai].forEach(function (i) { i.type = 'date'; i.addEventListener('change', function () { i.form.submit(); }); });
        return;
    }

    var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function tgl(d) { return d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear(); }
    function label(a, b) { return a.getTime() === b.getTime() ? tgl(a) : tgl(a) + ' – ' + tgl(b); }
    function hari(mundur) { var d = new Date(); return new Date(d.getFullYear(), d.getMonth(), d.getDate() - mundur); }

    flatpickr(input, {
        mode: 'range',
        dateFormat: 'Y-m-d',
        maxDate: 'today',
        locale: flatpickr.l10ns.id ? 'id' : 'default',
        defaultDate: [dari.value, sampai.value],
        onReady: function (sel, str, inst) {
            var bar = document.createElement('div');
            bar.className = 'grid grid-cols-2 gap-2 p-2 border-t border-gray-100';
            var kini = hari(0);
            [
                ['Hari ini', hari(0), hari(0)],
                ['7 hari terakhir', hari(6), hari(0)],
                ['30 hari terakhir', hari(29), hari(0)],
                ['Bulan ini', new Date(kini.getFullYear(), kini.getMonth(), 1), hari(0)]
            ].forEach(function (p) {
                var b = document.createElement('button');
                b.type = 'button'; b.textContent = p[0];
                b.className = 'h-9 text-xs font-semibold text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100';
                b.addEventListener('click', function () { inst.setDate([p[1], p[2]], true); inst.close(); });
                bar.appendChild(b);
            });
            inst.calendarContainer.appendChild(bar);
        },
        // Dipanggil setelah nilai input diisi flatpickr, jadi teksnya diganti di sini
        onValueUpdate: function (sel) { if (sel.length) input.value = label(sel[0], sel[1] || sel[0]); },
        onClose: function (sel, str, inst) {
            if (!sel.length) return;
            var a = inst.formatDate(sel[0], 'Y-m-d'), b = inst.formatDate(sel[1] || sel[0], 'Y-m-d'); // satu tanggal = satu hari
            if (a === dari.value && b === sampai.value) { inst.setDate([a, b], true); return; }
            dari.value = a; sampai.value = b;
            input.form.submit();
        }
    });
    var d = input._flatpickr.selectedDates;
    if (d.length) input.value = label(d[0], d[1] || d[0]);
})();
</script>
{{-- Foto yang salinan Cloud-nya sudah dihapus diambil dari server Local, lalu tampil sendiri --}}
@include('files.loader')
@endsection
