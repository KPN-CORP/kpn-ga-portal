{{--
    Tab status standar semua modul (bentuk mengikuti DRMS > Approval Admin).
    - HP: kotak-kotak dalam grid (tanpa geser samping), tab aktif biru penuh.
    - Tablet/desktop (md+): tab garis bawah, tab aktif garis & teks biru.
    - Badge jumlah berwarna sesuai status (kuning menunggu, biru diproses, hijau disetujui, merah ditolak, abu selesai/batal).

    Pemakaian:
        <x-tab-status :active="$status" :tabs="[
            'pending'   => ['label' => 'Pending', 'href' => route(...), 'count' => 3],
            'disetujui' => ['label' => 'Disetujui', 'href' => route(...), 'count' => 10, 'badge' => 'bg-green-100 text-green-800'],
        ]" />
    Kunci per tab:
        label  wajib     teks tab
        href   wajib     tujuan link
        count  opsional  angka di badge (null / tidak diisi = tanpa badge)
        badge  opsional  class warna badge, menimpa warna otomatis dari nama kunci
        suffix opsional  teks tambahan yang hanya tampil di tablet/desktop, mis. ' (Dialihkan ke BU Lain)'
--}}
@props(['tabs' => [], 'active' => null])
@php
    $warnaOtomatis = function (string $key): string {
        $k = strtolower($key);
        return match (true) {
            str_contains($k, 'pending_admin'), str_contains($k, 'proses'), str_contains($k, 'process'), str_contains($k, 'submitted') => 'bg-blue-100 text-blue-800',
            str_contains($k, 'pending'), str_contains($k, 'menunggu'), str_contains($k, 'open'), str_contains($k, 'draft'), str_contains($k, 'unclaimed') => 'bg-yellow-100 text-yellow-800',
            str_contains($k, 'setuju'), str_contains($k, 'approved'), str_contains($k, 'aktif'), str_contains($k, 'claimed') => 'bg-green-100 text-green-800',
            str_contains($k, 'tolak'), str_contains($k, 'reject') => 'bg-red-100 text-red-700',
            str_contains($k, 'selesai'), str_contains($k, 'done'), str_contains($k, 'closed'), str_contains($k, 'complete') => 'bg-gray-200 text-gray-700',
            str_contains($k, 'batal'), str_contains($k, 'cancel') => 'bg-gray-200 text-gray-600',
            default => 'bg-gray-100 text-gray-600',
        };
    };
    $jumlah = count($tabs);
    // kelas ditulis lengkap (bukan disusun) supaya tetap terbaca Tailwind saat build
    $kolom = match (true) {
        $jumlah <= 1 => 'grid-cols-1',
        $jumlah === 2, $jumlah === 4 => 'grid-cols-2',
        default => 'grid-cols-3',
    };
@endphp
<div {{ $attributes->merge(['class' => "grid $kolom gap-2 flex-wrap md:flex md:gap-1 md:border-b md:border-gray-200"]) }}>
    @foreach($tabs as $key => $tab)
        @php
            $aktif = (string) $active === (string) $key;
            $n = $tab['count'] ?? null;
        @endphp
        <a href="{{ $tab['href'] }}" @if($aktif) aria-current="page" @endif
           class="flex flex-col items-center justify-center gap-1 rounded-lg border px-2 py-2 text-xs font-semibold text-center transition
                  md:flex-row md:gap-0 md:rounded-none md:border-0 md:border-b-2 md:px-4 md:py-2.5 md:text-sm md:-mb-px
                  {{ $aktif ? 'bg-blue-600 border-blue-600 text-white md:bg-transparent md:text-blue-600' : 'bg-white border-gray-200 text-gray-600 md:bg-transparent md:border-transparent md:text-gray-500 md:hover:text-gray-700' }}">
            <span>{{ $tab['label'] }}@if(!empty($tab['suffix']))<span class="hidden md:inline">{{ $tab['suffix'] }}</span>@endif</span>
            @if($n !== null)
                <span class="md:ml-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $n > 0 ? ($tab['badge'] ?? $warnaOtomatis((string) $key)) : 'bg-gray-100 text-gray-400' }}">{{ is_numeric($n) ? number_format($n, 0, ',', '.') : $n }}</span>
            @endif
        </a>
    @endforeach
</div>
