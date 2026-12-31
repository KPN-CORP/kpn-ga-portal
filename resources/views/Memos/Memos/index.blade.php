@extends('layouts.app_memos')
@section('title', 'Daftar Memo')
@section('content')
<div class="w-full px-2 md:px-4">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-6">
        <div><h2 class="text-2xl font-bold text-gray-800">Daftar Memo</h2><p class="text-sm text-gray-500 mt-0.5">Cari, lihat, dan kelola memo Anda.</p></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('memos.import.form') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg shadow-sm">
                <i class="fas fa-file-excel text-green-600"></i> Import Excel
            </a>
            <a href="{{ route('memos.invoice.form') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg shadow-sm">
                <i class="fas fa-file-pdf text-red-600"></i> Dari Invoice
            </a>
            <a href="{{ route('memos.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow-sm"><i class="fas fa-plus"></i> Buat Memo</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 bg-green-50 text-green-700 text-sm px-4 py-2 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <form action="{{ route('memos.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Cari</label>
                <input type="text" name="cari" value="{{ request('cari') }}"
                    placeholder="Cari no. memo, perihal, atau nama pembuat"
                    class="w-full border px-3 py-2 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Dari tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="border px-3 py-2 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Sampai tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="border px-3 py-2 rounded-lg text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">
                <i class="fas fa-search"></i> Cari
            </button>
            @if(request()->hasAny(['cari', 'dari', 'sampai']))
                <a href="{{ route('memos.index') }}" class="px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
            @endif
            <a href="{{ route('memos.export', request()->only(['cari', 'dari', 'sampai'])) }}"
                class="ml-auto bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm shadow-sm">
                <i class="fas fa-download"></i> Unduh Excel
            </a>
        </form>

    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50 border-b">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                        <th class="px-5 py-3 text-left">Memo</th>
                        <th class="px-5 py-3 text-left">Pembuat</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($memos as $memo)
                    <tr class="hover:bg-blue-50/40 transition">
                        <td class="px-5 py-4 align-top max-w-md">
                            <a href="{{ route('memos.show', $memo) }}" class="block text-sm font-semibold text-gray-900 hover:text-blue-700">{{ $memo->memo_number ?? 'Belum bernomor' }}</a>
                            <div class="text-sm text-gray-600 mt-0.5 line-clamp-2">{{ $memo->perihal }}</div>
                        </td>
                        <td class="px-5 py-4 align-top whitespace-nowrap">
                            <div class="text-sm text-gray-800">{{ $memo->creator->name }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">{{ $memo->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</div>
                        </td>
                        <td class="px-5 py-4 align-top text-right whitespace-nowrap text-sm font-semibold text-gray-900">Rp {{ rupiah($memo->total_amount) }}</td>
                        <td class="px-5 py-4 align-top whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium {{ $memo->status=='draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' }}">
                                {{ $memo->status=='draft' ? 'Draf' : 'Tersimpan' }}
                            </span>
                            <div class="flex items-center gap-3 mt-2 text-gray-400">
                                @if($memo->attachments->count())
                                <div x-data="{ open: false }" class="relative inline-block">
                                    <button @click="open = !open" @click.outside="open = false"
                                        class="flex items-center gap-1 text-gray-500 hover:text-blue-600 text-sm">
                                        <i class="fas fa-paperclip"></i>
                                        <span class="text-xs">{{ $memo->attachments->count() }}</span>
                                    </button>
                                    <div x-show="open" x-cloak x-transition
                                        class="absolute right-0 top-7 z-20 w-56 bg-white border rounded-lg shadow-lg p-2 text-left">
                                        <p class="text-xs font-semibold text-gray-500 px-1 pb-1 border-b mb-1">Lampiran</p>
                                        <ul class="max-h-48 overflow-y-auto">
                                            @foreach($memo->attachments as $att)
                                            <li>
                                                <a href="{{ route('memos.attachments.download', $att) }}" target="_blank" rel="noopener"
                                                    class="flex items-center gap-2 px-1 py-1.5 rounded hover:bg-gray-50 text-xs text-gray-700">
                                                    <i class="fas {{ str_contains($att->mime_type,'pdf') ? 'fa-file-pdf text-red-500' : 'fa-file-image text-blue-500' }}"></i>
                                                    <span class="truncate flex-1">{{ $att->original_name }}</span>
                                                    <i class="fas fa-up-right-from-square text-gray-400"></i>
                                                </a>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endif
                                @if($memo->revisions->count())
                                    <div x-data="{ open: false }" class="relative inline-block">
                                        <button @click="open = !open" @click.outside="open = false"
                                            class="flex items-center gap-1 text-gray-500 hover:text-purple-600 text-sm" title="Riwayat Revisi">
                                            <i class="fas fa-clock-rotate-left"></i>
                                            <span class="text-xs">{{ $memo->revisions->count() }}</span>
                                        </button>
                                        <div x-show="open" x-cloak x-transition
                                            class="absolute right-0 top-7 z-20 w-72 bg-white border rounded-lg shadow-lg p-2 text-left">
                                            <p class="text-xs font-semibold text-gray-500 px-1 pb-1 border-b mb-1">Riwayat Revisi</p>
                                            <ul class="max-h-56 overflow-y-auto divide-y">
                                                @foreach($memo->revisions as $rev)
                                                <li class="px-1 py-1.5 text-xs text-gray-700">
                                                    <div class="flex justify-between items-center">
                                                        <span class="font-medium">Revisi #{{ $rev->revision_number }}</span>
                                                        <span class="text-gray-400">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</span>
                                                    </div>
                                                    <div class="text-gray-500">oleh {{ optional($rev->revisedBy)->name ?? '—' }}</div>
                                                    @if(!empty($rev->changed_fields))
                                                        <ul class="mt-1 list-disc list-inside text-gray-500">
                                                            @foreach($rev->changed_fields as $change)
                                                                <li>{{ $change['label'] }} diubah</li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 align-top whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('memos.show', $memo) }}" class="px-3 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-medium">Lihat</a>
                                @if(in_array($memo->status, ['draft', 'submitted']) && auth()->user()->can('update', $memo))
                                    <a href="{{ route('memos.edit', $memo) }}" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 text-sm font-medium">{{ $memo->status === 'draft' ? 'Edit' : 'Revisi' }}</a>
                                @endif
                                @if($memo->status === 'draft' && auth()->user()->can('delete', $memo))
                                    <form action="{{ route('memos.destroy', $memo) }}" method="POST" onsubmit="return confirm('Hapus draf ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2 py-1.5 text-red-500 hover:text-red-700" title="Hapus draf"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-3xl mb-2 block text-gray-300"></i>
                            Belum ada memo. <a href="{{ route('memos.create') }}" class="text-blue-600 hover:underline">Buat memo pertama</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t">
            {{ $memos->links() }}
        </div>
    </div>
</div>
@endsection
