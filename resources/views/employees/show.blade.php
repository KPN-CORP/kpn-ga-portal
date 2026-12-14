@extends('layouts.app-sidebar')

@section('title', 'Employee Profile')

@section('content')
@php
    $date = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y H:i') : null;
    $manager = fn ($id) => $id ? ($managers[$id] ?? $id) : null;

    $sections = [
        'Identitas' => [
            'Nama' => $employee->nama_pelanggan,
            'NIK' => $nik,
            'Username' => $employee->username_pelanggan,
        ],
        'Pekerjaan' => [
            'Grup perusahaan' => $hcis?->group_company,
            'Perusahaan' => $hcis?->company_name,
            'Business unit' => $employee->bisnis_unit,
            'Unit' => $hcis?->unit,
            'Departemen' => $employee->departemen,
            'PIC' => $employee->pic ?? null,
        ],
        'Lokasi' => [
            'Area kantor' => $hcis?->office_area,
            'Lantai' => $employee->lantai_aktif ?? null,
        ],
        'Atasan' => [
            'Atasan L1' => $manager($hcis?->manager_l1_id),
            'Atasan L2' => $manager($hcis?->manager_l2_id),
        ],
        'Kontak' => [
            'Email' => $employee->email_pelanggan,
            'No. HP' => $employee->no_hp_pelanggan,
        ],
    ];

    if ($isAdmin) {
        $sections['Akun'] = [
            'Role' => $employee->role_akses ?? null,
            'Login terakhir' => $date($login?->last_login_at),
            'Dibuat' => $date($employee->created_at ?? null),
            'Diubah' => $date($employee->updated_at ?? null),
        ];
    }
@endphp

<div class="space-y-4 pb-10">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <h1 class="min-w-0 break-words text-lg font-semibold text-gray-800">{{ $employee->nama_pelanggan }}</h1>
        <a href="{{ route('employees.index') }}" class="whitespace-nowrap text-sm text-blue-600 hover:underline">← Kembali</a>
    </div>

    <div class="bg-white rounded-xl shadow divide-y divide-gray-100">
        @foreach($sections as $title => $fields)
            <section class="p-4 sm:p-6">
                <h2 class="text-sm font-semibold text-gray-700 mb-4">{{ $title }}</h2>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($fields as $label => $value)
                        <div class="min-w-0">
                            <dt class="text-[11px] uppercase text-gray-500">{{ $label }}</dt>
                            <dd class="text-sm font-medium text-gray-900 break-words">{{ $value ?: '-' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
</div>
@endsection
