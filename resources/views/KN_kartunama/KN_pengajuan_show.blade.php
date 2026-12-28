@extends('layouts.KN_sidebar')
@section('title', $p->nomor())
@section('sub', ($p->pemohon?->name ?? '-') . ', ' . ($p->bu?->nama_bisnis_unit ?? '-'))
@section('kembali', $admin ? route('KN_proses.index') : ($pemilik ? route('KN_pengajuan.index') : route('KN_approval.index')))
@section('aksi') @include('KN_kartunama.KN_status', ['status' => $p->status]) @endsection
@section('content')
    <div class="kn-bagi">
        <div class="kn-stack">
            <div class="fd-sec">
                <div class="kn-sisi">
                    <figure><div class="kn-kartu" data-sisi="depan"></div><figcaption>Depan</figcaption></figure>
                    <figure><div class="kn-kartu" data-sisi="belakang"></div><figcaption>Belakang</figcaption></figure>
                </div>
            </div>
            <div class="fd-sec">
                <dl class="fd-dl">
                    <dt>Draf</dt><dd>{{ $p->desain['nama'] }}</dd>
                    <dt>Jumlah</dt><dd>{{ $p->jumlah }} lembar</dd>
                    @foreach($p->desain['fields'] as $f)
                        <dt>{{ $f['label'] }}</dt>
                        <dd>@if($f['jenis'] === 'teks'){{ $p->isi[$f['id']] ?? '' ?: '-' }}@else{{ empty($p->isi[$f['id']]) ? 'Tidak dipakai' : 'Dipakai' }}@endif</dd>
                    @endforeach
                    <dt>Atasan</dt><dd>{{ $p->approver?->name ?? '-' }}</dd>
                    @if($p->catatan)<dt>Catatan pemohon</dt><dd>{{ $p->catatan }}</dd>@endif
                    @if($p->lokasi_ambil)<dt>Ambil di</dt><dd>{{ $p->lokasi_ambil }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="kn-stack">
            @if($p->alasan)<div class="fd-ng"><b>Alasan:</b> {{ $p->alasan }}</div>@endif

            @if($atasan && $p->status === 'menunggu_l1')
                @include('KN_kartunama.KN_keputusan', ['judul' => 'Persetujuan Anda sebagai atasan', 'aksi' => route('KN_approval.putuskan', $p->id)])
            @elseif($admin && $p->status === 'menunggu_admin')
                @include('KN_kartunama.KN_keputusan', ['judul' => 'Pemeriksaan admin', 'aksi' => route('KN_proses.putuskan', $p->id)])
            @endif

            @if($admin && in_array($p->status, ['menunggu_admin', 'disetujui', 'dicetak', 'siap', 'selesai'], true))
                <a class="fd-btn gh" href="{{ route('KN_proses.pdf', $p->id) }}"><i class="fas fa-file-pdf"></i>Unduh PDF depan belakang</a>
            @endif
            @if($admin && in_array($p->status, ['disetujui', 'dicetak', 'siap'], true))
                <form class="fd-sec" method="POST" action="{{ route('KN_proses.lanjut', $p->id) }}">@csrf
                    @if($p->status === 'disetujui')
                        <h2>Cetak kartu</h2><input type="hidden" name="ke" value="dicetak">
                        <p class="fd-mt">Unduh PDF, cetak sendiri atau kirim ke vendor, lalu tandai.</p>
                        <button class="fd-btn">Tandai dicetak</button>
                    @elseif($p->status === 'dicetak')
                        <h2>Kartu sudah jadi</h2><input type="hidden" name="ke" value="siap">
                        <label class="fd-l">Lokasi pengambilan <em>*</em><input class="fd-in" name="lokasi_ambil" maxlength="200" value="{{ old('lokasi_ambil') }}" required placeholder="Misalnya: Meja GA lantai 5"></label>
                        <button class="fd-btn">Tandai siap diambil</button>
                    @else
                        <h2>Menunggu diambil</h2><input type="hidden" name="ke" value="selesai">
                        <p class="fd-mt">Pemohon mengonfirmasi sendiri. Bila lupa, admin bisa menyelesaikannya.</p>
                        <button class="fd-btn gh" data-tanya="Tandai kartu sudah diserahkan?">Tandai sudah diserahkan</button>
                    @endif
                </form>
            @endif
            @if($admin && $p->status === 'menunggu_l1')
                <form method="POST" action="{{ route('KN_proses.atasan', $p->id) }}">@csrf
                    <button class="fd-btn gh" data-tanya="Ambil ulang atasan dari data HCIS atau approver pengganti?"><i class="fas fa-rotate"></i>Perbarui atasan</button>
                </form>
            @endif

            @if($pemilik && $p->status === 'siap')
                <form class="fd-sec" method="POST" action="{{ route('KN_pengajuan.terima', $p->id) }}">@csrf
                    <h2>Kartu siap diambil</h2><p>{{ $p->lokasi_ambil }}</p>
                    <button class="fd-btn" data-tanya="Kartu sudah Anda terima?">Sudah saya terima</button>
                </form>
            @endif
            @if($pemilik && $p->status === 'revisi')<a class="fd-btn" href="{{ route('KN_pengajuan.edit', $p->id) }}">Perbaiki pengajuan</a>@endif
            @if($pemilik && in_array($p->status, ['menunggu_l1', 'menunggu_admin', 'revisi'], true))
                <form method="POST" action="{{ route('KN_pengajuan.batal', $p->id) }}">@csrf
                    <button class="fd-btn dng" data-tanya="Batalkan pengajuan ini?">Batalkan pengajuan</button>
                </form>
            @endif

            <div class="fd-sec"><h2>Riwayat</h2>
                <ol class="fd-tl">
                    @foreach($p->riwayat as $r)
                        <li>{{ $r->aksi }}@if($r->catatan): {{ $r->catatan }}@endif<small>{{ $r->user?->name ?? '-' }}, {{ $r->created_at?->format('d/m/Y H:i') }}</small></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
    <script type="application/json" id="KN_lihat">@json($kartu, JSON_HEX_TAG | JSON_HEX_AMP)</script>
@endsection
