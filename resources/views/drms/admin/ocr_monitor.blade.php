@extends('layouts.app_car_sidebar')
@section('title', 'Monitor OCR & QWEN')

@section('content')
@php
    $warna = [
        'hijau'  => 'bg-green-50 border-green-200 text-green-800',
        'kuning' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'merah'  => 'bg-red-50 border-red-200 text-red-800',
        'abu'    => 'bg-gray-50 border-gray-200 text-gray-700',
    ][$status[0]];
    // Label penilaian per foto (kode dari Ocr_Job::penilaian())
    $label = [
        'benar'  => ['Cocok', 'bg-green-100 text-green-700'],
        'beda'   => ['Input Driver Berbeda', 'bg-orange-100 text-orange-700'],
        'kosong' => ['Tidak Terbaca', 'bg-yellow-100 text-yellow-700'],
        'cek'    => ['Perlu Ditinjau', 'bg-orange-100 text-orange-700'],
        'gagal'  => ['Gagal Dibaca', 'bg-red-100 text-red-700'],
        'belum'  => ['Tidak Dikirim Driver', 'bg-slate-100 text-slate-700'],
        'antre'  => ['Sedang Dibaca', 'bg-gray-100 text-gray-700'],
    ];
    // Kartu ringkasan & filter: [judul, penjelasan singkat, warna angka]
    $kartu = [
        'benar'  => ['OCR Cocok', 'Hasil OCR cocok dengan input driver', 'text-green-600'],
        'beda'   => ['Input Driver Berbeda', 'Input driver tidak sama dengan hasil OCR, cek fotonya', 'text-orange-600'],
        'kosong' => ['OCR Tidak Terbaca', 'OCR tidak menemukan angka di foto', 'text-yellow-600'],
        'cek'    => ['OCR Perlu Ditinjau', 'Angka OCR terbaca, tetapi tidak wajar', 'text-orange-600'],
        'gagal'  => ['OCR Gagal Dibaca', 'Terjadi kendala teknis saat OCR membaca', 'text-red-600'],
        'belum'  => ['Tidak Dikirim Driver', 'OCR berhasil membaca, tetapi fotonya tidak dikirim', 'text-slate-700'],
        'antre'  => ['OCR Sedang Membaca', 'OCR masih memproses foto', 'text-gray-700'],
    ];
    // Kartu "Sedang Dibaca" hanya tampil bila ada isinya
    if (($ringkas['antre'] ?? 0) === 0 && $hasil !== 'antre') {
        unset($kartu['antre']);
    }
    // Label hasil baca AI per foto (kode dari Ocr_Job::penilaianAi())
    $labelAi = [
        'benar'      => ['Cocok', 'bg-green-100 text-green-700'],
        'beda'       => ['Input Driver Berbeda', 'bg-orange-100 text-orange-700'],
        'kosong'     => ['Tidak Terbaca', 'bg-yellow-100 text-yellow-700'],
        'tanpa'      => ['Tanpa Pembanding', 'bg-slate-100 text-slate-700'],
        'proses'     => ['Sedang Dibaca', 'bg-gray-100 text-gray-700'],
        'belum'      => ['Menunggu Giliran', 'bg-gray-100 text-gray-500'],
        'gagal'      => ['Gagal Dibaca', 'bg-red-100 text-red-700'],
        'tanpa_foto' => ['Foto Tidak Tersedia', 'bg-gray-100 text-gray-500'],
    ];
    // Asal foto (kode dari Ocr_Job::asalForm())
    $labelAsal = [
        'trip'    => ['Log Perjalanan', 'bg-blue-100 text-blue-800'],
        'bbm'     => ['Pengisian BBM', 'bg-slate-100 text-slate-700'],
        'charger' => ['Pengisian Charger', 'bg-teal-100 text-teal-700'],
        'isi'     => ['Pengisian BBM/Charger', 'bg-slate-100 text-slate-700'],
    ];
    $peran = ['start' => 'Km awal', 'finish' => 'Km akhir', 'sesudah' => 'Sesudah isi', 'struk' => 'Struk'];
    $angka = fn ($v, $d = 0) => rtrim(rtrim(number_format($v, $d, ',', '.'), $d ? '0' : ''), ',');
    $field = 'border border-gray-300 rounded-lg px-3 py-2 text-sm';
