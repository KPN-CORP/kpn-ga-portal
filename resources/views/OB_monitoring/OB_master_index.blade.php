@extends('layouts.OB_sidebar')
@section('title', 'Data Master')
@section('content')
    <div class="fd-seg">
        @foreach($jenis + ['ga' => 'GA Report'] as $k => $n)<a href="{{ route('OB_master.index', ['tab' => $k]) }}" @class(['on' => $tab === $k])>{{ $n }}</a>@endforeach
    </div>
    @if($tab === 'ga')
        <form class="fd-sec" method="POST" action="{{ route('OB_master.ga-kategori') }}">
            @csrf @method('PUT')
            <label class="fd-l">Kategori GA Report tujuan<select class="fd-in" name="kategori" required><option value="">Pilih</option>
                @foreach($kategoriGa as $k)<option value="{{ $k->id }}" @selected($gaDipilih === $k->id)>{{ $k->name }}</option>@endforeach
            </select></label>
            <p class="fd-mt">Pekerjaan Laporan Sabtu yang punya jenis khusus masuk ke kategori ini.</p>
            <button class="fd-btn block">Simpan</button>
        </form>
    @else
        @php($lantai = $tab === 'lantai')
        <form class="fd-sec" method="POST" action="{{ route('OB_master.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="{{ $tab }}">
            <label class="fd-l">{{ $lantai ? 'Nomor atau nama lantai' : 'Tambah ' . strtolower($jenis[$tab]) }}<input class="fd-in" name="nama" required maxlength="{{ $lantai ? 20 : 100 }}" value="{{ old('nama') }}"></label>
            @if($lantai)<label class="ob-row fd-mt"><input type="checkbox" name="untuk_shift" value="1" checked>Dipakai di Laporan Shift</label>@endif
            <button class="fd-btn block"><i class="fas fa-plus"></i>Tambah</button>
        </form>
        <div class="fd-sec">
            @forelse($data as $d)
                <details class="ob-item">
                    <summary>{{ $d->nama }}
                        @unless($d->aktif)<span class="fd-chip ob-abu">Nonaktif</span>@endunless
                        @if($lantai && !$d->untuk_shift)<span class="fd-chip diserahkan">Khusus Sabtu</span>@endif
                    </summary>
                    <form class="ob-stack" method="POST" action="{{ route('OB_master.update', [$tab, $d->id]) }}" style="margin-top:10px">
                        @csrf @method('PUT')
                        <div class="ob-g2">
                            <label class="fd-l">Nama<input class="fd-in" name="nama" required maxlength="{{ $lantai ? 20 : 100 }}" value="{{ $lantai ? $d->nomor : $d->nama }}"></label>
                            <label class="fd-l">Urutan<input class="fd-in" type="number" name="urutan" min="0" max="9999" value="{{ $d->urutan }}"></label>
                        </div>
                        @if($lantai)<label class="ob-row fd-mt"><input type="checkbox" name="untuk_shift" value="1" @checked($d->untuk_shift)>Dipakai di Laporan Shift</label>@endif
                        <div class="ob-row"><b class="ob-grow">Aktif</b><label class="sw"><input type="checkbox" name="aktif" value="1" aria-label="Aktif" @checked($d->aktif)><span></span></label></div>
                        <button class="fd-btn block">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('OB_master.destroy', [$tab, $d->id]) }}" data-tanya="Hapus data ini?" style="margin-top:8px">
                        @csrf @method('DELETE')
                        <button class="fd-btn dng block">Hapus</button>
                    </form>
                </details>
            @empty
                <p class="fd-mt">Belum ada data.</p>
            @endforelse
        </div>
    @endif
@endsection
