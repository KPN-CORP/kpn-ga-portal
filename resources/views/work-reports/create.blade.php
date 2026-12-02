@extends('layouts.app_work_sidebar')

@section('title', 'Tambah Laporan Pekerjaan')
@section('breadcrumb', 'Tambah Laporan')

@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-lg shadow">
    <h2 class="text-xl font-semibold mb-4">Tambah Laporan Baru</h2>

    <form method="POST" action="{{ route('work-reports.store') }}" enctype="multipart/form-data" id="reportForm">
        @csrf

        <!-- Tiket Helpdesk (opsional) -->
        <div class="mb-4 p-4 rounded-lg border border-blue-100 bg-blue-50/50">
            <label class="block text-sm font-medium text-gray-700">Tiket Helpdesk (opsional)</label>
            <select name="help_tiket_id" id="help_tiket_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                <option value="">Tidak terkait tiket</option>
                @foreach($tikets as $t)
                    <option value="{{ $t->id }}" {{ (string) $selectedTiket === (string) $t->id ? 'selected' : '' }}>
                        {{ $t->nomor_tiket }} - {{ \Illuminate\Support\Str::limit($t->judul, 70) }}
                        @if($bantuSemua && $t->ditugaskan_ke != $pelId)
                            (PIC: {{ optional($t->ditugaskanKe)->nama_lengkap ?? '-' }})
                        @endif
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">
                @if($bantuSemua)
                    Semua tiket ON_PROCESS (akses penuh); tiket PIC lain diberi keterangan PIC. Data tiket & foto pertamanya diambil otomatis.
                @else
                    Hanya tiket ON_PROCESS yang Anda tangani. Data tiket & foto pertamanya diambil otomatis.
                @endif
                Saat laporan disimpan, hasil pekerjaan dan foto dikirim ke tiket, lalu tiket <strong>langsung CLOSED</strong>.
            </p>
            @error('help_tiket_id')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror

            <div id="tiketPreview" class="hidden mt-3 flex gap-3 items-start">
                <a id="tiketFotoLink" href="#" target="_blank" class="hidden shrink-0">
                    <img id="tiketFoto" src="" alt="Foto tiket" class="w-24 h-24 object-cover rounded-md border">
                </a>
                <div class="text-sm text-gray-700 min-w-0">
                    <div class="font-semibold" id="tiketNomor"></div>
                    <div id="tiketJudul"></div>
                    <div class="text-xs text-gray-500 mt-1" id="tiketInfo"></div>
                </div>
            </div>
        </div>

        <!-- Kategori -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Kategori Pekerjaan</label>
            <select name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="">Pilih kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Foto Progres -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Foto Progres (opsional)</label>
            <input type="file" name="photo_before" accept="image/*" class="mt-1 block w-full" id="photo_before">
            <p class="text-xs text-gray-500 mt-1" id="photoBeforeHint">Bisa ambil langsung dari kamera HP. Maksimal 20 MB (akan dikompres). Jika memilih tiket dan dikosongkan, foto pertama dari tiket dipakai.</p>
            @error('photo_before')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Foto Selesai -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Foto Selesai (opsional)</label>
            <input type="file" name="photo_after" accept="image/*" class="mt-1 block w-full" id="photo_after">
            <p class="text-xs text-gray-500 mt-1">Bisa ambil langsung dari kamera HP. Maksimal 20 MB (akan dikompres).</p>
            @error('photo_after')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Lantai & Lokasi -->
        <div class="grid grid-cols-2 gap-4">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Lantai</label>
                <input type="text" name="floor" value="{{ old('floor') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                @error('floor')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Lokasi</label>
                <input type="text" name="location" value="{{ old('location') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                @error('location')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Tanggal -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Tanggal Pekerjaan</label>
            <div class="grid grid-cols-2 gap-4 mt-1">
                <div>
                    <span class="block text-xs text-gray-500 mb-1">Mulai</span>
                    <input type="date" name="report_date" id="report_date" value="{{ old('report_date', now()->format('Y-m-d')) }}" class="block w-full rounded-md border-gray-300 shadow-sm" required>
                </div>
                <div>
                    <span class="block text-xs text-gray-500 mb-1">Selesai (opsional, isi jika lebih dari 1 hari)</span>
                    <input type="date" name="report_date_end" id="report_date_end" value="{{ old('report_date_end') }}" class="block w-full rounded-md border-gray-300 shadow-sm">
                </div>
            </div>
            @error('report_date')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
            @error('report_date_end')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Jam Mulai & Selesai -->
        <div class="grid grid-cols-2 gap-4">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Jam Mulai</label>
                <input type="time" name="start_time" value="{{ old('start_time') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                @error('start_time')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Jam Selesai</label>
                <input type="time" name="end_time" value="{{ old('end_time') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                @error('end_time')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Keterangan -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700">Keterangan Pekerjaan</label>
            <textarea name="description" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>{{ old('description') }}</textarea>
            @error('description')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <a href="{{ route('work-reports.index') }}" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md mr-2">Batal</a>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Simpan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tikets = @json($tiketData);
    const sel   = document.getElementById('help_tiket_id');
    if (!sel) return;
    const box   = document.getElementById('tiketPreview');
    const img   = document.getElementById('tiketFoto');
    const link  = document.getElementById('tiketFotoLink');
    const desc  = document.querySelector('textarea[name="description"]');
    const cat   = document.querySelector('select[name="category_id"]');
    let autoDesc = null;

    function apply() {
        const t = tikets.find(x => String(x.id) === String(sel.value));
        if (!t) {
            box.classList.add('hidden');
            if (desc && autoDesc !== null && desc.value === autoDesc) desc.value = '';
            autoDesc = null;
            return;
        }
        box.classList.remove('hidden');
        document.getElementById('tiketNomor').textContent = t.nomor;
        document.getElementById('tiketJudul').textContent = t.judul || '';
        document.getElementById('tiketInfo').textContent  = [t.kategori ? 'Kategori helpdesk: ' + t.kategori : '', t.pic ? 'PIC: ' + t.pic : ''].filter(Boolean).join(' | ');
        if (t.foto_url) {
            img.src = t.foto_url; link.href = t.foto_url; link.classList.remove('hidden');
        } else {
            img.removeAttribute('src'); link.classList.add('hidden');
        }

        // Isi keterangan dari tiket (tidak menimpa ketikan sendiri)
        if (desc) {
            const text = [t.judul, t.deskripsi].filter(Boolean).join('\n');
            if (desc.value.trim() === '' || (autoDesc !== null && desc.value === autoDesc)) {
                desc.value = text;
                autoDesc = text;
            }
        }
        // Kategori: pilih otomatis kalau nama kategori helpdesk sama dengan kategori pekerjaan
        if (cat && t.category_id && !cat.value) cat.value = String(t.category_id);
    }

    sel.addEventListener('change', apply);
    apply();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const s = document.getElementById('report_date');
    const e = document.getElementById('report_date_end');
    if (!s || !e) return;
    function sync() {
        e.min = s.value || '';
        if (e.value && s.value && e.value < s.value) e.value = s.value;
    }
    s.addEventListener('change', sync);
    sync();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reportForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        const beforeInput = document.getElementById('photo_before');
        const afterInput = document.getElementById('photo_after');
        const hasFiles = (beforeInput && beforeInput.files.length) || (afterInput && afterInput.files.length);

        // Jika tidak ada file baru, biarkan form submit normal
        if (!hasFiles) {
            return;
        }

        // Jika ada file, kita tangani dengan fetch dan kompresi
        e.preventDefault();
        handleSubmitWithCompression(form);
    });

    async function handleSubmitWithCompression(form) {
        const beforeInput = document.getElementById('photo_before');
        const afterInput = document.getElementById('photo_after');
        const filesToCompress = [];

        if (beforeInput && beforeInput.files.length) {
            filesToCompress.push({ input: beforeInput, name: 'photo_before' });
        }
        if (afterInput && afterInput.files.length) {
            filesToCompress.push({ input: afterInput, name: 'photo_after' });
        }

        const formData = new FormData(form);

        for (const { input, name } of filesToCompress) {
            const file = input.files[0];
            try {
                // Pastikan imageCompression tersedia (library sudah di-load di layout)
                if (typeof imageCompression === 'function') {
                    const compressed = await imageCompression(file, {
                        maxSizeMB: 2,
                        maxWidthOrHeight: 1200,
                        useWebWorker: true,
                        fileType: 'image/jpeg',
                        initialQuality: 0.75,
                    });
                    formData.set(name, compressed, file.name);
                } else {
                    // Jika library tidak ada, gunakan file asli
                    formData.set(name, file);
                }
            } catch (err) {
                console.warn('Kompresi gagal, menggunakan file asli', err);
                formData.set(name, file);
            }
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!token) {
            alert('CSRF token tidak ditemukan. Silakan refresh halaman.');
            return;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (response.redirected) {
                // Jika server mengembalikan redirect, ikuti
                window.location.href = response.url;
                return;
            }

            if (response.ok) {
                const result = await response.json();
                if (result.redirect) {
                    window.location.href = result.redirect;
                } else {
                    window.location.href = '{{ route("work-reports.index") }}';
                }
            } else {
                // Coba ambil pesan error dari response
                let msg = 'Terjadi kesalahan (' + response.status + ').';
                try {
                    const j = await response.json();
                    if (j.errors) {
                        msg = Object.values(j.errors).flat().join('\n');
                    } else if (j.message) {
                        msg = j.message;
                    }
                } catch (e) { /* biarkan pesan default */ }
                alert(msg);
            }
        } catch (err) {
            alert('Network error: ' + err.message);
        }
    }
});
</script>
@endpush