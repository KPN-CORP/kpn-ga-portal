{{-- Pesan hasil proses (berhasil / gagal / validasi) --}}
@if(session('success'))
<div role="status" class="flex items-start gap-2 p-3 rounded-lg border border-green-200 bg-green-50 text-green-800 text-sm">
    <i class="fas fa-check-circle mt-0.5"></i><span>{{ session('success') }}</span>
</div>
@endif
@if(session('error') || $errors->any())
<div role="alert" class="flex items-start gap-2 p-3 rounded-lg border border-red-200 bg-red-50 text-red-800 text-sm">
    <i class="fas fa-exclamation-circle mt-0.5"></i><span>{{ session('error') ?: $errors->first() }}</span>
</div>
@endif
