@extends('layouts.app_memos')
@section('title', 'Pengingat Memo')
@section('content')
<div class="w-full px-2 md:px-4 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-gray-800">Pengingat Memo Rutin</h1>
        <p class="text-sm text-gray-500">Berulang tiap bulan. Hanya Anda yang diingatkan, lewat email (tiap hari jam 08:00) dan angka di sidebar.</p>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-2 rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-2 rounded-lg">{{ $errors->first() }}</div>
    @endif

    <section class="bg-white border rounded-xl">
        <h2 class="px-4 py-3 border-b text-sm font-semibold">Perlu dikerjakan <span class="text-gray-400 font-normal">({{ $active->count() }})</span></h2>
        <ul class="divide-y">
            @forelse($active as $r)
            <li class="px-4 py-3 flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800">{{ $r->template->name }}</p>
                    <p class="text-xs text-red-600">{{ $r->periodLabel() }}</p>
                </div>
                <a href="{{ route('memos.create', ['template' => $r->template_id]) }}" class="text-sm text-blue-600 hover:underline">Buat memo</a>
                <form action="{{ route('memo-templates.reminder.done', $r->template_id) }}" method="POST">
                    @csrf
                    <button class="text-sm px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700">Selesai bulan ini</button>
                </form>
            </li>
            @empty
            <li class="px-4 py-6 text-sm text-gray-400 text-center">Tidak ada yang perlu dikerjakan sekarang.</li>
            @endforelse
        </ul>
    </section>

    <section class="bg-white border rounded-xl">
        <div class="px-4 py-3 border-b">
            <h2 class="text-sm font-semibold">Atur pengingat per template</h2>
            <p class="text-xs text-gray-500">Isi tanggal 1 sampai 31. Kosongkan lalu simpan untuk mematikan. Contoh 25 sampai 5 berarti sampai tanggal 5 bulan berikutnya.</p>
        </div>
        <ul class="divide-y">
            @forelse($templates as $t)
            <li class="px-4 py-3">
                <form action="{{ route('memo-templates.reminder', $t->id) }}" method="POST" class="flex flex-wrap items-center gap-3 text-sm text-gray-700">
                    @csrf
                    <span class="flex-1 min-w-0 font-medium text-gray-800">{{ $t->name }}</span>
                    <span>Tiap bulan, tanggal</span>
                    <input type="number" name="day_from" min="1" max="31" value="{{ $reminders->get($t->id)?->day_from }}" aria-label="Dari tanggal" class="border rounded-lg px-3 py-1" style="width:70px">
                    <span>sampai</span>
                    <input type="number" name="day_until" min="1" max="31" value="{{ $reminders->get($t->id)?->day_until }}" aria-label="Sampai tanggal" class="border rounded-lg px-3 py-1" style="width:70px">
                    <button class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg">Simpan</button>
                </form>
            </li>
            @empty
            <li class="px-4 py-6 text-sm text-gray-400 text-center">Belum ada template. Simpan dulu isian memo sebagai template di halaman Buat Memo Baru.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
