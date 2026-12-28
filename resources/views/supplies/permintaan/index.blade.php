@extends('layouts.app_supplies_sidebar')
@section('title', 'Permintaan Supplies Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h2 class="text-xl font-semibold">Permintaan Supplies Saya</h2>
        <a href="{{ route('supplies.permintaan.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">+ Buat Permintaan</a>
    </div>

    <div class="bg-white p-4 rounded-xl border">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 items-end">
            <div class="w-full sm:w-auto">
                <label class="text-sm text-gray-600">Filter Status</label>
                <select name="status" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua</option>
                    <option value="pending" {{ request('status')=='pending' ? 'selected' : '' }}>Pending</option>
                    <option value="disetujui" {{ request('status')=='disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="ditolak" {{ request('status')=='ditolak' ? 'selected' : '' }}>Ditolak</option>
                    <option value="dibatalkan" {{ request('status')=='dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Filter</button>
                <a href="{{ route('supplies.permintaan.index') }}" class="flex-1 sm:flex-none text-center px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
            </div>
        </form>
    </div>

    <!-- Desktop Table -->
    <div class="bg-white rounded-xl border overflow-x-auto hidden md:block">
        <table class="w-full text-sm min-w-[800px]">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">No.</th>
                    <th class="px-4 py-3 text-left">Diajukan</th>
                    <th class="px-4 py-3 text-left">Barang</th>
                    <th class="px-4 py-3 text-left">Jumlah</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Diproses</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($permintaan as $p)
                <tr class="border-t">
                    <td class="px-4 py-2">#{{ $p->id }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $p->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-2">{{ $p->barang->nama_barang ?? '-' }}</td>
                    <td class="px-4 py-2">{{ number_format($p->jumlah) }} {{ $p->barang->satuan ?? '' }}
                        @if($p->jumlah_direvisi)<div class="text-xs text-yellow-700">disetujui {{ (float) $p->jumlah_disetujui }}</div>@endif
                    </td>
                    <td class="px-4 py-2">@include('supplies.permintaan._status', ['status' => $p->status])</td>
                    <td class="px-4 py-2 whitespace-nowrap">
                        @if($p->approved_at)
                            <div>{{ $p->approved_at->format('d M Y H:i') }}</div>
                            <div class="text-xs text-gray-400">dalam {{ $p->lama_proses }}</div>
                        @else
                            <span class="text-xs text-gray-400">Menunggu {{ $p->lama_proses }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 whitespace-nowrap">
                        <a href="{{ route('supplies.permintaan.show', $p->id) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                        @include('supplies.permintaan._batal', ['permintaan' => $p])
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-10 text-gray-500">Belum ada permintaan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Mobile Cards -->
    <div class="md:hidden space-y-4">
        @forelse($permintaan as $p)
        <div class="bg-white rounded-xl border p-4 shadow-sm">
            <div class="flex justify-between items-start">
                <p class="font-semibold">#{{ $p->id }}</p>
                @include('supplies.permintaan._status', ['status' => $p->status])
            </div>
            <div class="mt-2 text-sm text-gray-600 space-y-0.5">
                <p>Barang: {{ $p->barang->nama_barang ?? '-' }} ({{ number_format($p->jumlah) }} {{ $p->barang->satuan ?? '' }})</p>
                @if($p->jumlah_direvisi)<p class="text-yellow-700">Jumlah disetujui: {{ (float) $p->jumlah_disetujui }} {{ $p->barang->satuan ?? '' }}</p>@endif
                <p>Diajukan: {{ $p->created_at->format('d M Y H:i') }}</p>
                @if($p->approved_at)
                    <p>{{ ucfirst($p->status) }}: {{ $p->approved_at->format('d M Y H:i') }}
                        <span class="text-xs text-gray-400">(dalam {{ $p->lama_proses }})</span></p>
                @else
                    <p class="text-gray-400">Menunggu {{ $p->lama_proses }}</p>
                @endif
            </div>
            <div class="mt-3 flex items-center justify-between">
                <a href="{{ route('supplies.permintaan.show', $p->id) }}" class="text-blue-600 hover:underline text-sm">Detail →</a>
                @include('supplies.permintaan._batal', ['permintaan' => $p, 'kelas' => 'px-3 py-2 text-sm'])
            </div>
        </div>
        @empty
        <div class="text-center py-10 text-gray-500">Belum ada permintaan</div>
        @endforelse
    </div>

    {{ $permintaan->links() }}
</div>
@endsection
