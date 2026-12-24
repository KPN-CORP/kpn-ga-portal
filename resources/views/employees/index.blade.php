@extends('layouts.app-sidebar')

@section('title', 'Employees')

@section('content')
<div class="space-y-4 text-sm text-gray-800">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="text-lg font-semibold">Employees</h1>
        <span class="text-gray-500">{{ number_format($employees->total()) }} karyawan</span>
    </div>

    {{-- HP: 1 kolom | tab & laptop: 2 kolom | layar lebar (xl): 5 kolom sebaris.
         text-base di HP supaya iOS tidak otomatis zoom saat kolom diketuk. --}}
    <form method="GET" class="bg-white rounded-xl shadow p-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, NIK, email, no. HP"
               class="w-full min-w-0 border sm:text-sm sm:col-span-2 xl:col-span-1 px-3 py-2 rounded-lg text-sm">
        @foreach(['bu' => ['Semua BU', $buList], 'dept' => ['Semua departemen', $deptList], 'area' => ['Semua lokasi', $areaList]] as $name => [$label, $list])
            <select name="{{ $name }}" class="w-full min-w-0 border bg-white sm:text-sm px-3 py-2 rounded-lg text-sm">
                <option value="">{{ $label }}</option>
                @foreach($list as $item)
                    <option value="{{ $item }}" @selected($filters[$name] === (string) $item)>{{ $item }}</option>
                @endforeach
            </select>
        @endforeach
        <div class="flex gap-2">
            <button class="flex-1 px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Cari</button>
            <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
        </div>
    </form>

    {{-- Lokasi & kontak sengaja tidak ditampilkan di daftar; lihat halaman Detail.
         HP (<md): BU / departemen dipindah ke bawah nama, jadi tabel tidak perlu geser kanan. --}}
    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase text-left">
                <tr>
                    <th class="px-4 py-3">Karyawan</th>
                    <th class="px-4 py-3 hidden md:table-cell">BU / Departemen</th>
                    <th class="px-4 py-3 w-px"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($employees as $e)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 min-w-0">
                            <div class="font-semibold break-words">{{ $e->nama_pelanggan }}</div>
                            <div class="text-gray-500">{{ $e->nik ?: '-' }}</div>
                            <div class="md:hidden mt-1 text-xs text-gray-500 break-words">{{ collect([$e->bisnis_unit, $e->departemen])->filter()->implode(' · ') ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell">
                            <div>{{ $e->bisnis_unit ?: '-' }}</div>
                            <div class="text-gray-500">{{ $e->departemen ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employees.show', $e->id_pelanggan) }}"
                               class="inline-flex items-center rounded bg-indigo-50 px-3 py-1 font-medium text-indigo-600 hover:bg-indigo-100 whitespace-nowrap text-xs">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-10 text-center text-gray-500">Data tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links('pagination::tailwind') }}
</div>
@endsection
