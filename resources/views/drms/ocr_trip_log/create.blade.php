@extends('layouts.app_car_drive_sidebar')
@section('title', 'Log Perjalanan')

@section('content')
<div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow">
    <h1 class="text-2xl font-bold mb-1">📝 Log Perjalanan</h1>
    <p class="text-xs text-blue-700 mb-2">Versi baca otomatis (OCR): odometer dari foto speedometer terisi sebagai saran, mohon diperiksa.</p>
    <p class="text-gray-600 mb-6">No. Request: <strong>{{ $request->request_no }}</strong> &nbsp;|&nbsp; Driver: {{ $request->driver->name ?? '-' }}</p>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @php
        $isLocked = false;
        $lockMessage = '';
        if ($log) {
            if ($log->is_verified) {
                $isLocked = true;
                $lockMessage = '✅ Log sudah diverifikasi, tidak dapat diubah.';
            } elseif ($log->isRejected()) {
                $isLocked = true;
                $lockMessage = '❌ Log ditolak admin' . ($log->verification_notes ? ': ' . $log->verification_notes : '') . '. Log tidak dapat diubah atau dikirim ulang.';
            } elseif ($log->is_submitted && !$log->is_verified && !$log->needsRevision()) {
                $isLocked = true;
                $lockMessage = '⏳ Log sedang menunggu verifikasi admin, tidak dapat diubah.';
            } elseif ($log->needsRevision()) {
                if ($log->revision_requested_at && \Carbon\Carbon::now()->diffInDays($log->revision_requested_at) >= 7) {
                    $isLocked = true;
                    $lockMessage = '⛔ Batas waktu revisi 7 hari telah lewat. Log tidak dapat diperbaiki lagi.';
                }
            }
        }
    @endphp

    @if($isLocked)
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6 rounded">
            <p class="text-sm text-yellow-700">{{ $lockMessage }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('drms.ocr_trip_log.store', $request->id) }}" enctype="multipart/form-data">
        @csrf

        {{-- ODOMETER --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📟 Odometer</h3>
            @php
                // Start (km) diambil otomatis dari odometer_finish trip sebelumnya (kendaraan yang sama)
                // supaya driver tidak perlu input ulang data yang sama (double input).
                $startValue = old('odometer_start', $log->odometer_start ?? $previousOdometerFinish ?? null);
                $startIsAuto = !($log->odometer_start ?? null) && !old('odometer_start') && $previousOdometerFinish !== null;
            @endphp
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-gray-500">
                        Start (km) <span class="text-red-500">*</span>
                        @if($startIsAuto)
                            <span class="text-emerald-600">(otomatis dari trip sebelumnya)</span>
                        @endif
                    </label>
                    <input type="number" name="odometer_start" value="{{ $startValue }}"
                           class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 text-lg {{ $startIsAuto ? 'text-gray-500 bg-gray-100' : '' }}"
                           min="0" step="any" placeholder="0" required
                           {{ $isLocked ? 'disabled' : '' }}
                           {{ ($startIsAuto && !$isLocked) ? 'readonly' : '' }}>
                    @if(!$startIsAuto && !$previousOdometerFinish && !($log->odometer_start ?? null))
                        <p class="text-xs text-gray-400 mt-1">Belum ada data trip sebelumnya untuk kendaraan ini, silakan isi manual.</p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs text-gray-500">Finish (km) <span class="text-red-500">*</span></label>
                    <input type="number" name="odometer_finish" value="{{ old('odometer_finish', $log->odometer_finish ?? '') }}"
                           class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 text-lg" 
                           min="0" step="any" placeholder="0" required {{ $isLocked ? 'disabled' : '' }}>
                </div>
            </div>
        </div>

        {{-- FOTO SPEEDOMETER --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📸 Foto Speedometer</h3>
            @if(!$isLocked)
                @include('drms.partials.contoh_foto', ['jenis' => 'dashboard', 'indikator' => false])
            @endif
            @php
                // Foto Sebelum diambil otomatis dari foto Sesudah trip sebelumnya
                // (kendaraan yang sama), supaya driver tidak perlu foto ulang
                // speedometer yang posisinya sama dengan akhir trip sebelumnya.
                $photoBeforeExisting = $log->photo_before ?? null;
                $photoBeforeIsAuto = !$photoBeforeExisting && $previousPhotoAfter;
                $photoBeforeDisplay = $photoBeforeExisting ?: $previousPhotoAfter;
                // Foto otomatis dari trip driver lain tidak ditampilkan (hanya keterangan).
                $photoBeforeHidden = $photoBeforeIsAuto && !($previousPhotoMine ?? false);
            @endphp
            <div class="grid grid-cols-2 gap-4">
                <div class="camera-card" onclick="{{ $isLocked ? '' : "document.getElementById('photo_before').click()" }}">
                    <div class="bg-white rounded-xl p-4 text-center shadow-sm hover:shadow-md transition cursor-pointer border-2 border-dashed border-gray-300 hover:border-blue-400 {{ $isLocked ? 'opacity-60 cursor-not-allowed' : '' }}">
                        <div class="text-5xl text-gray-400 mb-2">📷</div>
                        <p class="text-sm font-medium text-gray-600">
                            Ambil Sebelum
                            @if($photoBeforeIsAuto)
                                <br><span class="text-xs text-emerald-600">(otomatis dari trip sebelumnya, klik untuk ganti)</span>
                            @endif
                        </p>
                        <input type="file" name="photo_before" id="photo_before" accept="image/*" capture="environment" class="hidden" onchange="handleFile(this, 'preview_before')" {{ $isLocked ? 'disabled' : '' }}>
                        <div id="preview_before" class="mt-2">
                            @if($photoBeforeHidden)
                                <p class="text-xs text-gray-500 py-2">Foto dari trip driver lain</p>
                            @elseif($photoBeforeDisplay)
                                <img src="{{ route('drms.private.image', $photoBeforeDisplay) }}" class="w-full h-20 object-cover rounded-lg">
                            @endif
                        </div>
                    </div>
                </div>
                <div class="camera-card" onclick="{{ $isLocked ? '' : "document.getElementById('photo_after').click()" }}">
                    <div class="bg-white rounded-xl p-4 text-center shadow-sm hover:shadow-md transition cursor-pointer border-2 border-dashed border-gray-300 hover:border-blue-400 {{ $isLocked ? 'opacity-60 cursor-not-allowed' : '' }}">
                        <div class="text-5xl text-gray-400 mb-2">📷</div>
                        <p class="text-sm font-medium text-gray-600">Ambil Sesudah</p>
                        <input type="file" name="photo_after" id="photo_after" accept="image/*" capture="environment" class="hidden" onchange="handleFile(this, 'preview_after')" {{ $isLocked ? 'disabled' : '' }}>
                        <div id="preview_after" class="mt-2">
                            @if($log && $log->photo_after)
                                <img src="{{ route('drms.private.image', $log->photo_after) }}" class="w-full h-20 object-cover rounded-lg">
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CATATAN --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📝 Catatan</h3>
            <textarea name="notes" rows="3" class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 resize-none" placeholder="Tambahkan catatan jika perlu..." {{ $isLocked ? 'disabled' : '' }}>{{ old('notes', $log->notes ?? '') }}</textarea>
        </div>

        {{-- TOMBOL AKSI --}}
        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mt-8">
            <a href="{{ route('drms.driver.dashboard') }}" class="text-gray-600 hover:text-gray-800">← Kembali</a>
            @if(!$isLocked)
                <div class="flex flex-wrap gap-3">
                    <button type="submit" name="submit" value="0" formnovalidate class="px-6 py-3 bg-yellow-400 text-white rounded-full font-semibold shadow-md hover:bg-yellow-500 transition">
                        💾 Simpan Draft
                    </button>
                    <button type="submit" name="submit" value="1" class="px-6 py-3 bg-green-500 text-white rounded-full font-semibold shadow-md hover:bg-green-600 transition">
                        {{ $log && $log->needsRevision() ? '📤 Kirim Ulang' : '📤 Kirim ke Admin' }}
                    </button>
                </div>
            @else
                <span class="text-sm text-gray-400 italic">Form terkunci</span>
            @endif
        </div>
    </form>
</div>

<script>
    function handleFile(input, previewId) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            // OCR: baca foto yang baru dipilih (lihat script OCR di bawah)
            if (window.ocr_trip_photo) { window.ocr_trip_photo(input.id, file); }
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById(previewId).innerHTML = `<img src="${e.target.result}" class="w-full h-20 object-cover rounded-lg">`;
            };
            reader.readAsDataURL(file);
        }
    }
</script>
{{-- ===================================================================================
     OCR Log Perjalanan: baca foto speedometer -> isi odometer sebagai SARAN.
     Driver tetap memeriksa dan boleh mengubah. Tidak mengubah alur simpan.
     =================================================================================== --}}
@include('drms.partials.ocr_client')
<script>
(function () {
    var hint = OcrFoto.hint, run = OcrFoto.run, alasan = OcrFoto.alasan;
    // Kendaraan perjalanan ini, supaya hasil baca bisa dibandingkan dengan km terakhirnya.
    // Tanggal = sehari sebelum berangkat: pengisian BBM di tengah perjalanan tidak ikut jadi pembanding.
    var KONTEKS = @json(['form' => 'trip', 'vehicle_id' => $request->vehicle_id, 'filling_date' => optional($request->usage_date)->copy()?->subDay()->toDateString()]);
    var BIG_JUMP      = 3000;    // selisih km finish - start di atas ini diberi peringatan

    function field(name) { return document.querySelector('input[name="' + name + '"]'); }

    // Hasil OCR per foto yang diambil di halaman ini, dipakai saat "Kirim ke Admin":
    // membaca | terbaca (angka) | buram (foto tidak terbaca: wajib foto ulang)
    // | kecil (angka < Start) | sistem (OCR/server/internet bermasalah: boleh kirim dengan konfirmasi)
    var NAMA = { photo_before: 'Foto Sebelum', photo_after: 'Foto Sesudah' };
    var KOLOM = { photo_before: 'odometer_start', photo_after: 'odometer_finish' };
    var ocrState = {};
    function setState(id, st, nilai) { ocrState[id] = { st: st, nilai: nilai }; }
    // Pesan foto tidak terbaca: jelaskan sebabnya dan minta foto ulang (bukan isi manual).
    function pesanBuram(s) {
        var r = s.result || {}, teks = r.raw || [];
        var sebab = r.peringatan ? r.peringatan
            : (teks.length < 3 ? 'Foto buram, gelap, atau terlalu jauh.'
                               : 'Angka km (ODO) tidak terlihat jelas atau silau.');
        return '⚠️ ' + sebab + ' Foto ulang speedometer sampai angka km jelas. Log tidak bisa dikirim sebelum foto terbaca.';
    }
    function hasilSistem(s) { return s.status === 'timeout' || !!s.pesan || (s.status === 'failed' && !s.result); }
    function fmt(n) { return Number(n).toLocaleString('id-ID'); }

    function mark(input) {
        input.classList.add('bg-amber-50');
        input.addEventListener('input', function () { input.classList.remove('bg-amber-50'); }, { once: true });
    }

    // Simpan id job di form (untuk pembelajaran nanti). Field tambahan diabaikan server (only()).
    function rememberJob(name, id) {
        var form = field('odometer_start').closest('form');
        var inp = form.querySelector('input[name="' + name + '"]');
        if (!inp) { inp = document.createElement('input'); inp.type = 'hidden'; inp.name = name; form.appendChild(inp); }
        inp.value = id;
    }

    // Pilih angka dari kandidat OCR; kalau ada batas bawah, utamakan yang >= batas itu
    function pick(res, min) {
        var c = (res.candidates || []).filter(function (x) { return typeof x.value === 'number'; });
        if (min !== null && !isNaN(min)) {
            var ok = c.find(function (x) { return x.value >= min; });
            if (ok) return ok.value;
        }
        return res.value;
    }

    async function onBefore(file) {
        var start = field('odometer_start');
        if (!start || start.disabled) return;
        setState('photo_before', 'membaca');
        var s = await run(start, file, 'odometer', KONTEKS, function (id) { rememberJob('ocr_job_photo_before', id); });
        if (s.status === 'batal') return;
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) {
            var sistem = hasilSistem(s);
            setState('photo_before', sistem ? 'sistem' : 'buram');
            hint(start, sistem ? alasan(s, 'odometer') : pesanBuram(s), sistem ? 'warn' : 'bad', { ulang: function () { onBefore(file); } });
            return;
        }

        var val = res.value;
        setState('photo_before', 'terbaca', val);
        if (!start.value) {
            start.value = val; mark(start);
            hint(start, 'Terbaca otomatis dari foto: ' + fmt(val) + ' km. Periksa, ubah jika salah.');
        } else if (Number(start.value) !== val) {
            hint(start, 'Foto terbaca ' + fmt(val) + ' km, sedangkan Start di form ' + fmt(start.value) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(start, 'Sesuai dengan foto (' + fmt(val) + ' km).');
        }
    }

    async function onAfter(file) {
        var finish = field('odometer_finish');
        if (!finish || finish.disabled) return;
        setState('photo_after', 'membaca');
        var s = await run(finish, file, 'odometer', KONTEKS, function (id) { rememberJob('ocr_job_photo_after', id); });
        if (s.status === 'batal') return;
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) {
            var sistem = hasilSistem(s);
            setState('photo_after', sistem ? 'sistem' : 'buram');
            hint(finish, sistem ? alasan(s, 'odometer') : pesanBuram(s), sistem ? 'warn' : 'bad', { ulang: function () { onAfter(file); } });
            return;
        }

        var startVal = parseInt((field('odometer_start') || {}).value || '', 10);
        var val = pick(res, startVal);

        if (!isNaN(startVal) && val < startVal) {
            setState('photo_after', 'kecil', val);
            hint(finish, '⚠️ Foto terbaca ' + fmt(val) + ' km, lebih kecil dari Start (' + fmt(startVal) + '). Foto ulang speedometer yang benar.', 'bad');
            return;
        }
        setState('photo_after', 'terbaca', val);
        if (!finish.value) {
            finish.value = val; mark(finish);
            hint(finish, 'Terbaca otomatis dari foto: ' + fmt(val) + ' km. Periksa, ubah jika salah.');
        } else if (Number(finish.value) !== val) {
            hint(finish, 'Foto terbaca ' + fmt(val) + ' km, isian Anda ' + fmt(finish.value) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(finish, 'Sesuai dengan foto (' + fmt(val) + ' km).');
        }
        if (!isNaN(startVal) && (val - startVal) > BIG_JUMP) {
            hint(finish, 'Selisih ' + fmt(val - startVal) + ' km dari Start sangat besar. Pastikan angkanya benar.', 'warn');
        }
    }

    // ===== Pemeriksaan saat "Kirim ke Admin" (Simpan Draft tidak diperiksa) =====
    var formLog = field('odometer_start') ? field('odometer_start').closest('form') : null;
    var tombolDitekan = null;
    if (formLog) {
        formLog.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.addEventListener('click', function () { tombolDitekan = b; });
        });
        formLog.addEventListener('submit', function (e) {
            var b = e.submitter || tombolDitekan;
            if (!b || b.name !== 'submit' || b.value !== '1') return;   // draft: lewat

            var blokir = [], konfirmasi = [];
            Object.keys(ocrState).forEach(function (id) {
                var x = ocrState[id], nama = NAMA[id], inp = field(KOLOM[id]);
                if (x.st === 'membaca') blokir.push(nama + ' masih dibaca. Tunggu sebentar sampai selesai.');
                else if (x.st === 'buram') blokir.push(nama + ' buram atau angka km tidak terbaca. Foto ulang speedometer sampai angkanya jelas.');
                else if (x.st === 'kecil') blokir.push(nama + ' terbaca ' + fmt(x.nilai) + ' km, lebih kecil dari Start. Foto ulang speedometer yang benar.');
                else if (x.st === 'sistem') konfirmasi.push(nama + ' belum bisa diperiksa otomatis (layanan baca foto atau internet sedang bermasalah).');
                else if (x.st === 'terbaca' && inp && inp.value !== '' && Number(inp.value) !== Number(x.nilai)) {
                    konfirmasi.push(nama + ': di foto terbaca ' + fmt(x.nilai) + ' km, tapi isian ' + fmt(inp.value) + ' km.');
                }
            });

            if (blokir.length) {
                e.preventDefault();
                alert('Log belum bisa dikirim:\n\n• ' + blokir.join('\n• '));
                return;
            }
            if (konfirmasi.length && !confirm('Periksa dulu:\n\n• ' + konfirmasi.join('\n• ') + '\n\nKalau tetap dikirim, admin akan melihat tanda ini saat memeriksa log.\nTekan OK kalau angka yang Anda isi sudah benar. Tekan Batal untuk memperbaiki.')) {
                e.preventDefault();
            }
        });
    }

    // Titik masuk dari handleFile (satu kali per foto yang dipilih)
    window.ocr_trip_photo = function (id, file) {
        if (!file || !file.type || file.type.indexOf('image/') !== 0) return;
        if (id === 'photo_before') onBefore(file);
        else if (id === 'photo_after') onAfter(file);
    };
})();
</script>

@endsection
