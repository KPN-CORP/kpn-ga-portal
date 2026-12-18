{{-- Panduan alur reimburse untuk driver. $active: 1 = catat, 2 = ajukan, 3 = disetujui. --}}
@php $active = $active ?? 1; @endphp
<div class="drv-card p-3 mb-4">
    <ol class="grid grid-cols-3 gap-2 text-center text-[11px] sm:text-xs">
        @foreach([
            1 => ['icon' => 'fa-pen-to-square', 'title' => 'Catat',    'sub' => 'Tol, parkir, dll. BBM otomatis dari menu BBM/Charger'],
            2 => ['icon' => 'fa-paper-plane',   'title' => 'Ajukan',   'sub' => 'Centang item, kirim, PDF jadi'],
            3 => ['icon' => 'fa-circle-check',  'title' => 'Disetujui','sub' => 'Admin cek per item'],
        ] as $n => $s)
            <li class="flex flex-col items-center gap-1 {{ $n === $active ? 'text-blue-700' : 'text-gray-400' }}">
                <span class="w-8 h-8 rounded-full flex items-center justify-center {{ $n === $active ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">
                    <i class="fas {{ $s['icon'] }}"></i>
                </span>
                <span class="font-semibold">{{ $n }}. {{ $s['title'] }}</span>
                <span class="hidden sm:block text-gray-400 leading-tight">{{ $s['sub'] }}</span>
            </li>
        @endforeach
    </ol>
</div>
