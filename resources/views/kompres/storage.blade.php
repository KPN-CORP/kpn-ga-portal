@extends('layouts.app-sidebar')
@section('title', 'Storage & Backup')

@php
    $ukuran = function ($b) {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $u) {
            if ($b < 1024 || $u === 'TB') {
                return number_format($b, $u === 'B' ? 0 : 1, ',', '.') . ' ' . $u;
            }
            $b /= 1024;
        }
    };
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $terpakai = $disk['total'] > 0 ? round(($disk['total'] - $disk['bebas']) / $disk['total'] * 100) : 0;
    $agentMati = ! $agentAt || $agentAt->lt(now()->subMinutes(config('gafiles.heartbeat_max_minutes', 15)));
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Storage &amp; Backup</h1>
            <p class="text-sm text-gray-600">Backup ke server Local berjalan otomatis. File di Cloud hanya bisa dihapus setelah salinannya di Local terverifikasi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('kompres.storage', ['segarkan' => 1]) }}" class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg text-sm font-semibold">Hitung ulang</a>
            <a href="{{ route('kompres.browse') }}" class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg text-sm font-semibold">Kompres file</a>
        </div>
    </div>

    @if($agentMati)
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg p-3">
            Agent backup di server Local {{ $agentAt ? 'tidak terdengar sejak ' . $agentAt->format('d/m/Y H:i') : 'belum pernah terdengar' }}. File baru tidak ter-backup sampai agent aktif lagi.
        </div>
    @endif
    @if($dijeda)
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-lg p-3">Penghapusan dari Cloud sedang dijeda (GAFILES_CLEANUP_PAUSED).</div>
    @endif

    {{-- Total storage --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="text-sm text-gray-600">File di Cloud</div>
            <div class="text-2xl font-bold text-blue-600">{{ $ukuran($total['cloud_size']) }}</div>
            <div class="text-xs text-gray-500">{{ $angka($total['cloud_n']) }} file, dihitung {{ $scanAt->format('H:i') }}</div>
        </div>
        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="text-sm text-gray-600">Backup di Local</div>
            <div class="text-2xl font-bold text-green-600">{{ $ukuran($total['local_size']) }}</div>
            <div class="text-xs text-gray-500">{{ $angka($total['local_n']) }} file</div>
        </div>
        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="text-sm text-gray-600">Belum ter-backup</div>
            <div class="text-2xl font-bold text-yellow-600">{{ $angka($total['belum_n'] + $total['baru_n']) }}</div>
            <div class="text-xs text-gray-500">{{ $angka($total['belum_n']) }} antre disalin, {{ $angka($total['baru_n']) }} belum terdaftar</div>
        </div>
        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="text-sm text-gray-600">Disk server ini</div>
            <div class="text-2xl font-bold text-gray-900">{{ $terpakai }}% terpakai</div>
            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden mt-1">
                <div class="{{ $terpakai >= 85 ? 'bg-red-600' : 'bg-blue-600' }} h-2" style="width: {{ $terpakai }}%"></div>
            </div>
            <div class="text-xs text-gray-500 mt-1">Sisa {{ $ukuran($disk['bebas']) }} dari {{ $ukuran($disk['total']) }}</div>
        </div>
    </div>

    {{-- Per folder --}}
    <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="p-3 text-left">Folder</th>
                    <th class="p-3 text-right">Di Cloud</th>
                    <th class="p-3 text-right">Backup di Local</th>
                    <th class="p-3 text-right">Belum ter-backup</th>
                    <th class="p-3 text-right">Siap dihapus dari Cloud</th>
                </tr>
            </thead>
            <tbody>
                @foreach($folders as $f)
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-3"><a class="text-blue-600 hover:underline font-mono text-xs" href="{{ route('kompres.storage', ['folder' => rtrim($f['folder'], '/')]) }}">{{ $f['folder'] }}</a></td>
                    <td class="p-3 text-right whitespace-nowrap">{{ $ukuran($f['cloud_size']) }} <span class="text-xs text-gray-500">({{ $angka($f['cloud_n']) }})</span></td>
                    <td class="p-3 text-right whitespace-nowrap">{{ $ukuran($f['local_size']) }} <span class="text-xs text-gray-500">({{ $angka($f['local_n']) }})</span></td>
                    <td class="p-3 text-right {{ $f['belum_n'] + $f['baru_n'] > 0 ? 'text-yellow-600 font-semibold' : 'text-gray-500' }}">{{ $angka($f['belum_n'] + $f['baru_n']) }}</td>
                    <td class="p-3 text-right whitespace-nowrap">
                        @if($f['didukung'])
                            {{ $ukuran($f['siap_size']) }} <span class="text-xs text-gray-500">({{ $angka($f['siap_n']) }})</span>
                        @else
                            <span class="text-xs text-gray-500">Backup saja</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <p class="p-3 text-xs text-gray-500">File yang dihapus dari Cloud diambil lagi dari Local saat dibuka, biasanya beberapa detik.</p>
    </div>

    {{-- Filter & aksi --}}
    <div class="bg-white border rounded-xl p-4 space-y-3">
        <form method="GET" action="{{ route('kompres.storage') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="folder" aria-label="Folder" class="border px-3 py-2 rounded-lg text-sm">
                <option value="">Semua folder</option>
                @foreach($folders as $f)
                    @php $nama = rtrim($f['folder'], '/'); @endphp
                    <option value="{{ $nama }}" @selected($filter['folder'] === $nama)>{{ $nama }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Status" class="border px-3 py-2 rounded-lg text-sm">
                @foreach(['' => 'Semua status', 'sudah' => 'Sudah ter-backup', 'belum' => 'Antre disalin', 'siap' => 'Siap dihapus dari Cloud', 'lokal' => 'Hanya di Local', 'hilang' => 'Tidak ada salinan'] as $v => $l)
                    <option value="{{ $v }}" @selected($filter['status'] === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="tipe" aria-label="Tipe file" class="border px-3 py-2 rounded-lg text-sm">
                @foreach(['' => 'Semua tipe', 'foto' => 'Foto', 'pdf' => 'PDF', 'lainnya' => 'Lainnya'] as $v => $l)
                    <option value="{{ $v }}" @selected($filter['tipe'] === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <input type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari nama file" aria-label="Cari nama file" class="border px-3 py-2 rounded-lg text-sm">
            <button class="font-semibold px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Tampilkan</button>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="hapusTerpilih" disabled class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold disabled:opacity-50">Hapus terpilih dari Cloud (<span id="jumlah">0</span>)</button>
            <button type="button" id="hapusSemua" @disabled($total['siap_n'] === 0 || $dijeda) class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold disabled:opacity-50">Hapus semua yang sudah ter-backup ({{ $angka($total['siap_n']) }} file, {{ $ukuran($total['siap_size']) }})</button>
        </div>
        <div id="hasil" role="status" class="hidden bg-gray-50 border rounded-lg p-3 text-sm max-h-64 overflow-y-auto"></div>
    </div>

    {{-- Daftar file --}}
    <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="p-3 text-left w-8"><input type="checkbox" id="pilihSemua" aria-label="Pilih semua di halaman ini"></th>
                    <th class="p-3 text-left">File</th>
                    <th class="p-3 text-right">Ukuran</th>
                    <th class="p-3 text-left">Cloud</th>
                    <th class="p-3 text-left">Local</th>
                    <th class="p-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody id="daftar">
                @forelse($rows as $r)
                <tr class="border-b hover:bg-gray-50" data-id="{{ $r->id }}">
                    <td class="p-3">@if($r->bisa_dihapus)<input type="checkbox" class="pilih" value="{{ $r->id }}" aria-label="Pilih {{ basename($r->path) }}">@endif</td>
                    <td class="p-3">
                        <div class="flex items-center gap-3">
                            @if($r->foto && $r->ada_di_server)
                                <img src="{{ route('kompres.storage.lihat', $r->id) }}" loading="lazy" alt="" class="w-16 h-16 object-cover rounded border">
                            @endif
                            <div>
                                <div class="font-medium">{{ basename($r->path) }}</div>
                                <div class="text-xs text-gray-500 font-mono">{{ dirname($r->appPath()) }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="p-3 text-right whitespace-nowrap">{{ $ukuran($r->size) }}</td>
                    <td class="p-3 kolomCloud">{{ $r->cloud_exists ? 'Ada' : 'Tidak ada' }}</td>
                    <td class="p-3">
                        @if($r->isLocalVerified())
                            <span class="text-green-600 text-xs bg-green-100 px-2 py-0.5 rounded-full">Ter-backup</span>
                        @elseif($r->local_problem_at)
                            <span class="text-red-700 text-xs bg-red-50 px-2 py-0.5 rounded-full">{{ $r->local_problem }}</span>
                        @elseif($r->cloud_exists)
                            <span class="text-yellow-600 text-xs bg-yellow-100 px-2 py-0.5 rounded-full">Antre disalin</span>
                        @else
                            <span class="text-red-700 text-xs bg-red-50 px-2 py-0.5 rounded-full">Tidak ada salinan</span>
                        @endif
                    </td>
                    <td class="p-3 whitespace-nowrap">
                        @if($r->cloud_exists || $r->isLocalVerified())
                            <a href="{{ route('kompres.storage.lihat', $r->id) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Lihat</a>
                        @endif
                        @if($r->bisa_dihapus)
                            <button type="button" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold hapusSatu ml-2 bg-white border border-red-300 text-red-600 hover:bg-red-50">Hapus dari Cloud</button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="p-6 text-center text-gray-500">Tidak ada file yang cocok dengan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const daftar = document.getElementById('daftar');
    const hasil = document.getElementById('hasil');
    const tombolTerpilih = document.getElementById('hapusTerpilih');
    const tombolSemua = document.getElementById('hapusSemua');
    const pilihSemua = document.getElementById('pilihSemua');
    const catatan = 'Backup di server Local tetap ada dan diambil lagi saat file dibuka.';

    const terpilih = () => Array.from(daftar.querySelectorAll('.pilih:checked')).map(c => Number(c.value));

    function hitung() {
        const n = terpilih().length;
        document.getElementById('jumlah').textContent = n;
        tombolTerpilih.disabled = n === 0;
    }

    function tulis(teks) {
        const d = document.createElement('div');
        d.textContent = teks;
        hasil.appendChild(d);
        hasil.classList.remove('hidden');
        return d;
    }

    async function kirim(body) {
        const res = await fetch(@json(route('kompres.storage.hapus')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify(body)
        });
        if (!res.ok) throw new Error('server menjawab HTTP ' + res.status);
        return res.json();
    }

    async function jalankan(body) {
        hasil.textContent = '';
        const ringkas = tulis('Menghapus...');
        let ok = 0, gagal = 0, byte = 0;
        const status = awal => awal + ok + ' file dihapus dari Cloud (' + (byte / 1048576).toFixed(1) + ' MB), ' + gagal + ' tidak dihapus.';
        tombolTerpilih.disabled = tombolSemua.disabled = true;

        try {
            let selesai = false;
            while (!selesai) {
                const data = await kirim(body);
                data.results.forEach(function (r) {
                    if (!r.ok) {
                        gagal++;
                        if (gagal <= 50) tulis(r.name + ': ' + r.message);
                        return;
                    }
                    ok++;
                    byte += r.size;
                    const tr = daftar.querySelector('tr[data-id="' + r.id + '"]');
                    if (tr) {
                        tr.querySelector('.kolomCloud').textContent = 'Tidak ada';
                        tr.querySelectorAll('.pilih, .hapusSatu').forEach(el => el.remove());
                    }
                });
                selesai = data.selesai;
                body.after_id = data.after_id;
                ringkas.textContent = status(selesai ? 'Selesai: ' : 'Berjalan: ');
            }
        } catch (e) {
            ringkas.textContent = status('Berhenti, ' + e.message + '. ');
        }

        tombolSemua.disabled = false;
        hitung();
    }

    daftar.addEventListener('change', hitung);
    pilihSemua.addEventListener('change', function () {
        daftar.querySelectorAll('.pilih').forEach(c => c.checked = pilihSemua.checked);
        hitung();
    });

    tombolTerpilih.addEventListener('click', function () {
        const ids = terpilih();
        if (ids.length && confirm('Hapus ' + ids.length + ' file terpilih dari Cloud? ' + catatan)) jalankan({ ids: ids });
    });
    tombolSemua.addEventListener('click', function () {
        if (confirm('Hapus semua file yang sudah ter-backup dari Cloud, di semua folder? ' + catatan)) jalankan({ semua: true });
    });
    daftar.addEventListener('click', function (e) {
        const b = e.target.closest('.hapusSatu');
        if (b && confirm('Hapus file ini dari Cloud? ' + catatan)) jalankan({ ids: [Number(b.closest('tr').dataset.id)] });
    });
});
</script>
@endpush
