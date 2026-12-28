@extends('layouts.KN_sidebar')
@section('title', 'Akses Kartu Nama')
@section('content')
    @if($super)
        <div class="fd-lst" style="overflow-x:auto"><table class="fd-tbl"><thead><tr><th>BU</th><th>Admin</th><th>Draf aktif</th><th>Pemohon</th><th></th></tr></thead><tbody>
            @foreach($siap as $s)
                <tr style="cursor:default"><td><b>{{ $s['nama'] }}</b></td><td>{{ $s['admin'] }}</td><td>{{ $s['draf'] }}</td><td>{{ $s['pemohon'] }}</td>
                    <td>@if($s['draf'] && $s['pemohon'])<span class="fd-chip">Siap</span>@else<span class="fd-chip w">Belum siap</span>@endif</td></tr>
            @endforeach
        </tbody></table></div>
    @endif
    @if($unit->isEmpty())
        <div class="fd-cal">Anda belum memegang BU. Minta superadmin kartu nama mengaturnya.</div>
    @else
        <form class="fd-sec" method="GET">
            <div class="fd-fm">
                <label class="fd-l">Bisnis unit<select class="fd-in" name="bu" onchange="this.form.submit()">@foreach($unit as $id => $nama)<option value="{{ $id }}" @selected($id === $bu)>{{ $nama }}</option>@endforeach</select></label>
                @if($super)<label class="fd-l">Akses sebagai<select class="fd-in" name="peran" onchange="this.form.submit()"><option value="pemohon">Pemohon</option><option value="admin" @selected($peran === 'admin')>Admin BU</option></select></label>@endif
                <label class="fd-l full">Cari orang<input class="fd-in" name="q" value="{{ $cari }}" minlength="2" placeholder="Nama, username, atau unit kerja"></label>
            </div>
            <button class="fd-btn block">Cari</button>
        </form>
        @if($hasil->isNotEmpty())
            <form class="fd-sec" method="POST" action="{{ route('KN_akses.store') }}">@csrf
                <input type="hidden" name="bu" value="{{ $bu }}"><input type="hidden" name="peran" value="{{ $peran }}">
                <h2>Hasil pencarian ({{ $hasil->count() }}{{ $hasil->count() === 100 ? ', persempit bila belum ketemu' : '' }})</h2>
                <label class="kn-cek"><input type="checkbox" onchange="this.form.querySelectorAll('[name=\'user[]\']').forEach(c => c.checked = this.checked)">Pilih semua</label>
                @foreach($hasil as $h)
                    <label class="kn-item kn-cek">
                        @if($akses->has($h->id))<span class="fd-chip">Sudah punya</span>@else<input type="checkbox" name="user[]" value="{{ $h->id }}">@endif
                        <span class="kn-grow"><b>{{ $h->name }}</b> <span class="fd-mt">{{ $h->username }}@if($h->hcis), {{ $h->hcis->group_company }}, {{ $h->hcis->unit }}@endif</span></span>
                    </label>
                @endforeach
                <button class="fd-btn block">Beri akses {{ $peran === 'admin' ? 'admin' : 'pemohon' }} {{ $unit[$bu] }}</button>
            </form>
        @elseif(mb_strlen($cari) >= 2)
            <div class="fd-sec"><p class="fd-mt">Tidak ditemukan. Orangnya harus sudah punya akun GA Portal{{ $super ? '' : ' dan terdaftar di BU ' . $unit[$bu] }}.</p></div>
        @endif
        <div class="fd-sec">
            <h2>{{ $peran === 'admin' ? 'Admin' : 'Boleh mengajukan' }} di {{ $unit[$bu] }} ({{ $punya->count() }})</h2>
            @forelse($punya as $u)
                <div class="kn-item"><div class="kn-grow"><b>{{ $u->name }}</b> <span class="fd-mt">{{ $u->username }}</span></div>
                    <form method="POST" action="{{ route('KN_akses.destroy', $akses[$u->id]->id) }}" data-tanya="Cabut akses {{ $u->name }}?">@csrf @method('DELETE')<button class="fd-btn dng">Cabut</button></form></div>
            @empty
                <p class="fd-mt">Belum ada.</p>
            @endforelse
        </div>
    @endif
@endsection
