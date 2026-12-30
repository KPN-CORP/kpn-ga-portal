{{-- Tanda hasil baca OCR tiap foto Log Perjalanan (lihat TripLog::muatOcr). $log, $lengkap (bool) --}}
@php
    $hasilOcr = $log->ocrHasil ?? [];
    $namaFoto = ['start' => ['Foto Sebelum', 'Start'], 'finish' => ['Foto Sesudah', 'Finish']];
    $km = fn ($v) => $v === null ? '-' : number_format((float) $v, 0, ',', '.');
    $semuaCocok = $hasilOcr && collect($hasilOcr)->filter()->every(fn ($h) => in_array($h['kode'], ['cocok', 'trip_sebelumnya'], true));
@endphp
@if(!empty($lengkap))
    <div class="bg-gray-50 p-4 rounded-xl mb-6">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">🔎 Hasil Baca Foto (OCR)</h3>
        <div class="space-y-2 text-sm">
            @foreach($namaFoto as $peran => [$nama, $kolom])
                @php $h = $hasilOcr[$peran] ?? null; @endphp
                <div class="flex flex-wrap items-baseline gap-x-2">
                    <span class="font-medium text-gray-700 w-28 shrink-0">{{ $nama }}</span>
                    @if(!$h)
                        <span class="text-gray-400">Tidak ada foto</span>
                    @elseif($h['kode'] === 'cocok')
                        <span class="text-green-700">✓ Sesuai foto ({{ $km($h['terbaca']) }} km)</span>
                    @elseif($h['kode'] === 'beda')
                        <span class="text-red-700 font-semibold">⚠️ Beda dengan foto: di foto terbaca {{ $km($h['terbaca']) }} km, driver mengisi {{ $km($h['isian']) }} km</span>
                    @elseif($h['kode'] === 'tidak_terbaca')
                        <span class="text-red-700 font-semibold">⚠️ Foto tidak terbaca OCR (buram/gelap). Periksa fotonya.</span>
                    @elseif($h['kode'] === 'trip_sebelumnya')
                        <span class="text-gray-600">Diambil otomatis dari foto Sesudah trip sebelumnya</span>
                    @elseif($h['kode'] === 'sebelum_ocr')
                        <span class="text-gray-600">Dikirim sebelum pemeriksaan OCR aktif ({{ \Carbon\Carbon::parse(\App\Models\Ocr_Job::MULAI_DICATAT)->locale('id')->isoFormat('D MMM Y') }}). Cocokkan angka dengan foto secara manual.</span>
                    @else
                        <span class="text-amber-700">⚠️ Belum diperiksa OCR (layanan baca foto bermasalah saat dikirim). Cocokkan angka dengan foto secara manual.</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@elseif($hasilOcr && ($log->is_submitted || $log->isRejected()))
    @foreach($namaFoto as $peran => [$nama, $kolom])
        @php $h = $hasilOcr[$peran] ?? null; @endphp
        @if($h && $h['kode'] === 'beda')
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700" title="Di foto {{ $km($h['terbaca']) }} km, isian {{ $km($h['isian']) }} km">⚠️ {{ $kolom }} beda dengan foto</span>
        @elseif($h && $h['kode'] === 'tidak_terbaca')
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">⚠️ {{ $nama }} tidak terbaca</span>
        @elseif($h && $h['kode'] === 'tidak_diperiksa')
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">{{ $nama }} belum diperiksa OCR</span>
        @elseif($h && $h['kode'] === 'sebelum_ocr')
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">{{ $nama }}: OCR belum aktif</span>
        @endif
    @endforeach
    @if($semuaCocok)
        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-green-50 text-green-700">✓ Sesuai foto</span>
    @endif
@endif
