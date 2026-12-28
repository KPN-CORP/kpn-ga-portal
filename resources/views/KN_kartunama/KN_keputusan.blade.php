<form class="fd-sec" method="POST" action="{{ $aksi }}">@csrf
    <h2>{{ $judul }}</h2>
    <p class="fd-mt">Periksa nama, jabatan, dan kontak di kartu sebelum memutuskan.</p>
    <button class="fd-btn" name="keputusan" value="setuju" data-tanya="Setujui pengajuan ini?">Setujui</button>
    <label class="fd-l">Alasan <span class="fd-mt">(wajib untuk revisi atau tolak)</span><textarea class="fd-in" name="alasan" maxlength="500">{{ old('alasan') }}</textarea></label>
    <div class="kn-row">
        <button class="fd-btn gh" name="keputusan" value="revisi">Minta revisi</button>
        <button class="fd-btn dng" name="keputusan" value="tolak" data-tanya="Tolak pengajuan ini? Pemohon harus membuat pengajuan baru.">Tolak</button>
    </div>
</form>
