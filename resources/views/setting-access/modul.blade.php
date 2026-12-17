@extends('layouts.app-sidebar')
@section('title', 'Setting Access')

@push('styles')
@include('setting-access._style')
<style>
    .w11 .mlay { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; align-items:start; }
    .w11 .mnav { display:flex; gap:4px; overflow-x:auto; padding:6px; }
    .w11 .mnav a { display:block; padding:8px 12px; font-size:14px; border-radius:4px; color:var(--w11-text); text-decoration:none; white-space:nowrap; }
    .w11 .mnav a:hover { background:var(--w11-fill-hover); }
    .w11 .mnav a.on { background:#e8f1fa; color:var(--w11-accent); font-weight:600; }
    @media (min-width:1024px){ .w11 .mlay { grid-template-columns:230px minmax(0,1fr); } .w11 .mnav { flex-direction:column; position:sticky; top:60px; } }

    .w11 .bagian { margin-bottom:16px; scroll-margin-top:72px; }
    .w11 .bagian > header { padding:14px 16px; border-bottom:1px solid var(--w11-stroke); }
    .w11 .bagian h2 { font-size:15px; font-weight:600; margin:0 0 2px; }
    .w11 .bform { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:12px; align-items:end; padding:14px 16px; background:var(--w11-fill); border-bottom:1px solid var(--w11-stroke); }
    .w11 .bform .aksi { display:flex; gap:8px; }
    .w11 .bform .cek { display:flex; align-items:center; gap:8px; min-height:34px; font-size:14px; cursor:pointer; }
    .w11 .galat { grid-column:1/-1; color:#c42b1c; font-size:13px; }
    .w11 .bscroll { max-height:420px; overflow:auto; }
    .w11 .btabel { width:100%; border-collapse:collapse; font-size:14px; }
    .w11 .btabel th { position:sticky; top:0; background:#fff; text-align:left; font-size:12px; font-weight:600; color:var(--w11-text2); padding:10px 16px; box-shadow:inset 0 -1px 0 var(--w11-stroke); white-space:nowrap; }
    .w11 .btabel td { padding:9px 16px; border-top:1px solid var(--w11-stroke); overflow-wrap:anywhere; }
    .w11 .btabel .taksi { display:flex; gap:6px; justify-content:flex-end; }
    .w11 .btabel form { margin:0; }
    .w11 .btabel tr.diubah td { background:#fff4ce; }
    .w11 .btn-hapus { color:#c42b1c; }

    /* pemilih user dengan pencarian */
    .w11 .pilih { position:relative; }
    .w11 .pilih ul { position:absolute; z-index:40; left:0; right:0; top:calc(100% + 2px); max-height:260px; overflow-y:auto; margin:0; padding:4px; list-style:none; background:#fff; border:1px solid var(--w11-stroke); border-radius:6px; box-shadow:0 8px 24px rgba(0,0,0,.16); display:none; }
    .w11 .pilih ul.buka { display:block; }
    .w11 .pilih li { padding:8px 10px; font-size:14px; border-radius:4px; cursor:pointer; }
    .w11 .pilih li.kosong { color:var(--w11-text2); cursor:default; }
    .w11 .pilih li.sorot { background:#e8f1fa; }

    /* HP: baris tabel menjadi kartu supaya tidak perlu digeser */
    @media (max-width:640px){
        .w11 .field { font-size:16px; height:40px; }
        .w11 .btn { height:40px; }
        .w11 .bscroll { max-height:none; }
        .w11 .btabel thead { display:none; }
        .w11 .btabel, .w11 .btabel tbody, .w11 .btabel tr, .w11 .btabel td { display:block; }
        .w11 .btabel tr { padding:10px 16px; border-top:1px solid var(--w11-stroke); }
        .w11 .btabel td { border:0; padding:2px 0; }
        .w11 .btabel td[data-l]::before { content:attr(data-l); display:block; font-size:12px; color:var(--w11-text2); }
        .w11 .btabel .taksi { justify-content:flex-start; margin-top:6px; }
    }
</style>
@endpush

@section('content')
@php
    $teks = function ($tipe, $nilai, $kosong = null) use ($pilihan) {
        if ($tipe === 'ya_tidak') return $nilai ? 'Ya' : 'Tidak';
        if ($nilai === null || $nilai === '') return $kosong ?? '-';
        return isset($pilihan[$tipe]) ? ($pilihan[$tipe][$nilai] ?? 'Tidak ditemukan (ID ' . $nilai . ')') : $nilai;
    };
@endphp

<div class="w11 max-w-[1500px] mx-auto px-4 sm:px-6 py-6">
    <h1 style="font-size:28px;font-weight:600;line-height:1.2;">Setting akses user</h1>
    <p class="row-sub" style="margin:4px 0 16px;font-size:14px;">Atur admin, approver, dan penerima email untuk tiap modul. Perubahan langsung tersimpan.</p>

    @if(session('success'))
        <div class="infobar ok mb-3" role="status">{{ session('success') }}</div>
    @endif

    <div class="pivot">
        <a href="{{ route('setting.access.index') }}">Per user &amp; banyak user</a>
        <a href="{{ route('setting.access.modul') }}" class="on" aria-current="page">Akses khusus modul</a>
    </div>

    <div class="mlay">
        <nav class="card mnav" aria-label="Pilih modul">
            @foreach($modul as $k => $judul)
                <a href="{{ route('setting.access.modul', ['m' => $k]) }}" @class(['on' => $k === $aktif]) @if($k === $aktif) aria-current="true" @endif>{{ $judul }}</a>
            @endforeach
        </nav>

        <div class="min-w-0">
        @foreach($bagian as $kunci => $d)
            @php
                $galat  = $errors->getBag($kunci);
                $diUbah = $ubah && $ubah['bagian'] === $kunci ? $ubah['baris'] : null;
                $pk     = $d['pk'];
            @endphp
            <section class="card bagian" id="{{ $kunci }}">
                <header>
                    <h2>{{ $d['judul'] }} <span class="jenis">{{ $d['baris']->count() }}</span></h2>
                    <div class="row-sub" style="font-size:13px;">{{ $d['ket'] }}</div>
                </header>

                <form method="POST" class="bform" autocomplete="off"
                      action="{{ $diUbah ? route('setting.access.modul.update', [$kunci, $diUbah->$pk]) : route('setting.access.modul.store', $kunci) }}">
                    @csrf
                    @if($diUbah) @method('PUT') @endif
                    @foreach($d['field'] as $kolom => $f)
                        @php
                            [$lab, $tipe, $wajib] = $f;
                            $fid   = $kunci . '-' . $kolom;
                            $nilai = $galat->any() ? old($kolom) : ($diUbah->$kolom ?? null);
                        @endphp
                        <div>
                            @if($tipe === 'ya_tidak')
                                <label class="cek"><input type="checkbox" class="cb" name="{{ $kolom }}" value="1" @checked($nilai)> {{ $lab }}</label>
                            @else
                                <label class="flabel" for="{{ $fid }}">{{ $lab }}{{ $wajib ? '' : ' (opsional)' }}</label>
                                @if(in_array($tipe, ['user', 'pelanggan'], true))
                                    <div class="pilih" data-sumber="{{ $tipe }}">
                                        <input type="text" id="{{ $fid }}" class="field" placeholder="Ketik nama atau username" role="combobox" aria-expanded="false" aria-autocomplete="list"
                                               value="{{ $nilai ? $teks($tipe, $nilai) : '' }}">
                                        <input type="hidden" name="{{ $kolom }}" value="{{ $nilai }}">
                                        <ul role="listbox" aria-label="{{ $lab }}"></ul>
                                    </div>
                                @elseif(isset($pilihan[$tipe]))
                                    <select id="{{ $fid }}" name="{{ $kolom }}" class="field" @required($wajib)>
                                        <option value="">{{ $f[3] ?? 'Pilih ' . strtolower($lab) }}</option>
                                        @foreach($pilihan[$tipe] as $v => $t)
                                            <option value="{{ $v }}" @selected((string) $nilai === (string) $v)>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="{{ $tipe === 'email' ? 'email' : 'text' }}" id="{{ $fid }}" name="{{ $kolom }}" class="field" maxlength="{{ $tipe === 'email' ? 255 : 100 }}" value="{{ $nilai }}" @required($wajib)>
                                @endif
                            @endif
                        </div>
                    @endforeach
                    <div class="aksi">
                        <button class="btn btn-accent">{{ $diUbah ? 'Simpan perubahan' : 'Tambah' }}</button>
                        @if($diUbah)<a class="btn" href="{{ route('setting.access.modul', ['m' => $aktif]) }}#{{ $kunci }}">Batal</a>@endif
                    </div>
                    @if($galat->any())<div class="galat" role="alert">{{ $galat->first() }}</div>@endif
                </form>

                <div class="bscroll">
                    <table class="btabel">
                        <thead><tr>
                            @foreach($d['field'] as $f)<th scope="col">{{ $f[0] }}</th>@endforeach
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr></thead>
                        <tbody>
                        @forelse($d['baris'] as $b)
                            @php $pertama = array_key_first($d['field']); $nama = $teks($d['field'][$pertama][1], $b->$pertama); @endphp
                            <tr @class(['diubah' => $diUbah && $diUbah->$pk === $b->$pk])>
                                @foreach($d['field'] as $kolom => $f)
                                    <td data-l="{{ $f[0] }}">{{ $teks($f[1], $b->$kolom, $f[3] ?? null) }}</td>
                                @endforeach
                                <td>
                                    <div class="taksi">
                                        @empty($d['flag'])
                                            <a class="btn" href="{{ route('setting.access.modul', ['m' => $aktif, 'ubah' => $kunci, 'id' => $b->$pk]) }}#{{ $kunci }}" aria-label="Ubah {{ $nama }}">Ubah</a>
                                        @endempty
                                        <form method="POST" class="fhapus" action="{{ route('setting.access.modul.destroy', [$kunci, $b->$pk]) }}" data-nama="{{ $nama }}" data-judul="{{ $d['judul'] }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-hapus" aria-label="Hapus {{ $nama }}">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($d['field']) + 1 }}" class="row-sub" style="font-size:14px;">Belum ada data. Tambahkan lewat formulir di atas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        @if($tautan)
            <section class="card bagian">
                <header>
                    <h2>Diatur di halaman modul</h2>
                    <div class="row-sub" style="font-size:13px;">Anda perlu akses admin di modul tersebut untuk membukanya.</div>
                </header>
                @foreach($tautan as [$judul, $rute])
                    <div class="row"><span class="row-title">{{ $judul }}</span><a class="btn" href="{{ route($rute) }}">Buka</a></div>
                @endforeach
            </section>
        @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
const SUMBER = @json($sumber);
const MAKS = 50;

document.querySelectorAll('.pilih').forEach((kotak, n) => {
    const input = kotak.querySelector('input[type=text]'), id = kotak.querySelector('input[type=hidden]'), ul = kotak.querySelector('ul');
    const data = SUMBER[kotak.dataset.sumber] || [];
    let hasil = [], sorot = -1;
    ul.id = 'pilih-' + n; input.setAttribute('aria-controls', ul.id);

    const tutup = () => { ul.classList.remove('buka'); input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); sorot = -1; };
    const ambil = i => { if (!hasil[i]) return; id.value = hasil[i][0]; input.value = hasil[i][1]; input.setCustomValidity(''); tutup(); };
    const tandai = i => {
        sorot = i;
        [...ul.children].forEach((li, k) => { li.classList.toggle('sorot', k === i); li.setAttribute('aria-selected', k === i); });
        if (ul.children[i]) { ul.children[i].scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', ul.children[i].id); }
    };
    const tampil = () => {
        const q = id.value ? '' : input.value.toLowerCase().trim();
        hasil = data.filter(d => !q || d[1].toLowerCase().includes(q)).slice(0, MAKS);
        ul.innerHTML = '';
        hasil.forEach((d, i) => {
            const li = document.createElement('li');
            li.id = ul.id + '-' + i; li.setAttribute('role', 'option'); li.textContent = d[1];
            li.addEventListener('mousedown', e => { e.preventDefault(); ambil(i); });
            ul.appendChild(li);
        });
        if (!hasil.length) { const li = document.createElement('li'); li.className = 'kosong'; li.textContent = 'Tidak ada yang cocok'; ul.appendChild(li); }
        ul.classList.add('buka'); input.setAttribute('aria-expanded', 'true'); sorot = -1;
    };
    input.addEventListener('focus', () => { input.select(); tampil(); });
    input.addEventListener('input', () => { id.value = ''; input.setCustomValidity(''); tampil(); });
    input.addEventListener('blur', tutup);
    input.addEventListener('keydown', e => {
        const buka = ul.classList.contains('buka');
        if (e.key === 'ArrowDown') { e.preventDefault(); buka ? tandai(Math.min(sorot + 1, hasil.length - 1)) : tampil(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); tandai(Math.max(sorot - 1, 0)); }
        else if (e.key === 'Enter' && buka) { e.preventDefault(); ambil(sorot < 0 && hasil.length === 1 ? 0 : sorot); }
        else if (e.key === 'Escape') tutup();
    });
    input.form.querySelector('.btn-accent').addEventListener('click', () => {
        input.setCustomValidity(id.value ? '' : 'Pilih nama dari daftar.');
    });
});

document.querySelectorAll('.fhapus').forEach(f => f.addEventListener('submit', e => {
    if (!confirm('Hapus "' + f.dataset.nama + '" dari ' + f.dataset.judul + '?')) e.preventDefault();
}));
})();
</script>
@endpush
