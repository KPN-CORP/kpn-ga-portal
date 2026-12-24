@extends('layouts.app_work_sidebar')

@section('title', 'Target Pekerjaan')
@section('breadcrumb', 'Target')

@section('content')
<div class="bg-white p-6 rounded-lg shadow max-w-4xl">
    <div class="flex flex-wrap justify-between items-end gap-3 mb-2">
        <div>
            <h2 class="text-xl font-semibold">Target Pekerjaan Tahun {{ $year }}</h2>
            <p class="text-sm text-gray-500 mt-1">Isi jumlah target pengerjaan selama 1 tahun per kategori. Di grafik, target bulanan dihitung target tahunan ÷ 12. Kosongkan kolom jika kategori tidak punya target. Centang KPI Terbalik untuk kategori yang makin sedikit makin baik (Corrective Maintenance): pencapaian dihitung Target ÷ Realisasi.</p>
            <p class="text-sm text-gray-500 mt-1">Cara Hitung: <b>Per laporan</b> = 1 laporan dihitung 1. <b>Input angka</b> = cukup isi jumlah per hari di halaman Input Harian, tanpa membuat laporan. Cara Hitung dan KPI Terbalik berlaku untuk semua tahun.</p>
        </div>
        <form method="GET" action="{{ route('work-reports.targets.index') }}" class="flex items-end gap-2">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tahun</label>
                <select name="year" class="border-gray-300 px-3 py-2 rounded-lg text-sm" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded my-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded my-4">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('work-reports.targets.store') }}" class="mt-4">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cara Hitung</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Target / Tahun</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">≈ / Bulan</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase" title="Makin sedikit realisasi makin baik (mis. Corrective Maintenance)">KPI Terbalik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($categories as $cat)
                        @php $val = old('target.' . $cat->id, $targets->get($cat->id)); @endphp
                        <tr>
                            <td class="px-4 py-3">{{ $cat->name }}</td>
                            <td class="px-4 py-3">
                                @php $cara = old('cara.' . $cat->id, $cat->input_angka ? 'angka' : 'laporan'); @endphp
                                <select name="cara[{{ $cat->id }}]" aria-label="Cara hitung {{ $cat->name }}" class="rounded-md border-gray-300 py-1.5 px-3">
                                    <option value="laporan" {{ $cara === 'laporan' ? 'selected' : '' }}>Per laporan</option>
                                    <option value="angka" {{ $cara === 'angka' ? 'selected' : '' }}>Input angka</option>
                                </select>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <input type="number" min="0" step="1" inputmode="numeric"
                                       name="target[{{ $cat->id }}]" value="{{ $val }}"
                                       data-perbulan="perbulan-{{ $cat->id }}"
                                       class="target-input w-32 text-right rounded-md border-gray-300 py-1.5 px-3" placeholder="-">
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500" id="perbulan-{{ $cat->id }}">-</td>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" name="inverse[{{ $cat->id }}]" value="1" class="rounded border-gray-300"
                                       {{ old('inverse.' . $cat->id, $cat->lower_is_better) ? 'checked' : '' }}>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 border-t pt-4">
            <h3 class="text-sm font-semibold text-gray-700">Teks Status KPI</h3>
            <p class="text-xs text-gray-500 mb-3">Teks yang tampil di kolom Status pada grafik Realisasi vs Target. Kosongkan untuk memakai teks bawaan.</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Di atas 100%</label>
                    <input type="text" name="status_over" maxlength="60" value="{{ old('status_over', $statusLabels['status_over']) }}" class="w-full rounded-md border-gray-300 py-1.5 px-3">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tepat 100%</label>
                    <input type="text" name="status_met" maxlength="60" value="{{ old('status_met', $statusLabels['status_met']) }}" class="w-full rounded-md border-gray-300 py-1.5 px-3">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Di bawah 100%</label>
                    <input type="text" name="status_under" maxlength="60" value="{{ old('status_under', $statusLabels['status_under']) }}" class="w-full rounded-md border-gray-300 py-1.5 px-3">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2 mt-6">
            @if(auth()->user()->isWorkUser() || auth()->user()->isWorkAdmin())
                <a href="{{ route('work-reports.input-harian.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md">Input Harian</a>
            @endif
            <a href="{{ route('work-reports.chart', ['chart_type' => 'target', 'view' => 'year', 'year' => $year]) }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md">Lihat Grafik</a>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Simpan Target</button>
        </div>
    </form>
</div>

<script>
    // Perkiraan target per bulan (target tahunan ÷ 12), diperbarui saat mengetik
    function hitungPerBulan(input) {
        const el = document.getElementById(input.dataset.perbulan);
        const v = parseInt(input.value, 10);
        el.textContent = isNaN(v) ? '-' : (v / 12).toLocaleString('id-ID', { maximumFractionDigits: 1 });
    }
    document.querySelectorAll('.target-input').forEach(function (i) {
        hitungPerBulan(i);
        i.addEventListener('input', function () { hitungPerBulan(i); });
    });
</script>
@endsection
