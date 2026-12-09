{{-- Menu sidebar modul Mailing. "Grafik" hanya tampil untuk admin mailing (mailing_proses = 1),
     syarat yang sama dengan pengecekan di MailingController::chart(). --}}
@php
    $isMailingAdmin = (int) \Illuminate\Support\Facades\DB::table('tb_access_menu')
        ->where('username', auth()->user()->username ?? '')
        ->value('mailing_proses') === 1;
@endphp
<li class="pt-2">
    <p class="mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Mailing</p>
</li>
<li>
    <a href="{{ route('mailing.proses') }}" title="Proses Mailing"
       class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('mailing.proses') || request()->routeIs('mailing.create') ? 'active' : '' }}">
        <i class="fas fa-inbox w-5 mr-3 text-gray-400"></i>
        <span>Proses Mailing</span>
    </a>
</li>
<li>
    <a href="{{ route('mailing.index') }}" title="Arsip Mailing"
       class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('mailing.index') ? 'active' : '' }}">
        <i class="fas fa-archive w-5 mr-3 text-gray-400"></i>
        <span>Arsip Mailing</span>
    </a>
</li>
@if($isMailingAdmin)
<li>
    <a href="{{ route('mailing.chart') }}" title="Grafik Mailing (admin)"
       class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('mailing.chart') ? 'active' : '' }}">
        <i class="fas fa-chart-bar w-5 mr-3 text-gray-400"></i>
        <span>Grafik Mailing</span>
    </a>
</li>
@endif
