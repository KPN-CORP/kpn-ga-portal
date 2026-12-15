@extends('layouts.app_car_sidebar')
@section('title', 'Pengisian BBM / Listrik')

@section('content')
{{-- Tampilan khusus mobile --}}
<div class="block md:hidden">
    <div class="container mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold mb-1">Pengisian BBM / Listrik</h1>
        <p class="text-xs text-blue-700 mb-4">Versi baca otomatis (OCR): angka dari foto akan terisi sebagai saran, mohon diperiksa.</p>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('drms.ocr_fuel_logs.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="bg-white p-6 rounded shadow">

            @csrf
            {{-- Token sekali-pakai anti submit ganda (dicek di FuelLogController@store) --}}
            <input type="hidden" name="form_token" value="{{ $formToken ?? '' }}">

            {{-- Kendaraan --}}
            <div class="mb-4 relative">
                <label class="block text-sm font-medium text-gray-700">
                    Kendaraan <span class="text-red-500">*</span>
                </label>

                @php
                    $oldVehicle = old('vehicle_id')
                        ? $vehicles->firstWhere('id', (int) old('vehicle_id'))
                        : null;

                    $oldVehicleLabel = $oldVehicle
                        ? $oldVehicle->plate_number . ' - ' .
                          $oldVehicle->type . ' (' .
                          ($oldVehicle->fuel_type ?: 'Bensin') . ')'
                        : '';
                @endphp

                <input type="text"
                       id="vehicle_search"
                       autocomplete="off"
                       placeholder="Ketik plat nomor / tipe kendaraan..."
                       class="w-full border rounded px-3 py-2"
                       value="{{ $oldVehicleLabel }}"
                       required>

                <input type="hidden"
                       name="vehicle_id"
                       id="vehicle_id"
                       value="{{ old('vehicle_id') }}">

                <div id="vehicle_suggestions"
                     class="hidden absolute z-20 mt-1 w-full bg-white border rounded shadow-lg max-h-60 overflow-y-auto">
                </div>

                <p class="text-xs text-gray-400 mt-1">
                    Ketik untuk mencari kendaraan yang tersedia, lalu pilih dari saran yang muncul.
                </p>
            </div>

            {{-- Driver --}}
            <input type="hidden"
                   name="driver_id"
                   value="{{ $driver->id ?? '' }}">

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Driver
                </label>

                <input type="text"
                       value="{{ $driver->name ?? 'Tidak ada driver' }}"
                       disabled
                       class="w-full border rounded px-3 py-2 bg-gray-100">

                <p class="text-xs text-gray-400 mt-1">
                    Driver diambil dari user yang login
                </p>
            </div>

            {{-- Tanggal --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Tanggal Pengisian <span class="text-red-500">*</span>
                </label>

                <input type="date"
                       name="filling_date"
                       value="{{ old('filling_date', date('Y-m-d')) }}"
                       class="w-full border rounded px-3 py-2"
                       required>
            </div>

            {{-- Odometer --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Odometer Saat Ini (km) <span class="text-red-500">*</span>
                </label>

                <input type="number"
                       name="odometer_start"
                       value="{{ old('odometer_start') }}"
                       class="w-full border rounded px-3 py-2"
                       min="0"
                       required>
            </div>

            {{-- Fuel --}}
            <div class="grid grid-cols-2 gap-4">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700"
                           id="fuel_unit_label">
                        Liter <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="fuel_liters"
                           id="fuel_liters"
                           value="{{ old('fuel_liters') }}"
                           class="w-full border rounded px-3 py-2"
                           min="0.01"
                           step="0.01"
                           required>
                           <p class="text-xs text-gray-500 mt-1">Isi jumlah liter bahan bakar yang dibeli (contoh: 50.5).</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">
                        Harga Total <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="fuel_total_price"
                           value="{{ old('fuel_total_price') }}"
                           class="w-full border rounded px-3 py-2"
                           min="0"
                           step="0.01"
                           required>
                           <p class="text-xs text-gray-500 mt-1">Masukkan total harga dalam angka (contoh: 750000).</p>
                </div>

            </div>

            {{-- 3 FOTO (kamera hanya untuk mobile):
                 1) Foto km + indikator BBM/baterai SEBELUM pengisian  -> wajib untuk simpan draft
                 2) Foto km + indikator BBM/baterai SETELAH pengisian  -> wajib untuk kirim final
                 3) Struk / bukti pengisian                           -> wajib untuk kirim final --}}
            @php
                $photoFields = [
                    [
                        'key'   => 'photo_dashboard_before',
                        'label' => 'Foto Km dan Indikator BBM/Baterai Sebelum Pengisian',
                        'hint'  => 'Foto km (odometer) dan indikator BBM/baterai sebelum pengisian, langsung dari kamera.',
                        'empty' => 'Foto Km dan Indikator BBM/Baterai Sebelum Pengisian',
                        'phase' => 'before',
                    ],
                    [
                        'key'   => 'photo_dashboard_after',
                        'label' => 'Foto Km dan Indikator BBM/Baterai Setelah Pengisian',
                        'hint'  => 'Foto km (odometer) dan indikator BBM/baterai setelah pengisian, langsung dari kamera.',
                        'empty' => 'Foto Km dan Indikator BBM/Baterai Setelah Pengisian',
                        'phase' => 'after',
                    ],
                    [
                        'key'   => 'receipt_file',
                        'label' => 'Foto Struk Pengisian',
                        'hint'  => 'Tekan ikon kamera untuk mengambil foto struk pengisian.',
                        'empty' => 'Foto Struk Pengisian',
                        'phase' => 'after',
                    ],
                ];
            @endphp

            {{-- Catatan alur untuk yang mengisi --}}
            <div id="bbm_note_box" class="hidden mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                <p class="font-semibold mb-1">⛽ Kendaraan BBM</p>
                <p>Tidak ada draft. Isi semua data, foto km dan indikator BBM sebelum dan sesudah pengisian, serta struk, lalu tekan <strong>Simpan &amp; Kirim</strong>.</p>
            </div>

            <div id="ev_note_box" class="hidden mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                <p class="font-semibold mb-1">🔌 Alur pengisian kendaraan listrik</p>
                <p><strong>1. Sebelum mengisi:</strong> isi kendaraan, odometer, lalu foto km dan indikator BBM/baterai → tekan <strong>Simpan Draft</strong>.</p>
                <p><strong>2. Setelah mengisi:</strong> buka draft di daftar log → tekan <strong>Lengkapi</strong> (liter, harga, foto km dan indikator setelah pengisian, struk).</p>
                <p class="mt-2 rounded bg-white/60 px-2 py-1 text-xs font-semibold text-red-700">🔒 Catatan: draft hanya bisa dilengkapi selama {{ \App\Models\Drms\FuelLog::DRAFT_TTL_HOURS }} jam sejak dibuat. Lewat dari itu draft terkunci dan tidak bisa diubah atau dilengkapi lagi, jadi lengkapi sebelum batas waktu.</p>
                <p class="text-xs mt-2 text-amber-700">Kalau semua sudah siap sekarang, isi semuanya lalu tekan <strong>Simpan &amp; Kirim</strong>. Pastikan odometer dan indikator BBM/baterai terlihat jelas dan tidak buram.</p>
            </div>

            @foreach($photoFields as $pf)
            <div class="mb-4 photo-field" data-key="{{ $pf['key'] }}" data-empty="{{ $pf['empty'] }}">

                <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $pf['label'] }}
                    @if($pf['phase'] === 'before')
                        <span class="text-red-500">*</span>
                    @else
                        <span class="text-xs font-normal text-gray-400">(wajib saat Simpan &amp; Kirim)</span>
                    @endif
                </label>

                <div class="flex items-center gap-3">

                    {{-- Tombol Kamera (mobile) --}}
                    <label for="{{ $pf['key'] }}"
                           class="w-14 h-14 flex items-center justify-center
                                  bg-blue-600 text-white rounded-full
                                  cursor-pointer hover:bg-blue-700
                                  active:bg-blue-800
                                  transition shadow">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="w-7 h-7"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0118.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>

                    </label>

                    {{-- Input file dengan capture.
                         Foto dashboard: SELALU kamera langsung (capture="environment").
                         Foto struk: untuk kendaraan listrik atribut capture dilepas lewat JS
                         (boleh pilih dari galeri hp), selain itu tetap kamera langsung. --}}
                    <input type="file"
                           id="{{ $pf['key'] }}"
                           name="{{ $pf['key'] }}"
                           accept="image/*"
                           capture="environment"
                           class="hidden">

                    {{-- Status File --}}
                    <span id="{{ $pf['key'] }}_name"
                          class="text-sm text-gray-500">
                        {{ $pf['empty'] }}
                    </span>

                </div>

                {{-- Preview --}}
                <div id="{{ $pf['key'] }}_preview"
                     class="hidden mt-3">

                    <div class="relative inline-block">

                        <img id="{{ $pf['key'] }}_preview_img"
                             src=""
                             alt="Preview {{ $pf['empty'] }}"
                             class="w-40 h-40 object-cover rounded-lg border shadow">

                        <button type="button"
                                id="{{ $pf['key'] }}_remove"
                                class="absolute -top-2 -right-2
                                       w-7 h-7
                                       bg-red-600 text-white
                                       rounded-full
                                       flex items-center justify-center
                                       hover:bg-red-700
                                       shadow">
                            ×
                        </button>

                    </div>

                </div>

                <p class="text-xs text-gray-400 mt-2">
                    {{ $pf['hint'] }}
                </p>

                <p id="{{ $pf['key'] }}_error" class="hidden text-xs text-red-600 font-medium mt-1">
                    {{ $pf['label'] }} wajib diisi.
                </p>

            </div>
            @endforeach

            {{-- Catatan --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Catatan
                </label>

                <textarea name="notes"
                          rows="2"
                          class="w-full border rounded px-3 py-2">{{ old('notes') }}</textarea>
            </div>

            {{-- Button: save_mode dikirim lewat input hidden (diisi saat tombol diklik) --}}
            <input type="hidden" name="save_mode" id="save_mode" value="submit">
            <div class="flex flex-wrap justify-end gap-2">

                <a href="{{ route('drms.fuel-logs.index') }}"
                   class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">
                    Batal
                </a>

                {{-- formnovalidate: draft hanya butuh kendaraan, odometer, foto sebelum (dicek manual di JS) --}}
                <button type="submit"
                        id="btn_draft"
                        formnovalidate
                        class="hidden px-4 py-2 bg-amber-500 text-white rounded hover:bg-amber-600">
                    Simpan Draft
                </button>

                <button type="submit"
                        id="btn_submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Simpan &amp; Kirim
                </button>

            </div>

        </form>
    </div>
</div>

{{-- Tampilan untuk desktop (kosong / pesan alternatif) --}}
<div class="hidden md:block">
    {{-- Kosongkan atau beri pesan --}}
    <div class="container mx-auto max-w-2xl py-8 text-center text-gray-500">
        <p>Halaman ini hanya tersedia di perangkat mobile.</p>
    </div>
</div>

{{-- ========================================================= --}}
{{-- JAVASCRIPT --}}
{{-- ========================================================= --}}
<script>
    const VEHICLES_DATA = [
        @foreach($vehicles as $v)
        {
            id: {{ $v->id }},
            plate: @json($v->plate_number),
            type: @json($v->type),
            fuel: @json($v->fuel_type ?: 'Bensin'),
            label: @json(
                $v->plate_number .
                ' - ' .
                $v->type .
                ' (' .
                ($v->fuel_type ?: 'Bensin') .
                ')'
            )
        },
        @endforeach
    ];

    // Daftar foto (harus sama dengan key di $photoFields).
    // Foto sebelum wajib di kedua mode; sesudah + struk hanya wajib saat Simpan & Kirim.
    const PHOTO_KEYS = ['photo_dashboard_before', 'photo_dashboard_after', 'receipt_file'];
    const PHOTO_REQUIRED_ALWAYS = ['photo_dashboard_before'];

    document.addEventListener('DOMContentLoaded', function () {

        /* =====================================================
         * VEHICLE
         * ===================================================== */
        const searchInput   = document.getElementById('vehicle_search');
        const hiddenInput   = document.getElementById('vehicle_id');
        const suggestionBox = document.getElementById('vehicle_suggestions');
        const fuelUnitLabel = document.getElementById('fuel_unit_label');

        function updateFuelUnit(fuelType) {
            let unit = 'Liter';
            if (fuelType && fuelType.toLowerCase() === 'listrik') {
                unit = 'kWh';
            }
            fuelUnitLabel.innerHTML = unit + ' <span class="text-red-500">*</span>';
        }

        // Draft hanya untuk kendaraan listrik: tombol Simpan Draft dan catatan alur EV hanya tampil untuk EV;
        // kendaraan BBM melihat catatan "tidak ada draft". Belum pilih kendaraan -> keduanya disembunyikan.
        function updateDraftMode(fuelType) {
            const chosen = !!fuelType;
            const isElectric = chosen && fuelType.toLowerCase() === 'listrik';
            document.getElementById('btn_draft').classList.toggle('hidden', !isElectric);
            document.getElementById('ev_note_box').classList.toggle('hidden', !isElectric);
            document.getElementById('bbm_note_box').classList.toggle('hidden', !chosen || isElectric);
        }

        // Mobil listrik: boleh ambil foto dari galeri hp (tanpa atribut capture).
        // Mobil lain: wajib ambil foto langsung dari kamera (capture="environment").
        //
        // Catatan iOS Safari: mengubah atribut `capture` pada <input type="file"> yang sudah
        // ada TIDAK dihormati (iPhone tetap langsung buka kamera). Jadi elemen input-nya
        // dibuat ulang dengan atribut yang benar, bukan sekadar removeAttribute().
        const photoBinders = {};   // key -> fungsi untuk pasang listener 'change' ke input baru

        function updateReceiptCaptureMode(fuelType) {
            const oldInput = document.getElementById('receipt_file');
            if (!oldInput) return;

            const isElectric = !!fuelType && fuelType.toLowerCase() === 'listrik';
            const hasCapture = oldInput.hasAttribute('capture');
            if (isElectric !== hasCapture) return;   // mode sudah sesuai, tidak perlu apa-apa

            const newInput = document.createElement('input');
            newInput.type = 'file';
            newInput.id = oldInput.id;
            newInput.name = oldInput.name;
            newInput.accept = 'image/*';
            newInput.className = oldInput.className;
            if (!isElectric) newInput.setAttribute('capture', 'environment');

            // Pertahankan foto yang sudah dipilih (kalau ada) saat kendaraan diganti.
            try {
                if (oldInput.files && oldInput.files.length > 0) {
                    newInput.files = oldInput.files;
                }
            } catch (err) { /* abaikan */ }

            oldInput.replaceWith(newInput);
            if (photoBinders.receipt_file) photoBinders.receipt_file(newInput);
        }

        function hideSuggestions() {
            suggestionBox.innerHTML = '';
            suggestionBox.classList.add('hidden');
        }

        function renderSuggestions(list) {
            if (!list.length) {
                suggestionBox.innerHTML =
                    '<div class="px-3 py-2 text-sm text-gray-500">' +
                    'Kendaraan tidak ditemukan / tidak tersedia' +
                    '</div>';
                suggestionBox.classList.remove('hidden');
                return;
            }

            suggestionBox.innerHTML = list.map(v => `
                <div
                    class="vehicle-option px-3 py-2 text-sm
                           hover:bg-blue-50 cursor-pointer
                           border-b last:border-b-0"
                    data-id="${v.id}"
                    data-fuel="${v.fuel}"
                    data-label="${v.label.replace(/"/g, '&quot;')}">
                    ${v.label}
                </div>
            `).join('');

            suggestionBox.classList.remove('hidden');

            suggestionBox
                .querySelectorAll('.vehicle-option')
                .forEach(function (el) {
                    el.addEventListener('click', function () {
                        hiddenInput.value = this.getAttribute('data-id');
                        searchInput.value = this.getAttribute('data-label');
                        updateFuelUnit(this.getAttribute('data-fuel'));
                        updateReceiptCaptureMode(this.getAttribute('data-fuel'));
                        updateDraftMode(this.getAttribute('data-fuel'));
                        hideSuggestions();
                    });
                });
        }

        function search(term) {
            const q = term.trim().toLowerCase();
            if (!q) return [];
            return VEHICLES_DATA
                .filter(v =>
                    v.plate.toLowerCase().includes(q) ||
                    v.type.toLowerCase().includes(q)
                )
                .slice(0, 15);
        }

        searchInput.addEventListener('input', function () {
            hiddenInput.value = '';
            updateDraftMode(null);   // kendaraan belum dipilih lagi -> sembunyikan tombol draft
            const results = search(this.value);
            if (this.value.trim().length === 0) {
                hideSuggestions();
                return;
            }
            renderSuggestions(results);
        });

        searchInput.addEventListener('focus', function () {
            if (this.value.trim().length > 0 && !hiddenInput.value) {
                renderSuggestions(search(this.value));
            }
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !suggestionBox.contains(e.target)) {
                hideSuggestions();
            }
        });

        // Mode simpan ditentukan tombol yang diklik (draft / submit)
        let isSubmitting = false;
        const saveModeInput = document.getElementById('save_mode');
        document.getElementById('btn_draft').addEventListener('click', function () { saveModeInput.value = 'draft'; });
        document.getElementById('btn_submit').addEventListener('click', function () { saveModeInput.value = 'submit'; });

        searchInput
            .closest('form')
            .addEventListener('submit', function (e) {
                // Sudah terkirim -> blok klik/tap berikutnya.
                if (isSubmitting) { e.preventDefault(); return; }
                let hasError = false;
                const isDraft = saveModeInput.value === 'draft';

                // Draft dikirim dengan formnovalidate, jadi odometer dicek manual di sini.
                if (isDraft) {
                    const odo = document.querySelector('input[name="odometer_start"]');
                    if (!odo.value) {
                        e.preventDefault();
                        odo.setCustomValidity('Odometer wajib diisi untuk menyimpan draft.');
                        odo.reportValidity();
                        odo.addEventListener('input', function () { odo.setCustomValidity(''); }, { once: true });
                        return;
                    }
                }

                if (!hiddenInput.value) {
                    e.preventDefault();
                    searchInput.setCustomValidity('Silakan pilih kendaraan dari daftar saran.');
                    searchInput.reportValidity();
                    hasError = true;
                } else {
                    searchInput.setCustomValidity('');
                }

                // Foto wajib divalidasi manual di sini karena atribut `required` pada
                // <input type="file"> yang disembunyikan (display:none) tidak bisa difokuskan
                // browser dan bisa membuat submit gagal tanpa pesan.
                // Draft: hanya foto sebelum. Kirim: semua foto.
                let firstMissing = null;
                PHOTO_KEYS.forEach(function (key) {
                    const input = document.getElementById(key);
                    const err = document.getElementById(key + '_error');
                    const mustHave = !isDraft || PHOTO_REQUIRED_ALWAYS.includes(key);
                    if (mustHave && (!input.files || input.files.length === 0)) {
                        err.classList.remove('hidden');
                        if (!firstMissing) firstMissing = err;
                    } else {
                        err.classList.add('hidden');
                    }
                });
                if (firstMissing) {
                    e.preventDefault();
                    if (!hasError) {
                        firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    hasError = true;
                }
            });

        // Kunci tombol begitu form benar-benar terkirim (validasi lolos). Listener ini terdaftar
        // setelah listener validasi, jadi e.defaultPrevented sudah final di sini.
        searchInput.closest('form').addEventListener('submit', function (e) {
            if (e.defaultPrevented || isSubmitting) return;
            isSubmitting = true;
            // setTimeout: biarkan browser menyusun data form dulu sebelum tombol di-disable.
            setTimeout(function () {
                ['btn_draft', 'btn_submit'].forEach(function (id) {
                    const b = document.getElementById(id);
                    b.disabled = true;
                    b.classList.add('opacity-60', 'cursor-not-allowed');
                    if (id === 'btn_' + saveModeInput.value) b.textContent = 'Menyimpan... (jangan tutup halaman)';
                });
            }, 0);
        });

        // Tombol Back dari bfcache: form jangan tetap terkunci.
        window.addEventListener('pageshow', function (ev) { if (ev.persisted) window.location.reload(); });

        searchInput.addEventListener('input', function () {
            this.setCustomValidity('');
        });

        if (hiddenInput.value) {
            const selected = VEHICLES_DATA.find(v => String(v.id) === String(hiddenInput.value));
            updateFuelUnit(selected ? selected.fuel : null);
            updateReceiptCaptureMode(selected ? selected.fuel : null);
            updateDraftMode(selected ? selected.fuel : null);
        } else {
            updateFuelUnit(null);
            updateReceiptCaptureMode(null);
            updateDraftMode(null);
        }

        /* =====================================================
         * KAMERA (3 foto: dashboard sebelum, dashboard sesudah, struk)
         * ===================================================== */
        const MAX_SIZE = 5 * 1024 * 1024; // samakan dengan max:5120 di server

        // Kompres foto di browser sebelum diupload, supaya tidak kena limit
        // "max:5120" (5MB) di server sebelum sempat dikompres ulang di backend.
        // Foto langsung dari kamera HP modern seringkali > 5MB.
        function compressImage(file, maxDim, quality) {
            return new Promise(function (resolve, reject) {
                const img = new Image();
                const reader = new FileReader();

                reader.onload = function (e) {
                    img.onload = function () {
                        let width = img.width;
                        let height = img.height;

                        if (width > height && width > maxDim) {
                            height = Math.round(height * (maxDim / width));
                            width = maxDim;
                        } else if (height > maxDim) {
                            width = Math.round(width * (maxDim / height));
                            height = maxDim;
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        canvas.getContext('2d').drawImage(img, 0, 0, width, height);

                        canvas.toBlob(function (blob) {
                            if (!blob) {
                                reject(new Error('Gagal kompres gambar'));
                                return;
                            }
                            const newName = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                            resolve(new File([blob], newName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            }));
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = reject;
                    img.src = e.target.result;
                };
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }

        function setupPhotoField(key) {
            const wrap        = document.querySelector('.photo-field[data-key="' + key + '"]');
            const emptyText   = wrap.getAttribute('data-empty');
            let   fileInput   = document.getElementById(key);
            const fileName    = document.getElementById(key + '_name');
            const preview     = document.getElementById(key + '_preview');
            const previewImg  = document.getElementById(key + '_preview_img');
            const removeBtn   = document.getElementById(key + '_remove');
            const errorEl     = document.getElementById(key + '_error');

            async function onFileChange() {
                if (fileInput.files && fileInput.files.length > 0) {
                    let file = fileInput.files[0];

                    if (file.type.startsWith('image/') && file.size > MAX_SIZE) {
                        fileName.textContent = 'Mengompres foto...';
                        try {
                            const compressed = await compressImage(file, 1600, 0.7);
                            if (compressed.size < file.size) {
                                file = compressed;
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                fileInput.files = dt.files;
                            }
                        } catch (err) {
                            console.error('Gagal kompres foto:', err);
                        }
                    }

                    fileName.textContent = file.name;
                    fileName.classList.remove('text-gray-500');
                    fileName.classList.add('text-green-600');
                    errorEl.classList.add('hidden');

                    // OCR: baca foto yang baru dipilih (lihat script OCR di bawah)
                    if (window.ocr_on_photo) { window.ocr_on_photo(key, file); }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        preview.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            }

            function bindInput(input) {
                input.addEventListener('change', onFileChange);
            }
            photoBinders[key] = function (input) {
                fileInput = input;
                bindInput(input);
            };
            bindInput(fileInput);

            removeBtn.addEventListener('click', function () {
                fileInput = document.getElementById(key);
                fileInput.value = '';
                previewImg.src = '';
                preview.classList.add('hidden');
                fileName.textContent = emptyText;
                fileName.classList.remove('text-green-600');
                fileName.classList.add('text-gray-500');
            });
        }

        PHOTO_KEYS.forEach(setupPhotoField);

    });
</script>

{{-- ===================================================================================
     OCR: baca foto -> isi kolom sebagai SARAN. Driver tetap memeriksa dan boleh mengubah.
     Dipanggil dari onFileChange (window.ocr_on_photo). Tidak mengubah alur simpan.
     =================================================================================== --}}
<script>
(function () {
    var OCR_URL_STORE = @json(route('drms.ocr_jobs.store'));
    var OCR_URL_SHOW  = @json(route('drms.ocr_jobs.show', ['id' => '__ID__']));
    var OCR_POLL_MS   = 3000;
    var OCR_MAX_POLL  = 40;      // 40 x 3 detik = 120 detik, lewat itu isi manual

    function el(sel) { return document.querySelector(sel); }
    function csrf() { var t = el('input[name="_token"]'); return t ? t.value : ''; }
    function vehicleId() { var h = document.getElementById('vehicle_id'); return h ? h.value : ''; }
    function fillingDate() { var d = el('input[name="filling_date"]'); return d ? d.value : ''; }
    function isElectric() {
        var id = vehicleId();
        if (!id || typeof VEHICLES_DATA === 'undefined') return false;
        var v = VEHICLES_DATA.find(function (x) { return String(x.id) === String(id); });
        return !!v && String(v.fuel || '').toLowerCase() === 'listrik';
    }
    function fmt(n) { return Number(n).toLocaleString('id-ID'); }

    // Teks bantu di bawah elemen anchor
    function hint(anchor, text, tone) {
        if (!anchor) return;
        var key = 'ocr-hint-' + (anchor.id || anchor.name || 'x');
        var p = document.querySelector('[data-ocr-hint="' + key + '"]');
        if (!p) {
            p = document.createElement('p');
            p.setAttribute('data-ocr-hint', key);
            p.className = 'text-xs mt-1 font-medium';
            anchor.insertAdjacentElement('afterend', p);
        }
        p.className = 'text-xs mt-1 font-medium ' + (tone === 'warn' ? 'text-amber-700' : (tone === 'bad' ? 'text-red-600' : 'text-blue-700'));
        p.textContent = text;
    }

    // Kecilkan foto sebelum dikirim (maks 1280 px) supaya cepat di jaringan seluler
    function shrink(file) {
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                try {
                    var max = 1280, w = img.naturalWidth, h = img.naturalHeight;
                    var s = Math.min(1, max / Math.max(w, h));
                    var c = document.createElement('canvas');
                    c.width = Math.round(w * s); c.height = Math.round(h * s);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) { URL.revokeObjectURL(url); resolve(b || file); }, 'image/jpeg', 0.8);
                } catch (e) { URL.revokeObjectURL(url); resolve(file); }
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    // Kirim foto -> tunggu hasil (maks 60 detik). Mengembalikan {status, result, id}
    async function run(file, kind) {
        try {
            var blob = await shrink(file);
            var fd = new FormData();
            fd.append('image', blob, 'ocr.jpg');
            fd.append('kind', kind);
            if (vehicleId()) fd.append('vehicle_id', vehicleId());
            if (fillingDate()) fd.append('filling_date', fillingDate());

            var r = await fetch(OCR_URL_STORE, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                body: fd
            });
            if (!r.ok) return { status: 'failed' };
            var id = (await r.json()).id;

            for (var i = 0; i < OCR_MAX_POLL; i++) {
                await sleep(OCR_POLL_MS);
                var s = await (await fetch(OCR_URL_SHOW.replace('__ID__', id), { headers: { 'Accept': 'application/json' } })).json();
                if (s.status === 'done' || s.status === 'failed') { s.id = id; return s; }
            }
            return { status: 'timeout', id: id };
        } catch (e) {
            return { status: 'failed' };
        }
    }

    // Simpan id job di form (untuk pembelajaran per kendaraan nanti). Field tambahan diabaikan server.
    function rememberJob(name, id) {
        if (!id) return;
        var form = el('input[name="form_token"]').closest('form');
        var inp = form.querySelector('input[name="' + name + '"]');
        if (!inp) {
            inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = name;
            form.appendChild(inp);
        }
        inp.value = id;
    }

    function failedText(s) {
        return s.status === 'timeout'
            ? 'Foto belum terbaca otomatis (terlalu lama). Isi manual.'
            : 'Foto tidak terbaca otomatis. Isi manual.';
    }

    function mark(input) { input.classList.add('border-amber-400'); input.addEventListener('input', function () { input.classList.remove('border-amber-400'); }, { once: true }); }

    async function onOdometerBefore(file) {
        var input = el('input[name="odometer_start"]');
        hint(input, 'Membaca foto…');
        var s = await run(file, 'odometer');
        rememberJob('ocr_job_odometer_before', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(input, failedText(s), 'warn'); return; }

        var typed = input.value ? parseInt(input.value, 10) : null;
        if (typed === null) {
            input.value = res.value; mark(input);
            hint(input, 'Terbaca otomatis dari foto: ' + fmt(res.value) + ' km. Periksa, ubah jika salah.');
        } else if (typed !== res.value) {
            hint(input, 'Foto terbaca ' + fmt(res.value) + ' km, isian Anda ' + fmt(typed) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(input, 'Sesuai dengan foto (' + fmt(res.value) + ' km).');
        }
        if (res.plausible === false && res.last_km) {
            hint(input, 'Angka ' + fmt(res.value) + ' km di luar perkiraan (km terakhir kendaraan: ' + fmt(res.last_km) + '). Periksa foto.', 'warn');
        }
    }

    async function onOdometerAfter(file) {
        var anchor = document.getElementById('photo_dashboard_after_error');
        hint(anchor, 'Membaca foto…');
        var s = await run(file, 'odometer');
        rememberJob('ocr_job_odometer_after', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(anchor, ''); return; }
        var start = parseInt((el('input[name="odometer_start"]') || {}).value || '', 10);
        if (!isNaN(start) && res.value < start) {
            hint(anchor, 'Km sesudah terbaca ' + fmt(res.value) + ', lebih kecil dari km sebelum (' + fmt(start) + '). Periksa foto.', 'bad');
        } else {
            hint(anchor, 'Km sesudah terbaca ' + fmt(res.value) + ' km.');
        }
    }

    async function onReceipt(file) {
        var qtyInput = document.getElementById('fuel_liters');
        var priceInput = el('input[name="fuel_total_price"]');
        hint(priceInput, 'Membaca struk…');
        var s = await run(file, 'receipt');
        rememberJob('ocr_job_receipt', s.id);
        var res = s.result || {};
        if (s.status !== 'done') { hint(priceInput, failedText(s), 'warn'); return; }

        var qty = isElectric() ? res.kwh : res.liters;
        if (qty) qty = Math.round(Number(qty) * 100) / 100;
        var unit = isElectric() ? 'kWh' : 'liter';
        var notes = [];

        if (qty) {
            if (!qtyInput.value) { qtyInput.value = qty; mark(qtyInput); hint(qtyInput, 'Terbaca otomatis dari struk: ' + qty + ' ' + unit + '. Periksa.'); }
            else if (Number(qtyInput.value) !== Number(qty)) { hint(qtyInput, 'Struk terbaca ' + qty + ' ' + unit + ', isian Anda ' + qtyInput.value + '. Periksa lagi.', 'warn'); }
        } else { notes.push(unit); }

        if (res.total) {
            if (!priceInput.value) { priceInput.value = res.total; mark(priceInput); hint(priceInput, 'Terbaca otomatis dari struk: Rp ' + fmt(res.total) + '. Periksa.'); }
            else if (Number(priceInput.value) !== Number(res.total)) { hint(priceInput, 'Struk terbaca Rp ' + fmt(res.total) + ', isian Anda Rp ' + fmt(priceInput.value) + '. Periksa lagi.', 'warn'); }
        } else { notes.push('total harga'); }

        if (notes.length) { hint(priceInput, 'Tidak terbaca otomatis: ' + notes.join(', ') + '. Isi manual.', 'warn'); }
    }

    // Titik masuk dari onFileChange (satu kali per foto yang dipilih)
    window.ocr_on_photo = function (key, file) {
        if (!file || !file.type || file.type.indexOf('image/') !== 0) return;
        if (key === 'photo_dashboard_before') onOdometerBefore(file);
        else if (key === 'photo_dashboard_after') onOdometerAfter(file);
        else if (key === 'receipt_file') onReceipt(file);
    };
})();
</script>

@endsection
