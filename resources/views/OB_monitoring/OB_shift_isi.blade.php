@extends('layouts.OB_sidebar')
@section('title', $lantai->nama . ' - Shift ' . \App\Models\OB\OB_Kerjaan::SHIFT[$shift])
@section('sub', now()->locale('id')->isoFormat('dddd, D MMMM Y') . ' - ' . auth()->user()->name)
@section('kembali', route('OB_shift.index', ['shift' => $shift]))
@section('content')
    @if($laporan)
        <div class="fd-wide">
        <div class="fd-sec">
            <div class="ob-row">
                <div class="ob-grow"><b>Dikirim oleh {{ $laporan->user->name ?? '-' }}</b><div class="fd-mt">Pukul {{ $laporan->created_at->format('H:i') }}. Laporan terkunci.</div></div>
                <span class="fd-chip">{{ $laporan->detail->where('selesai', true)->count() }}/{{ $laporan->detail->count() }}</span>
            </div>
        </div>
        <div class="fd-sec">
            @foreach($laporan->detail as $d)
                <div class="ob-item ob-row">
                    <div class="ob-grow">{{ $d->nama_kerjaan }}@if($d->alasan)<div class="fd-mt">{{ $d->alasan }}</div>@endif</div>
                    <span class="fd-chip {{ $d->selesai ? '' : 'kadaluarsa' }}">{{ $d->selesai ? 'Selesai' : 'Terlewat' }}</span>
                </div>
            @endforeach
        </div>
        </div>
    @elseif($kerjaan->isEmpty())
        <div class="fd-sec"><p class="fd-mt">Belum ada kerjaan untuk lantai dan shift ini. Hubungi supervisor.</p></div>
    @else
        <form id="OB_form_shift" class="fd-wide" method="POST" action="{{ route('OB_shift.store') }}" data-tanya="Kirim laporan? Setelah dikirim tidak bisa diubah.">
            @csrf
            <input type="hidden" name="shift" value="{{ $shift }}">
            <input type="hidden" name="lantai" value="{{ $lantai->id }}">
            <input type="hidden" name="tanggal" value="{{ today()->toDateString() }}">
            <div class="fd-sec ob-row">
                <div class="ob-grow"><b id="OB_jumlah"></b> <span class="fd-mt">selesai</span></div>
                <button type="button" class="fd-btn gh" id="OB_semua"><i class="fas fa-check-double"></i>Nyalakan semua</button>
            </div>
            @foreach($kerjaan->groupBy(fn ($k) => $k->kategori->nama ?? 'Lainnya') as $kategori => $daftar)
                <div class="fd-sec">
                    <h2>{{ $kategori }}</h2>
                    @foreach($daftar as $k)
                        <div class="ob-item">
                            <div class="ob-row">
                                <div class="ob-grow">{{ $k->nama }}@if($k->metode)<div class="fd-mt">{{ $k->metode->nama }}</div>@endif</div>
                                <label class="sw"><input type="checkbox" name="selesai[{{ $k->id }}]" value="1" data-saklar="{{ $k->id }}" aria-label="{{ $k->nama }}" @checked(old('selesai.' . $k->id))><span></span></label>
                            </div>
                            <div id="alasan-{{ $k->id }}">
                                <select class="fd-in" style="margin-top:8px" name="alasan[{{ $k->id }}]" aria-label="Alasan {{ $k->nama }}">
                                    <option value="">Pilih alasan</option>
                                    @foreach($alasan as $a)<option @selected(old('alasan.' . $k->id) === $a->nama)>{{ $a->nama }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <button class="fd-btn block">Kirim</button>
        </form>
    @endif
@endsection
