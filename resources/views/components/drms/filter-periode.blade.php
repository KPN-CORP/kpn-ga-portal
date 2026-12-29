@props([
    'year'       => null,   // int|null (null = semua tahun)
    'month'      => null,   // int|null (null = semua bulan)
    'yearCount'  => 3,      // jumlah tahun terakhir yang ditawarkan
    'yearsAhead' => 0,      // tahun ke depan yang ditawarkan; > 0 = bulan mendatang ikut bisa dipilih
    'ikon'       => '📅 ',  // ikon di depan label; kosongkan bila halamannya tanpa ikon
    'labelClass' => 'block text-xs font-medium text-gray-600 mb-1',
    'selectClass'=> 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500',
])

@php
    $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $curY  = now()->year;
    $curM  = now()->month;
    $uid   = 'periode_' . substr(md5(uniqid('', true)), 0, 6);
@endphp

<div>
    <label class="{{ $labelClass }}" for="{{ $uid }}_year">{{ $ikon }}Tahun</label>
    <select name="year" id="{{ $uid }}_year" class="{{ $selectClass }}">
        <option value="all" {{ $year === null ? 'selected' : '' }}>Semua Tahun</option>
        @for ($y = $curY + $yearsAhead; $y > $curY - $yearCount; $y--)
            <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
        @endfor
    </select>
</div>
<div>
    <label class="{{ $labelClass }}" for="{{ $uid }}_month">{{ $ikon }}Bulan</label>
    <select name="month" id="{{ $uid }}_month" class="{{ $selectClass }}" {{ $year === null ? 'disabled' : '' }}>
        <option value="all" {{ $month === null ? 'selected' : '' }}>Semua Bulan</option>
        @foreach ($bulan as $i => $nama)
            <option value="{{ $i + 1 }}" {{ (int) $month === $i + 1 ? 'selected' : '' }}
                {{ (!$yearsAhead && $year === $curY && $i + 1 > $curM) ? 'disabled' : '' }}>{{ $nama }}</option>
        @endforeach
    </select>
</div>

<script>
(function () {
    var y = document.getElementById(@json($uid . '_year'));
    var m = document.getElementById(@json($uid . '_month'));
    var curY = {{ $curY }}, curM = {{ $curM }}, mendatang = {{ $yearsAhead ? 'true' : 'false' }};
    function sync() {
        var allYears = y.value === 'all';
        m.disabled = allYears;
        if (allYears) m.value = 'all';
        Array.prototype.forEach.call(m.options, function (o) {
            if (o.value === 'all') return;
            o.disabled = !mendatang && (parseInt(y.value, 10) === curY && parseInt(o.value, 10) > curM);
        });
        if (m.selectedOptions[0] && m.selectedOptions[0].disabled) m.value = 'all';
    }
    y.addEventListener('change', sync);
    sync();
})();
</script>