@endphp
<div class="container mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold">Monitor OCR &amp; QWEN</h1>
        <p class="text-gray-600 text-sm">Hasil baca foto odometer dan struk BBM, dibandingkan dengan angka yang di-submit driver.</p>
        <p class="text-gray-500 text-xs mt-1">Urutan: OCR membaca foto dan mengisi saran di form, driver memeriksa dan mengirim angka, lalu QWEN membaca foto yang sama di belakang layar sebagai pembanding ketiga. Hasil QWEN hanya dicatat di halaman ini dan tidak mengubah isian driver.</p>
    </div>

    <div class="border rounded-lg p-4 mb-4 {{ $warna }}" role="status">
        <p class="font-semibold">{{ $status[1] }}</p>
        <p class="text-sm">{{ $status[2] }}</p>
    </div>

    @if($mulai)
        {{-- Pembatas uji coba: sebelum tanggal ini input driver belum dicatat, jadi tidak ada pembanding --}}
        <div class="border border-blue-200 bg-blue-50 text-blue-900 rounded-lg p-4 mb-4">
            <p class="font-semibold">Uji coba dengan pembanding dimulai {{ $mulai->isoFormat('D MMM Y, HH:mm') }}</p>
            <p class="text-sm">Sejak saat itu, angka hasil baca OCR dibandingkan dengan submit driver. Foto sebelum waktu tersebut belum memiliki pembanding, sehingga tidak dinilai dan tidak dihitung dalam ringkasan.</p>
            @if($mulaiQwen)
                <p class="font-semibold mt-3">QWEN mulai membaca {{ $mulaiQwen->isoFormat('D MMM Y, HH:mm') }}</p>
                <p class="text-sm">QWEN membaca foto yang sama setelah OCR, termasuk foto sejak {{ $mulai->isoFormat('D MMM Y') }} yang masuk sebelum QWEN aktif (dibaca bertahap). Hasilnya dibandingkan dengan submit driver memakai aturan yang sama dengan OCR.</p>
            @else
                <p class="font-semibold mt-3">QWEN belum mulai membaca</p>
                <p class="text-sm">Tanggal mulai QWEN akan tampil otomatis di sini setelah foto pertama selesai dibaca.</p>
            @endif
            @if($ringkas['lama'] > 0 && $hasil !== 'lama')
                <a href="{{ route('drms.admin.ocr-monitor', $param + ['hasil' => 'lama']) }}" class="inline-block mt-2 text-sm font-semibold text-blue-700 hover:underline">Lihat {{ $ringkas['lama'] }} foto sebelum pembanding</a>
            @elseif($hasil === 'lama')
                <a href="{{ route('drms.admin.ocr-monitor', $param) }}" class="inline-block mt-2 text-sm font-semibold text-blue-700 hover:underline">Kembali ke hasil uji coba</a>
            @endif
        </div>
    @endif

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
        @php
            // Data pencarian driver & mobil (kotak ketik + saran, sama seperti filter Kendaraan di Log BBM)
            $dataDriver = $opsiDriver->map(fn ($u) => ['id' => $u->id, 'label' => $u->name])->values();
            $dataKendaraan = $opsiKendaraan->map(fn ($v) => ['id' => $v->id, 'label' => trim($v->plate_number . ($v->type ? ' - ' . $v->type : ''))])->values();
        @endphp
        <div class="relative">
            <label for="driver_cari" class="block text-xs font-medium text-gray-700 mb-1">👤 Driver</label>
            <input type="text" id="driver_cari" autocomplete="off" placeholder="Ketik nama driver..."
                   value="{{ optional($dataDriver->firstWhere('id', $driver))['label'] }}" class="{{ $field }} w-56">
            <input type="hidden" name="driver" id="driver" value="{{ $driver }}">
            <div id="driver_saran" class="hidden absolute z-20 mt-1 w-full min-w-[14rem] bg-white border rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
        </div>
        <div class="relative">
            <label for="kendaraan_cari" class="block text-xs font-medium text-gray-700 mb-1">🚗 Kendaraan</label>
            <input type="text" id="kendaraan_cari" autocomplete="off" placeholder="Ketik plat nomor / tipe..."
                   value="{{ optional($dataKendaraan->firstWhere('id', $kendaraan))['label'] }}" class="{{ $field }} w-56">
            <input type="hidden" name="kendaraan" id="kendaraan" value="{{ $kendaraan }}">
            <div id="kendaraan_saran" class="hidden absolute z-20 mt-1 w-full min-w-[14rem] bg-white border rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
        </div>
        <div>
            <label for="hasil" class="block text-xs font-medium text-gray-700 mb-1">Tampilkan</label>
            <select id="hasil" name="hasil" class="{{ $field }}" onchange="this.form.submit()">
                <option value="" {{ $hasil === '' ? 'selected' : '' }}>Semua hasil</option>
                @foreach($kartu as $k => [$judul])<option value="{{ $k }}" {{ $hasil === $k ? 'selected' : '' }}>{{ $judul }}</option>@endforeach
                @if($mulai)<option value="lama" {{ $hasil === 'lama' ? 'selected' : '' }}>Sebelum pembanding</option>@endif
            </select>
        </div>
        @if($driver || $kendaraan)
            <a href="{{ route('drms.admin.ocr-monitor', array_diff_key($param, ['driver' => 1, 'kendaraan' => 1])) }}" class="text-sm text-blue-700 hover:underline self-center">Hapus filter driver &amp; mobil</a>
        @endif
    </form>

    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-7 gap-4 mb-4">
        <a href="{{ route('drms.admin.ocr-monitor', $param) }}" class="block bg-white rounded-lg shadow p-4 hover:bg-gray-50 {{ $hasil === '' ? 'ring-2 ring-blue-400' : '' }}">
            <p class="text-xs font-semibold text-gray-700">Total Foto</p>
            <p class="text-2xl font-bold">{{ $ringkas['total'] }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $mulai ? 'Dibaca OCR sejak ada pembanding' : 'Dikirim ke OCR pada periode ini' }}</p>
        </a>
        @foreach($kartu as $k => [$judul, $ket, $teks])
            <a href="{{ route('drms.admin.ocr-monitor', $param + ['hasil' => $k]) }}" class="block bg-white rounded-lg shadow p-4 hover:bg-gray-50 {{ $hasil === $k ? 'ring-2 ring-blue-400' : '' }}">
                <p class="text-xs font-semibold text-gray-700">{{ $judul }}</p>
                <p class="text-2xl font-bold {{ $teks }}">{{ $ringkas[$k] }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $ket }}</p>
            </a>
        @endforeach
    </div>

    @php $ra = $ringkasAi; @endphp
    <div class="bg-white rounded-lg shadow p-4 mb-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 class="font-semibold">Analisis QWEN (uji coba)</h2>
            <p class="text-xs text-gray-500">
                {{ $ra['dibaca'] }} foto sudah dibaca QWEN @if($ra['menunggu']) · {{ $ra['menunggu'] }} menunggu giliran @endif
                @if($ra['model']) · model {{ $ra['model'] }} @endif
                @if($ra['detik']) · rata-rata {{ $ra['detik'] }} detik per foto di server kantor (CPU) @endif
            </p>
        </div>
        @if($ra['banding'] === 0)
            <p class="text-sm text-gray-600">Belum ada foto yang dibaca QWEN dan punya submit driver sebagai pembanding pada periode ini.</p>
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
                <div>
                    <p class="text-xs font-semibold text-gray-700">OCR Cocok</p>
                    <p class="text-2xl font-bold text-blue-700">{{ $ra['ocrPersen'] }}%</p>
                    <p class="text-xs text-gray-500">{{ $ra['ocrBenar'] }} dari {{ $ra['banding'] }} foto yang sama</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-700">QWEN Cocok</p>
                    <p class="text-2xl font-bold text-purple-700">{{ $ra['aiPersen'] }}%</p>
                    <p class="text-xs text-gray-500">{{ $ra['aiBenar'] }} dari {{ $ra['banding'] }} foto yang sama</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-700">OCR + QWEN</p>
                    <p class="text-2xl font-bold text-green-700">{{ $ra['bersama'] }}%</p>
                    <p class="text-xs text-gray-500">Minimal salah satu cocok dengan input driver</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-700">Terbantu QWEN</p>
                    <p class="text-2xl font-bold text-green-700">{{ $ra['diselamatkan'] }}</p>
                    <p class="text-xs text-gray-500">dari {{ $ra['ocrGagal'] }} foto yang OCR-nya tidak terbaca / beda, tetapi QWEN sama dengan driver</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-700">QWEN Beda tapi Lolos Cek</p>
                    <p class="text-2xl font-bold text-orange-600">{{ $ra['salahLolos'] }}</p>
                    <p class="text-xs text-gray-500">Angkanya wajar tetapi beda dengan driver, cek fotonya</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-700">Kemungkinan Driver Salah Input</p>
                    <p class="text-2xl font-bold text-orange-600">{{ $ra['driverSalah'] }}</p>
                    <p class="text-xs text-gray-500">OCR dan QWEN membaca angka sama, berbeda dari driver</p>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3">Semua persentase dihitung dari {{ $ra['banding'] }} foto yang sama: sudah dibaca OCR dan QWEN, dan punya submit driver sebagai pembanding. Persentase ini menunjukkan kecocokan dengan driver, bukan ketepatan membaca foto, karena driver juga bisa salah input.</p>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase border-b">
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Driver &amp; Kendaraan</th>
                    <th class="px-4 py-3">Foto</th>
                    <th class="px-4 py-3">Hasil Baca OCR</th>
                    <th class="px-4 py-3">Submit Driver</th>
                    <th class="px-4 py-3">Hasil Baca QWEN</th>
                    <th class="px-4 py-3">Penilaian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftar as $j)
                    @php
                        $r = $j->result ?? []; $n = $j->nilai; $isian = $n['isian']; $diubah = $n['awal'] && $n['awal'] != $isian;
                        $sebelumPembanding = $mulai && $j->created_at->lt($mulai);
                    @endphp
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
                            @php $asal = $labelAsal[$j->asalForm()] ?? ['Asal form tidak tercatat', 'bg-gray-100 text-gray-500']; @endphp
                            <div class="mt-1"><span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium {{ $asal[1] }}">{{ $asal[0] }}</span></div>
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
                            @if(($r['source'] ?? null) === 'ai')
                                <div class="mt-1"><span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700" title="OCR tidak menemukan angkanya, lalu dibaca AI cadangan">Dibantu AI</span></div>
                            @elseif(($r['source'] ?? null) === 'belajar')
                                <div class="mt-1"><span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-700" title="Parser tidak menemukan angkanya, lalu diisi dari pola yang dipelajari dari struk yang sudah dikirim driver">Dari pola belajar</span></div>
                            @endif
                            @if(!empty($r['raw']))
                                <details class="mt-1 text-xs text-gray-500">
                                    <summary class="cursor-pointer text-blue-600">Teks yang dibaca OCR</summary>
                                    <div class="mt-1 max-w-md">{{ implode(' | ', $r['raw']) }}</div>
                                </details>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if(!$isian)
                                <span class="text-gray-400">-</span>
                            @elseif($j->kind === 'odometer')
                                <span class="font-semibold">{{ isset($isian['km']) ? $angka($isian['km']) . ' km' : 'Belum diisi' }}</span>
                                @if($diubah && isset($n['awal']['km']))<div class="text-xs text-gray-500">Semula diinput {{ $angka($n['awal']['km']) }} km, lalu dikoreksi</div>@endif
                            @else
                                <span class="font-semibold">{{ isset($isian['total']) ? 'Rp ' . $angka($isian['total']) : 'Belum diisi' }}</span>
                                @if(isset($isian['jumlah']))<div class="text-xs text-gray-500">{{ $angka($isian['jumlah'], 2) }} liter/kWh</div>@endif
                                @if($diubah)<div class="text-xs text-gray-500">Semula diinput Rp {{ $angka($n['awal']['total'] ?? 0) }}, {{ $angka($n['awal']['jumlah'] ?? 0, 2) }} liter/kWh, lalu dikoreksi</div>@endif
                            @endif
                            @if(($j->context['isian']['log'] ?? '') === 'trip' && $j->logIsian?->isRejected())
                                <div class="text-xs text-red-700 mt-1 max-w-xs">Ditolak admin: {{ $j->logIsian->verification_notes }}</div>
                            @endif
                            @if(($j->context['isian']['log'] ?? '') === 'trip' && $j->logIsian?->needsRevision())
                                <div class="text-xs text-red-700 mt-1 max-w-xs">Admin meminta revisi: {{ $j->logIsian->verification_notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php $na = $j->nilaiAi; $aa = $na['angka']; @endphp
                            @if($j->status !== 'done')
                                <span class="text-gray-400">-</span>
                            @else
                                @if($aa)
                                    @if($j->kind === 'odometer')
                                        <span class="font-semibold">{{ $aa['km'] !== null ? $angka($aa['km']) . ' km' : '-' }}</span>
                                    @else
                                        <span class="font-semibold">{{ $aa['total'] !== null ? 'Rp ' . $angka($aa['total']) : 'Total -' }}</span>
                                        @if($aa['jumlah'] !== null)<div class="text-xs text-gray-500">{{ $angka($aa['jumlah'], 2) }} liter/kWh</div>@endif
                                    @endif
                                @endif
                                @if(!$aa)<span class="text-gray-400">-</span>@endif
                                @if($na['detik'])<div class="text-xs text-gray-400 mt-1">{{ $angka($na['detik'], 1) }} detik</div>@endif
                                @if(!empty($j->context['ai']['mentah']))
                                    <details class="mt-1 text-xs text-gray-500">
                                        <summary class="cursor-pointer text-blue-600">Jawaban QWEN</summary>
                                        <div class="mt-1 max-w-xs" style="overflow-wrap:anywhere">{{ $j->context['ai']['mentah'] }}</div>
                                    </details>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1">OCR</div>
                            @if($sebelumPembanding)
                                {{-- Foto sebelum uji coba: tidak dinilai --}}
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">Sebelum Pembanding</span>
                                <div class="text-xs text-gray-600 mt-1 max-w-xs">Submit driver belum dicatat saat foto ini dibaca, jadi hasilnya tidak dinilai.</div>
                            @else
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium {{ $label[$n['kode']][1] }}">{{ $label[$n['kode']][0] }}</span>
                                @foreach($n['catatan'] as $m)<div class="text-xs text-gray-600 mt-1 max-w-xs">{{ $m }}</div>@endforeach
                                @if($n['kode'] === 'belum')
                                    <div class="text-xs text-gray-600 mt-1 max-w-xs">
                                        @if($j->diganti)
                                            OCR berhasil membaca foto ini, tetapi driver mengambil ulang foto dan mengirim foto yang lain.
                                        @elseif(isset($j->context['isian']))
                                            OCR berhasil membaca, tetapi driver mengirim form tanpa mengisi angka ini.
                                        @elseif($j->image_path)
                                            OCR berhasil membaca, tetapi driver tidak mengirim form dengan foto ini.
                                        @else
                                            Foto lama: submit driver tidak tercatat.
                                        @endif
                                    </div>
                                @elseif($n['kode'] === 'gagal' && $j->error)
                                    <div class="text-xs text-gray-600 mt-1 max-w-xs" style="overflow-wrap:anywhere">{{ $j->error }}</div>
                                @endif
                            @endif
                            @if($j->score !== null)<div class="text-xs text-gray-400 mt-1">Tingkat keyakinan OCR {{ round($j->score * 100) }}%</div>@endif
                            @if($j->status === 'done')
                                <div class="text-xs font-semibold text-gray-500 mt-3 mb-1 pt-2 border-t">QWEN</div>
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium {{ $labelAi[$na['kode']][1] }}">{{ $labelAi[$na['kode']][0] }}</span>
                                @if($na['catatan'])<div class="text-xs text-gray-600 mt-1 max-w-xs" style="overflow-wrap:anywhere">{{ $na['catatan'] }}</div>@endif
                                @if($na['wajar'] === false && $na['kode'] !== 'beda')<div class="text-xs text-orange-700 mt-1 max-w-xs">Angka QWEN tidak wajar (ditolak pemeriksa kewajaran).</div>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Tidak ada foto untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftar->links() }}</div>
    <div class="text-xs text-gray-500 mt-4 space-y-1">
        <p>Kolom <strong>Penilaian</strong> punya dua bagian: <strong>OCR</strong> dan <strong>QWEN</strong>, masing-masing dibandingkan dengan submit driver dengan aturan yang sama.</p>
        <p><strong>Cocok</strong> berarti angka hasil baca sama dengan input driver; selisih sangat kecil (misalnya pembulatan) tetap dianggap sama.</p>
        <p><strong>Input Driver Berbeda</strong> berarti input driver tidak sama dengan hasil baca: bisa driver salah input, bisa juga salah baca. Cocokkan dengan foto. Bila OCR dan QWEN membaca angka yang sama tetapi berbeda dari driver, kemungkinan besar driver yang salah input.</p>
        <p>Driver bisa langsung memakai saran OCR tanpa memeriksanya, jadi hasil <strong>Cocok</strong> tetap perlu dicocokkan dengan foto bila ragu. QWEN tidak bisa terpengaruh hal ini karena hasilnya tidak pernah ditampilkan ke driver.</p>
        <p><strong>Hasil Baca QWEN</strong> adalah pembaca ketiga untuk evaluasi: QWEN membaca foto yang sama setelah OCR, tanpa diberi tahu km terakhir maupun submit driver, lalu hasilnya dibandingkan dengan submit driver. Hasil QWEN tidak mengisi form dan tidak mengubah data.</p>
    </div>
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
{{-- Filter Driver & Kendaraan: ketik untuk mencari, klik saran untuk menerapkan filter --}}
<script>
(function () {
    // Cocokkan per kata (urutan bebas); plat juga cocok tanpa spasi. Sama dengan filter Log BBM.
    function cocok(label, q) {
        var l = label.toLowerCase(), rapat = l.replace(/\s+/g, '');
        return q.split(/\s+/).filter(Boolean).every(function (t) { return l.indexOf(t) >= 0 || rapat.indexOf(t) >= 0; });
    }

    function pasang(idCari, idNilai, idSaran, data, labelSemua) {
        var cari = document.getElementById(idCari), nilai = document.getElementById(idNilai), saran = document.getElementById(idSaran);
        var awal = cari.value;
        // Nilai filter saat halaman dimuat. Jangan pakai nilai.defaultValue: pada input hidden,
        // mengubah .value ikut mengubah defaultValue, sehingga form tidak pernah terkirim.
        var nilaiAwal = String(nilai.value);

        function tutup() { saran.innerHTML = ''; saran.classList.add('hidden'); }
        function pilih(id, label) {
            nilai.value = id; cari.value = id ? label : '';
            awal = cari.value;   // teks pilihan baru tetap tampil selama halaman dimuat
            tutup();
            if (String(id) !== nilaiAwal) {
                cari.disabled = true;   // tanda sedang memuat, cegah klik ganda
                cari.form.submit();
            }
        }
        function tampil() {
            var q = cari.value.trim().toLowerCase();
            var hasil = data.filter(function (d) { return !q || cocok(d.label, q); }).slice(0, 50);
            saran.innerHTML = '';
            [{ id: '', label: labelSemua }].concat(hasil).forEach(function (d) {
                var el = document.createElement('div');
                el.className = 'px-3 py-2 text-sm hover:bg-blue-50 cursor-pointer border-b last:border-b-0' + (d.id === '' ? ' text-gray-500' : '');
                el.textContent = d.label;   // textContent: nama/plat tidak dibaca sebagai HTML
                el.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(d.id, d.label); });
                saran.appendChild(el);
            });
            if (!hasil.length && q) {
                var kosong = document.createElement('div');
                kosong.className = 'px-3 py-2 text-sm text-gray-400';
                kosong.textContent = 'Tidak ditemukan';
                saran.appendChild(kosong);
            }
            saran.classList.remove('hidden');
        }

        cari.addEventListener('focus', function () { cari.select(); tampil(); });
        cari.addEventListener('input', tampil);
        cari.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { cari.value = awal; tutup(); cari.blur(); }
            if (e.key === 'Enter') {   // Enter: pakai saran pertama yang cocok
                e.preventDefault();
                var q = cari.value.trim().toLowerCase();
                var d = q ? data.filter(function (x) { return cocok(x.label, q); })[0] : null;
                d ? pilih(d.id, d.label) : pilih('', '');
            }
        });
        // Keluar tanpa memilih: kembalikan teks pilihan sebelumnya
        cari.addEventListener('blur', function () { cari.value = awal; tutup(); });
    }

    pasang('driver_cari', 'driver', 'driver_saran', @json($dataDriver), 'Semua driver');
    pasang('kendaraan_cari', 'kendaraan', 'kendaraan_saran', @json($dataKendaraan), 'Semua kendaraan');
})();
</script>
{{-- Foto yang salinan Cloud-nya sudah dihapus diambil dari server Local, lalu tampil sendiri --}}
@include('files.loader')
@endsection
