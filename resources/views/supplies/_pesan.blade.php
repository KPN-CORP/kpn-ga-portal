{{-- Pesan hasil aksi (sukses / sebagian gagal / gagal) untuk semua halaman Supplies --}}
@if(session('success'))
    <div role="status" class="mb-4 p-4 rounded-lg border bg-green-50 border-green-200 text-green-800 text-sm">{{ session('success') }}</div>
@endif
@if(session('warning'))
    <div role="alert" class="mb-4 p-4 rounded-lg border bg-yellow-50 border-yellow-200 text-yellow-800 text-sm">{{ session('warning') }}</div>
@endif
@if($errors->any())
    <div role="alert" class="mb-4 p-4 rounded-lg border bg-red-50 border-red-200 text-red-700 text-sm">
        @foreach($errors->all() as $pesan)
            <p>{{ $pesan }}</p>
        @endforeach
    </div>
@endif
