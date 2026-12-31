@extends('layouts.app_memos')
@section('title', 'Memo dari Invoice')
@section('content')
<div class="w-full px-2 md:px-4 max-w-2xl mx-auto">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-6">
        <h2 class="text-2xl font-bold">Memo dari Invoice Arandra</h2>
        <a href="{{ route('memos.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali ke Daftar Memo</a>
    </div>

    @if(session('error'))
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg">{{ session('error') }}</div>
    @endif
    <div id="pesan" role="alert" class="hidden mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg"></div>

    <form id="form_invoice" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <p class="text-sm text-gray-600">Pilih semua PDF sekaligus, boleh campur beberapa PT. Sistem membuat <strong>satu memo per PT</strong> dan setiap invoice menjadi satu baris. Anda bisa meninjau hasilnya sebelum memo dibuat.</p>
        <div>
            <label for="file_invoice" class="block text-sm font-medium text-gray-700 mb-1">File PDF</label>
            <input type="file" id="file_invoice" accept=".pdf,application/pdf" multiple required class="w-full border rounded-lg p-2 text-sm">
            <p id="jumlah" class="text-xs text-gray-500 mt-1"></p>
        </div>
        <button type="submit" id="kirim" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow-sm"><i class="fas fa-upload"></i> <span>Baca invoice</span></button>
    </form>

    <div class="bg-gray-50 rounded-xl p-4 mt-4 text-xs text-gray-500">
        <ul class="list-disc list-inside space-y-1">
            <li>Faktur pajak boleh ikut dipilih. Faktur tidak dibuatkan memo, hanya dicocokkan nilainya dan menjadi lampiran.</li>
            <li>Gunakan PDF asli dari pengelola, bukan hasil scan. Maksimal 5 MB per file.</li>
            <li>Batas bayar di memo mengikuti jatuh tempo di invoice.</li>
        </ul>
    </div>
</div>
<script>
(function () {
    const form = document.getElementById('form_invoice'), input = document.getElementById('file_invoice');
    const tombol = document.getElementById('kirim'), pesan = document.getElementById('pesan');
    const PER_KIRIM = 5;

    input.addEventListener('change', () => { document.getElementById('jumlah').textContent = input.files.length ? input.files.length + ' file dipilih' : ''; });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const file = [...input.files];
        if (!file.length || tombol.disabled) return;
        const teks = tombol.querySelector('span');
        tombol.disabled = true; tombol.classList.add('opacity-60'); pesan.classList.add('hidden');
        let token = '';
        try {
            for (let i = 0; i < file.length; i += PER_KIRIM) {
                teks.textContent = 'Membaca ' + Math.min(i + PER_KIRIM, file.length) + ' dari ' + file.length + ' file...';
                const data = new FormData();
                if (token) data.append('token', token);
                file.slice(i, i + PER_KIRIM).forEach(f => data.append('file[]', f));
                const r = await fetch(@json(route('memos.invoice.unggah')), {
                    method: 'POST', body: data,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(j.message || 'Upload gagal (kode ' + r.status + ').');
                token = j.token;
            }
            window.location.href = @json(route('memos.invoice.tinjau', 'TOKEN')).replace('TOKEN', token);
        } catch (err) {
            pesan.textContent = (err instanceof TypeError ? 'Koneksi terputus.' : err.message) + ' Silakan coba lagi.';
            pesan.classList.remove('hidden');
            teks.textContent = 'Baca invoice';
            tombol.disabled = false; tombol.classList.remove('opacity-60');
        }
    });
})();
</script>
@endsection
