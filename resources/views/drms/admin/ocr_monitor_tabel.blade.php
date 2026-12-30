{{-- Tabel ringkasan Monitor OCR & QWEN. Setiap angka bisa diklik untuk menyaring Daftar Foto (?pilih=). --}}
@php
    $t = $tabel;
    $namaPembaca = ['ocr' => 'OCR', 'ai' => 'QWEN'];
    $namaBagian  = ['km' => 'Odometer (km)', 'total' => 'Struk: total rupiah', 'jumlah' => 'Struk: liter/kWh'];
    $namaTahap   = ['semua' => 'Foto Masuk', 'selesai' => 'Selesai Dibaca', 'tunggu' => 'Menunggu', 'gagal' => 'Gagal Dibaca', 'tanpa_foto' => 'Foto Tidak Tersedia', 'lewat' => 'Dilewati'];
    $namaBaca    = ['semua' => 'Foto', 'terbaca' => 'Terbaca', 'kosong' => 'Tidak Terbaca', 'cocok' => 'Cocok', 'beda' => 'Berbeda', 'tanpa' => 'Tanpa Pembanding'];
    $namaPola    = [
        'driver' => ['OCR dan QWEN sama, driver berbeda', 'Cek dulu: kemungkinan driver salah input'],
        'beda'   => ['Tidak ada yang cocok dengan driver', 'Cek fotonya: bisa buram, salah foto, atau salah input'],
        'ai'     => ['Hanya QWEN yang cocok', 'QWEN membantu, OCR meleset atau tidak terbaca'],
        'ocr'    => ['Hanya OCR yang cocok', 'QWEN meleset atau tidak terbaca'],
        'sama'   => ['Ketiganya sama', 'Tidak perlu dicek'],
    ];
    $namaBelajar = ['bahan' => 'Struk bahan belajar OCR', 'terisi' => 'Struk terisi dari hasil belajar'];

    // Nama pilihan yang sedang aktif, dipakai judul Daftar Foto
    $x = explode('.', $pilih);
    $namaPilih = match ($x[0]) {
        'tahap'   => $namaPembaca[$x[1]] . ', ' . $namaTahap[$x[2]],
        'baca'    => $namaBagian[$x[1]] . ', ' . $namaPembaca[$x[2]] . ' ' . $namaBaca[$x[3]],
        'pola'    => $namaBagian[$x[1]] . ', ' . $namaPola[$x[2]][0],
        'belajar' => $namaBelajar[$x[1]],
        default   => '',
    };

    // Sel angka: 0 tidak bisa diklik
    $sel = function (string $kunci, int $n, string $warna = 'text-blue-700') use ($param, $pilih) {
        if ($n === 0) {
            return new \Illuminate\Support\HtmlString('<span class="text-gray-400">0</span>');
        }
        $aktif = $pilih === $kunci ? ' ring-2 ring-blue-400 bg-blue-50' : '';

        return new \Illuminate\Support\HtmlString('<a href="' . e(route('drms.admin.ocr-monitor', $param + ['pilih' => $kunci])) . '#daftar" title="Lihat fotonya" class="inline-block px-2 py-0.5 rounded font-semibold underline hover:bg-blue-50 ' . $warna . $aktif . '">' . $n . '</a>');
    };
    $kecocokan = fn (array $k) => $k['persen'] === null ? '-' : $k['persen'] . '%';
    $th = 'px-4 py-2 text-right';
    $td = 'px-4 py-2 text-right whitespace-nowrap';
@endphp

{{-- 1. Foto masuk --}}
<div class="bg-white rounded-lg shadow mb-4 overflow-x-auto">
    <div class="px-4 pt-4 pb-2">
        <h2 class="font-semibold">1. Foto yang Dibaca</h2>
        <p class="text-xs text-gray-500">Klik angka di tabel mana pun untuk melihat fotonya di Daftar Foto.
            @if($t['detikOcr'] !== null) Waktu baca per foto: OCR sekitar {{ max(1, $t['detikOcr']) }} detik sejak foto dikirim{{ $t['detik'] ? ', QWEN sekitar ' . $t['detik'] . ' detik' . ($t['model'] ? ' (model ' . $t['model'] . ')' : '') : '' }}. @endif</p>
    </div>
    <table class="min-w-full text-sm">
        <thead><tr class="text-xs text-gray-500 border-b">
            <th class="px-4 py-2 text-left">Pembaca</th>
            @foreach($namaTahap as $nama)<th class="{{ $th }}">{{ $nama }}</th>@endforeach
        </tr></thead>
        <tbody>
        @foreach($namaPembaca as $p => $nama)
            <tr class="border-b">
                <td class="px-4 py-2 font-semibold">{{ $nama }}</td>
                @foreach($namaTahap as $k => $_)<td class="{{ $td }}">{{ $sel("tahap.$p.$k", $t['angka']["tahap.$p.$k"]) }}</td>@endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="px-4 py-2 text-xs text-gray-500">Dilewati: OCR gagal membaca karena kendala teknis, jadi fotonya tidak diteruskan ke QWEN.</p>
