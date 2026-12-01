@php $fdNav = [
    ['founddesk.index', 'fa-box', 'Barang Temuan', ['founddesk.index', 'founddesk.disposition.*']],
    ['founddesk.create', 'fa-circle-plus', 'Tambah Barang', ['founddesk.create']],
    ['founddesk.rekap', 'fa-chart-column', 'Rekap', ['founddesk.rekap']],
]; @endphp
@foreach($fdNav as [$route, $icon, $label, $match])
<li>
    <a href="{{ route($route) }}" title="{{ $label }}"
       class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs(...$match) ? 'active' : '' }}">
        <i class="fas {{ $icon }} w-5 mr-3 text-gray-400"></i><span>{{ $label }}</span>
    </a>
</li>
@endforeach
