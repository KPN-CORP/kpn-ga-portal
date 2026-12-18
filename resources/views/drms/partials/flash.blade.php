{{-- Pesan sukses / error standar halaman DRMS. --}}
@if(session('success'))
    <div class="flex items-start gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl mb-4 text-sm">
        <i class="fas fa-circle-check mt-0.5"></i><span>{{ session('success') }}</span>
    </div>
@endif
@if(session('error'))
    <div class="flex items-start gap-2 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl mb-4 text-sm">
        <i class="fas fa-circle-exclamation mt-0.5"></i><span>{{ session('error') }}</span>
    </div>
@endif
@if($errors->any())
    <div class="flex items-start gap-2 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl mb-4 text-sm">
        <i class="fas fa-circle-exclamation mt-0.5"></i>
        <ul class="space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
