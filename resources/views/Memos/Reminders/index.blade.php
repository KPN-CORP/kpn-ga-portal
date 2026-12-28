@extends('layouts.app_memos')
@section('title', 'Pengingat Memo')
@section('content')
<div class="w-full px-2 md:px-4 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-gray-800">Pengingat Memo Rutin</h1>
        <p class="text-sm text-gray-500">Berulang tiap bulan, atau hanya di bulan yang Anda pilih (mis. per 3 bulan). Hanya Anda yang diingatkan, lewat email (tiap hari jam 08:00) dan angka di sidebar.</p>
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
                    <p class="text-xs text-red-600">{{ $r->periodLabel() }} <span class="text-gray-400">· {{ $r->monthsLabel() }}</span></p>
                </div>
                <a href="{{ route('memos.create', ['template' => $r->template_id]) }}" class="text-sm text-blue-600 hover:underline">Buat memo</a>
                <form action="{{ route('memo-templates.reminder.done', $r->template_id) }}" method="POST">
                    @csrf
                    <button class="text-sm px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700">Selesai periode ini</button>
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
            <p class="text-xs text-gray-500">Isi tanggal 1 sampai 31, lalu pilih bulannya (kosong = tiap bulan). Kosongkan tanggal lalu simpan untuk mematikan. Contoh 25 sampai 5 berarti sampai tanggal 5 bulan berikutnya.</p>
        </div>
        <ul class="divide-y">
            @forelse($templates as $t)
            @php $rem = $reminders->get($t->id); @endphp
            <li class="px-4 py-3">
                <form action="{{ route('memo-templates.reminder', $t->id) }}" method="POST" class="space-y-2 text-sm text-gray-700"
                      x-data="reminderRow(@js($rem ? $rem->monthList() : []))">
                    @csrf
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="w-full sm:w-auto sm:flex-1 min-w-0 font-medium text-gray-800">
                            {{ $t->name }}
                            @if($rem && $rem->nextStart())
                                <span class="block text-xs font-normal text-gray-400">Berikutnya mulai {{ $rem->nextStart()->locale('id')->translatedFormat('d M Y') }}</span>
                            @endif
                        </span>
                        <span>Tanggal</span>
                        <input type="number" name="day_from" min="1" max="31" value="{{ $rem?->day_from }}" aria-label="Dari tanggal" class="border rounded-lg px-3 py-1" style="width:70px">
                        <span>sampai</span>
                        <input type="number" name="day_until" min="1" max="31" value="{{ $rem?->day_until }}" aria-label="Sampai tanggal" class="border rounded-lg px-3 py-1" style="width:70px">
                        <button class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg">Simpan</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="months = []" class="rem-chip" :class="months.length === 0 && 'is-on'">Tiap bulan</button>
                        <button type="button" @click="every(3)" class="rem-chip">Per 3 bulan</button>
                        <button type="button" @click="every(6)" class="rem-chip">Per 6 bulan</button>
                        <span class="mx-1 h-4 border-l"></span>
                        @foreach(\App\Models\Memos\MemoTemplateReminder::MONTH_NAMES as $num => $label)
                            <label class="rem-chip" :class="months.includes({{ $num }}) && 'is-on'">
                                <input type="checkbox" name="months[]" value="{{ $num }}" x-model.number="months" class="sr-only">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </form>
            </li>
            @empty
            <li class="px-4 py-6 text-sm text-gray-400 text-center">Belum ada template. Simpan dulu isian memo sebagai template di halaman Buat Memo Baru.</li>
            @endforelse
        </ul>
    </section>
</div>
<style>
    .rem-chip { display:inline-flex; align-items:center; padding:2px 10px; border:1px solid #e5e7eb; border-radius:999px; font-size:12px; color:#4b5563; background:#fff; cursor:pointer; user-select:none; }
    .rem-chip:hover { background:#f9fafb; }
    .rem-chip.is-on { background:#dbeafe; border-color:#93c5fd; color:#1d4ed8; }
</style>
<script>
    // Pilihan bulan pengingat. "Per N bulan" dimulai dari bulan pertama yang dipilih (atau bulan ini).
    function reminderRow(initial) {
        return {
            months: initial,
            every(step) {
                const start = this.months.length ? Math.min(...this.months) : (new Date().getMonth() + 1);
                const list = [];
                for (let m = start; list.length < 12 / step; m += step) list.push(((m - 1) % 12) + 1);
                this.months = list.sort((a, b) => a - b);
            },
        };
    }
</script>
@endsection
