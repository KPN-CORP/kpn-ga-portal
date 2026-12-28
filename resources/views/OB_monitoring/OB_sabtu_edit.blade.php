@extends('layouts.OB_sidebar')
@section('title', 'Laporan Sabtu')
@section('sub', $sabtu->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') . ' - ' . $sabtu->area)
@section('kembali', route('OB_sabtu.index'))
@section('content')
    <div class="fd-sec ob-row">
        <div class="ob-grow"><span class="fd-chip {{ $sabtu->sudahSubmit() ? '' : 'w' }}">{{ $sabtu->sudahSubmit() ? 'Submit' : 'Draft' }}</span>
            @if($sabtu->submitted_at)<span class="fd-mt">{{ $sabtu->submitted_at->format('d/m/Y H:i') }}</span>@endif</div>
        @if($sabtu->sudahSubmit())
            @if($sabtu->pekerjaan->contains('sync_status', 'gagal'))
                <form method="POST" action="{{ route('OB_sabtu.sync', $sabtu) }}">@csrf<button class="fd-btn gh">Kirim ulang</button></form>
            @endif
            <a class="fd-btn" href="{{ route('OB_sabtu.pdf', $sabtu) }}"><i class="fas fa-file-pdf"></i>PDF</a>
        @endif
    </div>
    <form id="OB_sabtu" class="ob-stack" style="gap:16px" method="POST" action="{{ route('OB_sabtu.update', $sabtu) }}"
          data-foto="{{ route('OB_sabtu.foto', $sabtu) }}" data-tambah="{{ route('OB_sabtu.pekerjaan.store', $sabtu) }}">
        @csrf @method('PUT')
        <div class="fd-sec">
            <label class="fd-l">Nama supervisor<input class="fd-in" name="nama_supervisor" required maxlength="100" value="{{ old('nama_supervisor', $sabtu->nama_supervisor) }}"></label>
            <div class="ob-g2">
                <label class="fd-l">Man power shift 1<input class="fd-in" type="number" inputmode="numeric" name="mp_shift1" min="0" max="999" required value="{{ old('mp_shift1', $sabtu->mp_shift1) }}"></label>
                <label class="fd-l">Man power shift 2<input class="fd-in" type="number" inputmode="numeric" name="mp_shift2" min="0" max="999" required value="{{ old('mp_shift2', $sabtu->mp_shift2) }}"></label>
            </div>
        </div>
        <div class="fd-sec">
            <h2>Foto briefing</h2>
            <div class="ob-g2" style="max-width:520px">
                @include('OB_monitoring.OB_sabtu_foto', ['slot' => 'pagi', 'label' => 'Pagi', 'path' => $sabtu->foto_pagi, 'pekerjaanId' => null])
                @include('OB_monitoring.OB_sabtu_foto', ['slot' => 'siang', 'label' => 'Siang', 'path' => $sabtu->foto_siang, 'pekerjaanId' => null])
            </div>
        </div>
        <datalist id="OB_saran">@foreach($saran as $s)<option value="{{ $s->nama }}" data-jenis="{{ $s->jenis_id }}"></option>@endforeach</datalist>
        <div id="OB_daftar" class="ob-kartu" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,420px),1fr))">
            @foreach($sabtu->pekerjaan as $p) @include('OB_monitoring.OB_sabtu_pekerjaan') @endforeach
        </div>
        <button type="button" class="fd-btn gh block" id="OB_tambah"><i class="fas fa-plus"></i>Tambah pekerjaan</button>
        <div class="fd-sec"><label class="fd-l">Rencana pekerjaan berikutnya<textarea class="fd-in" name="rencana" maxlength="5000" placeholder="Satu baris untuk satu pekerjaan">{{ old('rencana', $sabtu->rencana) }}</textarea></label></div>
        @if($sabtu->sudahSubmit())
            <button class="fd-btn block" name="aksi" value="submit">Simpan perubahan</button>
        @else
            <div class="ob-aksi">
                <button class="fd-btn gh block" name="aksi" value="draft">Simpan draft</button>
                <button class="fd-btn block" name="aksi" value="submit" data-tanya="Submit laporan? Pekerjaan jenis khusus otomatis masuk GA Report.">Submit</button>
            </div>
        @endif
    </form>
    <form method="POST" action="{{ route('OB_sabtu.destroy', $sabtu) }}" data-tanya="Hapus laporan ini? Data terkait di GA Report ikut terhapus.">
        @csrf @method('DELETE')
        <button class="fd-btn dng block">Hapus laporan</button>
    </form>
@endsection