</div>

@if($t['dibaca'] === 0)
    <div class="bg-white rounded-lg shadow p-4 mb-4 text-sm text-gray-600">Belum ada foto yang sudah dibaca OCR dan QWEN pada periode ini, jadi akurasi dan perbandingannya belum bisa ditampilkan.</div>
@else
{{-- 2. Akurasi baca --}}
<div class="bg-white rounded-lg shadow mb-4 overflow-x-auto">
    <div class="px-4 pt-4 pb-2">
        <h2 class="font-semibold">2. Akurasi Baca OCR dan QWEN</h2>
        <p class="text-xs text-gray-500">Dari {{ $t['dibaca'] }} foto yang sudah dibaca keduanya, supaya perbandingannya adil. Terbaca berarti ada angka yang ditemukan, belum tentu benar.</p>
    </div>
    <table class="min-w-full text-sm">
        <thead><tr class="text-xs text-gray-500 border-b">
            <th class="px-4 py-2 text-left">Yang dibaca</th><th class="px-4 py-2 text-left">Pembaca</th>
            @foreach($namaBaca as $nama)<th class="{{ $th }}">{{ $nama }}</th>@endforeach
            <th class="{{ $th }}">Cocok dengan Driver Submit</th>
        </tr></thead>
        <tbody>
        @foreach($namaBagian as $b => $judul)
            @foreach($namaPembaca as $p => $nama)
                @php $k = $t['persen']["$b.$p"]; @endphp
                <tr class="{{ $p === 'ai' ? 'border-b' : '' }}">
                    @if($p === 'ocr')<td rowspan="2" class="px-4 py-2 font-semibold align-top border-b">{{ $judul }}</td>@endif
                    <td class="px-4 py-2">{{ $nama }}</td>
                    @foreach($namaBaca as $s => $_)
                        <td class="{{ $td }}">{{ $sel("baca.$b.$p.$s", $t['angka']["baca.$b.$p.$s"], ['cocok' => 'text-green-700', 'beda' => 'text-orange-700', 'kosong' => 'text-yellow-700'][$s] ?? 'text-blue-700') }}</td>
                    @endforeach
                    <td class="{{ $td }}"><span class="font-semibold">{{ $kecocokan($k) }}</span>@if($k['dari']) <span class="text-xs text-gray-500">{{ $k['cocok'] }} dari {{ $k['dari'] }}</span>@endif</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
    <p class="px-4 py-2 text-xs text-gray-500">Persentase dihitung dari angka yang diisi driver; yang tidak terbaca dihitung tidak cocok. Driver bisa salah input atau langsung memakai saran OCR, jadi cocok dengan driver belum tentu sama dengan foto.@if($t['bukan']) Baris liter/kWh tidak menghitung {{ $t['bukan'] }} foto bukti bayar QRIS/EDC (Bukan Struk BBM).@endif</p>
    <p class="px-4 pb-3 text-xs text-gray-500">OCR belajar dari {{ $sel('belajar.bahan', $t['bahan']) }} struk yang dikirim driver pada periode ini; {{ $sel('belajar.terisi', $t['terisi']) }} struk terisi dari hasil belajar.</p>
</div>

{{-- 3. Perbandingan --}}
<div class="bg-white rounded-lg shadow mb-4 overflow-x-auto">
    <div class="px-4 pt-4 pb-2">
        <h2 class="font-semibold">3. Perbandingan OCR, QWEN, dan Driver</h2>
        <p class="text-xs text-gray-500">Hanya angka yang diisi driver. Baris teratas paling perlu dicek.</p>
    </div>
    <table class="min-w-full text-sm">
        <thead><tr class="text-xs text-gray-500 border-b">
            <th class="px-4 py-2 text-left">Hasil perbandingan</th>
            @foreach($namaBagian as $nama)<th class="{{ $th }}">{{ $nama }}</th>@endforeach
            <th class="px-4 py-2 text-left">Artinya</th>
        </tr></thead>
        <tbody>
        @foreach($namaPola as $k => [$nama, $arti])
            <tr class="border-b">
                <td class="px-4 py-2 font-semibold">{{ $nama }}</td>
                @foreach($namaBagian as $b => $_)<td class="{{ $td }}">{{ $sel("pola.$b.$k", $t['angka']["pola.$b.$k"], in_array($k, ['driver', 'beda'], true) ? 'text-orange-700' : ($k === 'sama' ? 'text-green-700' : 'text-blue-700')) }}</td>@endforeach
                <td class="px-4 py-2 text-xs text-gray-600">{{ $arti }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

<div id="daftar" class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
    <h2 class="font-semibold">Daftar Foto <span class="text-sm font-normal text-gray-500">({{ $daftar->total() }} foto)</span></h2>
    @if($pilih)
        <p class="text-sm text-gray-700">Menampilkan: <strong>{{ $namaPilih }}</strong>
            <a href="{{ route('drms.admin.ocr-monitor', $param) }}#daftar" class="ml-2 text-blue-700 hover:underline">Tampilkan semua</a></p>
    @endif
</div>
