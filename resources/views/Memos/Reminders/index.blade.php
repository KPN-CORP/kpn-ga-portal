@extends('layouts.app_memos')
@section('title', 'Pengingat Memo')
@section('content')
<div class="w-full px-2 md:px-4 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-gray-800">Pengingat Memo</h1>
        <p class="text-sm text-gray-500">Hanya pengingat yang Anda pasang sendiri. Atur rentangnya di form atau halaman detail memo.</p>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-2 rounded-lg">{{ session('success') }}</div>
    @endif

    @foreach([['Sedang berjalan', $due, true, 'Tidak ada pengingat yang sedang berjalan.'], ['Akan datang', $upcoming, false, 'Belum ada pengingat berikutnya.']] as [$judul, $rows, $isDue, $kosong])
    <section class="bg-white border rounded-xl">
        <h2 class="px-4 py-3 border-b text-sm font-semibold">{{ $judul }} <span class="text-gray-400 font-normal">({{ $rows->count() }})</span></h2>
        <ul class="divide-y">
            @forelse($rows as $r)
            <li class="px-4 py-3 flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800">{{ $r->memo->perihal }}</p>
                    <p class="text-xs text-gray-500">{{ $r->memo->memo_number }}, dibuat {{ $r->memo->creator?->name ?? '-' }}</p>
                </div>
                <span class="text-sm {{ $isDue ? 'text-red-600' : 'text-gray-600' }}">{{ $r->rangeLabel() }}</span>
                <a href="{{ route('memos.show', $r->memo) }}" class="text-sm text-blue-600 hover:underline">Buka memo</a>
                @if($isDue)
                <form action="{{ route('memo-reminders.done', $r->id) }}" method="POST">
                    @csrf
                    <button class="text-sm px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700">Tandai selesai</button>
                </form>
                @endif
            </li>
            @empty
            <li class="px-4 py-6 text-sm text-gray-400 text-center">{{ $kosong }}</li>
            @endforelse
        </ul>
    </section>
    @endforeach
</div>
@endsection
