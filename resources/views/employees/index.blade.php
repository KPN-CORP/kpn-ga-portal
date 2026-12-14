@extends('layouts.app-sidebar')

@section('title', 'Employees')

@section('content')
<div class="space-y-4 text-sm text-gray-800">
    <div class="flex items-baseline justify-between">
        <h1 class="text-lg font-semibold">Employees</h1>
        <span class="text-gray-500">{{ $employees->total() }} karyawan</span>
    </div>

    <form method="GET" class="bg-white rounded-xl shadow p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, NIK, email, no. HP"
               class="border rounded-lg px-3 py-2">
        @foreach(['bu' => ['Semua BU', $buList], 'dept' => ['Semua departemen', $deptList], 'area' => ['Semua lokasi', $areaList]] as $name => [$label, $list])
            <select name="{{ $name }}" class="border rounded-lg px-3 py-2 bg-white">
                <option value="">{{ $label }}</option>
                @foreach($list as $item)
                    <option value="{{ $item }}" @selected($filters[$name] === (string) $item)>{{ $item }}</option>
                @endforeach
            </select>
        @endforeach
        <div class="flex gap-2">
            <button class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2">Cari</button>
            <a href="{{ route('employees.index') }}" class="px-3 py-2 rounded-lg bg-gray-100 hover:bg-gray-200">Reset</a>
        </div>
    </form>

    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase text-left">
                <tr>
                    @foreach(['Karyawan', 'BU / Departemen', 'Lokasi', 'Kontak', ''] as $head)
                        <th class="px-4 py-3">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($employees as $e)
                    @php $h = $hcis->get($e->nik); @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ $e->nama_pelanggan }}</div>
                            <div class="text-gray-500">{{ $e->nik ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $e->bisnis_unit ?: '-' }}</div>
                            <div class="text-gray-500">{{ $e->departemen ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $h?->office_area ?: '-' }}</div>
                            <div class="text-gray-500">Lantai {{ ($e->lantai_aktif ?? null) ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $e->email_pelanggan ?: '-' }}</div>
                            <div class="text-gray-500">{{ $e->no_hp_pelanggan ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employees.show', $e->id_pelanggan) }}" class="text-indigo-600 hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">Data tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links('pagination::tailwind') }}
</div>
@endsection
