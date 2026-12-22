@extends('layouts.bukutamu_sidebar')

@section('title', 'Buku Tamu')
@section('app_name', 'Buku Tamu')

@push('styles')
@include('bukutamu.admin._styles')
<style>
.bt-live{display:inline-block;margin-right:8px;font-size:12px;font-weight:600;color:#15803d}
.bt-live.off{color:#b45309}
@keyframes btBaru{from{background:#fef08a}to{background:transparent}}
.bt-tbl tr.bt-baru td{animation:btBaru 6s ease-out}
.bt-buka{margin-bottom:16px}
.bt-buka-hd{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 10px;margin-bottom:12px}
.bt-buka-hd b{font-size:15px}.bt-buka-hd span{font-size:13px;color:var(--mut)}
.bt-buka-row{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:10px 0;border-top:1px solid var(--ln)}
.bt-buka-lok{min-width:160px;font-weight:600}
.bt-buka-btns{display:flex;flex-wrap:wrap;gap:8px;flex:1}
.bt-slot{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0}
.bt-slot.on{background:#ecfdf5;border:1px solid #86efac;border-radius:12px;padding:4px 4px 4px 12px}
.bt-slot-st{font-size:13.5px;color:#166534}
.bt-slot-st b{font-variant-numeric:tabular-nums}
.bt-slot-st i{display:inline-block;width:8px;height:8px;border-radius:50%;background:#16a34a;margin-right:6px;animation:btKedip 1.4s infinite}
@keyframes btKedip{50%{opacity:.25}}
@media(max-width:640px){.bt-buka-row{flex-direction:column;align-items:stretch}.bt-slot.on{justify-content:space-between}.bt-slot>.bt-btn.pri{width:100%;justify-content:center;min-height:40px}}
.bt-jenis{display:inline-block;border-radius:6px;padding:1px 8px;font-size:12px;font-weight:600;background:#e0f2fe;color:#0369a1;margin-bottom:3px}
.bt-jenis.j2{background:#fef3c7;color:#92400e}.bt-jenis.j3{background:#ede9fe;color:#5b21b6}.bt-jenis.j4{background:#fce7f3;color:#9d174d}
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Hitung mundur QR yang sedang dibuka; habis -> muat ulang supaya tombolnya kembali "Buka".
    var mulai = Date.now(), el = document.querySelectorAll('[data-sisa]');
    if (!el.length) return;
    function jalan() {
        var lewat = Math.floor((Date.now() - mulai) / 1000), habis = false;
        el.forEach(function (e) {
            var s = parseInt(e.dataset.sisa, 10) - lewat;
            if (s <= 0) { habis = true; e.textContent = '0:00'; return; }
            e.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
        });
        if (habis) { setTimeout(function () { location.reload(); }, 1500); return; }
        setTimeout(jalan, 1000);
    }
    jalan();
})();
</script>
@endpush

@if($pantau)
@push('scripts')
<script>
(function () {
    // Auto-refresh: cek penanda data tiap 10 detik; muat ulang hanya kalau ada perubahan.
    var INTERVAL = 10000, KUNCI = 'bt_id_terakhir';
    var tanda = @json($tanda), url = @json(route('bukutamu.terbaru'));
    var live = document.getElementById('btLive'), timer = null, sedangCek = false, gagal = 0;

    // Sorot baris yang baru masuk sejak muat ulang otomatis sebelumnya.
    try {
        var lama = parseInt(sessionStorage.getItem(KUNCI) || '', 10);
        sessionStorage.removeItem(KUNCI);
        if (lama) document.querySelectorAll('tr[data-id]').forEach(function (tr) {
            if (parseInt(tr.dataset.id, 10) > lama) tr.classList.add('bt-baru');
        });
    } catch (e) {}

    function sedangDipakai() {
        // Jangan muat ulang saat resepsionis sedang mengetik di filter.
        var a = document.activeElement;
        return a && a.closest && a.closest('form') && /^(INPUT|SELECT|TEXTAREA)$/.test(a.tagName);
    }

    function berhenti(pesan) {
        clearInterval(timer); timer = null;
        if (live) { live.textContent = '● ' + pesan; live.classList.add('off'); }
    }

    function cek() {
        if (document.hidden || sedangCek) return;
        sedangCek = true;
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) {
                // Dialihkan ke login / bukan JSON / 401 / 403: sesi habis atau akses dicabut -> berhenti.
                if (r.redirected || r.status === 401 || r.status === 403 || r.status === 419
                    || (r.ok && (r.headers.get('content-type') || '').indexOf('json') < 0)) { berhenti('Sesi habis, muat ulang halaman'); return null; }
                if (!r.ok) throw new Error('http ' + r.status);
                return r.json();
            })
            .then(function (d) {
                if (!d) return;
                gagal = 0;
                if (d.tanda === tanda || sedangDipakai()) return;
                try { sessionStorage.setItem(KUNCI, String(tanda).split('|')[0]); } catch (e) {}
                location.reload();
            })
            .catch(function () { if (++gagal >= 3) berhenti('Auto-refresh berhenti (koneksi), muat ulang halaman'); })
            .finally(function () { sedangCek = false; });
    }

    timer = setInterval(cek, INTERVAL);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && timer) cek(); });
})();
</script>
@endpush
@endif

@section('content')
<div class="bt">
    <div class="bt-hd">
        <div>
            <h1>Daftar Tamu</h1>
            <p>@if($pantau)<span id="btLive" class="bt-live" title="Halaman dimuat ulang otomatis saat ada data baru">● Pantau langsung</span> @endif{{ $dari->isSameDay($sampai) ? $dari->copy()->locale('id')->translatedFormat('l, d F Y') : $dari->format('d/m/Y') . ' – ' . $sampai->format('d/m/Y') }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="{{ route('bukutamu.create') }}" class="bt-btn pri"><i class="fas fa-user-plus"></i> Input Tamu</a>
            <a href="{{ route('bukutamu.export', request()->query()) }}" class="bt-btn"><i class="fas fa-file-csv"></i> Export CSV</a>
        </div>
    </div>

    @include('bukutamu.admin._flash')

    @foreach($kuotaPenuh as $l)
        <div class="bt-flash err">
            <b>{{ $l->nama }}</b> sudah mencapai batas {{ $l->batas_harian }} tamu hari ini. QR tidak menerima tamu baru sampai besok.
            Kalau ini tamu asli, naikkan batasnya di <a href="{{ route('bukutamu.lokasi') }}">Lokasi &amp; QR</a>. Kalau angkanya janggal, kemungkinan ada spam.
        </div>
    @endforeach

    @php
        $lokasiAktif = $lokasi->where('is_active', true);
        $warnaJenis = $jenis->pluck('id')->values()->flip()->map(fn ($i) => 'j' . ($i % 4 + 1));
    @endphp
    <div class="bt-card bt-buka">
        <div class="bt-buka-hd">
            <b><i class="fas fa-qrcode"></i> Buka QR</b>
            <span>QR hanya menerima isian selama dibuka ({{ \App\Models\BukuTamu\BukuTamuBuka::MENIT }} menit). Tekan Buka saat ada tamu datang.</span>
        </div>
        @if($lokasiAktif->isEmpty() || $jenisAktif->isEmpty())
            <div class="bt-empty" style="padding:12px">
                @if($lokasiAktif->isEmpty())Belum ada lokasi aktif. Atur di <a href="{{ route('bukutamu.lokasi') }}">Lokasi &amp; QR</a>.@endif
                @if($jenisAktif->isEmpty())Belum ada jenis kunjungan aktif. Atur di <a href="{{ route('bukutamu.jenis') }}">Jenis Kunjungan</a>.@endif
            </div>
        @else
            @foreach($lokasiAktif as $l)
                <div class="bt-buka-row">
                    <div class="bt-buka-lok">{{ $l->nama }}</div>
                    <div class="bt-buka-btns">
                        @foreach($jenisAktif as $j)
                            @php($b = $terbuka[$l->id][$j->id] ?? null)
                            <form method="POST" action="{{ route('bukutamu.buka') }}" class="bt-slot {{ $b ? 'on' : '' }}">
                                @csrf
                                <input type="hidden" name="lokasi_id" value="{{ $l->id }}">
                                <input type="hidden" name="jenis_id" value="{{ $j->id }}">
                                @if($b)
                                    <span class="bt-slot-st"><i></i>{{ $j->nama }} terbuka · sisa <b data-sisa="{{ max(0, (int) now()->diffInSeconds(\Carbon\Carbon::parse($b->sampai), false)) }}">{{ \Carbon\Carbon::parse($b->sampai)->format('H:i') }}</b></span>
                                    <button name="aksi" value="buka" class="bt-btn sm" title="Hitung ulang {{ \App\Models\BukuTamu\BukuTamuBuka::MENIT }} menit dari sekarang"><i class="fas fa-rotate-right"></i> Ulang</button>
                                    <button name="aksi" value="tutup" class="bt-btn sm"><i class="fas fa-lock"></i> Tutup</button>
                                @else
                                    <button name="aksi" value="buka" class="bt-btn sm pri"><i class="fas fa-lock-open"></i> Buka {{ $j->nama }}</button>
                                @endif
                            </form>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="bt-kpi">
        <div class="bt-card"><span>Kunjungan</span><b>{{ (int) $ringkas->kunjungan }}</b></div>
        @foreach($jenis as $j)
            @if(($perJenis[$j->id] ?? 0) > 0 || $j->is_active)
                <div class="bt-card"><span>{{ $j->nama }}</span><b>{{ (int) ($perJenis[$j->id] ?? 0) }}</b></div>
            @endif
        @endforeach
        <div class="bt-card"><span>Total orang</span><b>{{ (int) $ringkas->orang }}</b></div>
        <div class="bt-card"><span>Belum keluar</span><b>{{ (int) $ringkas->di_dalam }}</b></div>
    </div>

    <div class="bt-card">
        <form method="GET" class="bt-f">
            <label>Dari<input type="date" name="dari" value="{{ $dari->toDateString() }}" class="bt-in"></label>
            <label>Sampai<input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="bt-in"></label>
            <label>Lokasi
                <select name="lokasi_id" class="bt-in">
                    <option value="">Semua lokasi</option>
                    @foreach($lokasi as $l)
                        <option value="{{ $l->id }}" @selected(is_string(request('lokasi_id')) && request('lokasi_id') === (string) $l->id)>{{ $l->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Jenis
                <select name="jenis_id" class="bt-in">
                    <option value="">Semua jenis</option>
                    @foreach($jenis as $j)
                        <option value="{{ $j->id }}" @selected(is_string(request('jenis_id')) && request('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status" class="bt-in">
                    <option value="">Semua</option>
                    <option value="di_dalam" @selected(request('status') === 'di_dalam')>Belum keluar</option>
                </select>
            </label>
            <label>Cari<input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Nama, asal, tujuan, keperluan, HP" class="bt-in"></label>
            <button class="bt-btn pri"><i class="fas fa-filter"></i> Tampilkan</button>
            <a href="{{ route('bukutamu.index') }}" class="bt-btn">Hari ini</a>
        </form>

        <div class="bt-scroll">
            <table class="bt-tbl">
                <thead>
                    <tr>
                        <th>Masuk</th>
                        <th>Tamu</th>
                        <th>Bertemu &amp; keperluan</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($tamu as $t)
                    <tr data-id="{{ $t->id }}">
                        <td style="white-space:nowrap">{{ $t->jam_masuk->format('H:i') }}<small>{{ $t->jam_masuk->format('d/m/Y') }}</small></td>
                        <td>
                            @if($t->jenis)<span class="bt-jenis {{ $warnaJenis[$t->jenis_id] ?? '' }}">{{ $t->jenis->nama }}</span><br>@endif
                            <b>{{ $t->nama }}</b>{{ $t->jumlah_orang > 1 ? ' (+' . ($t->jumlah_orang - 1) . ')' : '' }}
                            <small>{{ $t->instansi }}</small>
                            <small>{{ $t->no_hp }}</small>
                            @if($t->diinput_oleh)<small><span class="bt-pill out">Input admin: {{ $t->diinput_oleh }}</span>
                                @if($t->created_at && abs($t->created_at->diffInMinutes($t->jam_masuk)) > 5)
                                    <span title="Jam masuk diisi manual oleh admin">dicatat {{ $t->created_at->format($t->created_at->isSameDay($t->jam_masuk) ? 'H:i' : 'd/m H:i') }}</span>
                                @endif
                            </small>@endif
                        </td>
                        <td>
                            @php($fb = $t->jenis ? $t->jenis->isian('bertemu') : null)
                            @php($fk = $t->jenis ? $t->jenis->isian('keperluan') : null)
                            @if($fb && $fb['label'] !== 'Bertemu dengan')<small>{{ $fb['label'] }}</small>@endif{{ $t->bertemu ?: '-' }}
                            @if($t->keperluan)<small>@if($fk && $fk['label'] !== 'Keperluan'){{ $fk['label'] }}: @endif{{ $t->keperluan }}</small>@endif
                        </td>
                        <td>{{ optional($t->lokasi)->nama ?? '-' }}</td>
                        <td style="white-space:nowrap">
                            @if($t->jam_keluar)
                                <span class="bt-pill out">Keluar {{ $t->jam_keluar->format('H:i') }}</span>
                            @else
                                <span class="bt-pill in">Di dalam</span>
                            @endif
                        </td>
                        <td>
                            @unless($t->jam_keluar)
                                <form method="POST" action="{{ route('bukutamu.keluar', $t->id) }}">
                                    @csrf
                                    <button class="bt-btn sm" data-msg="Tandai {{ $t->nama }} sudah keluar?" onclick="return confirm(this.dataset.msg)">Tandai keluar</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="bt-empty">Belum ada tamu pada rentang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:12px">{{ $tamu->links() }}</div>
    </div>
</div>
@endsection
