<form method="POST" action="{{ route('KN_draf.status', $d->id) }}">@csrf @method('PATCH')
    @if($d->status === 'aktif')
        <button class="fd-btn dng" name="status" value="nonaktif" data-tanya="Nonaktifkan draf {{ $d->nama }}? Pemohon tidak bisa memilihnya lagi.">Nonaktifkan</button>
    @else
        <button class="fd-btn" name="status" value="aktif">Aktifkan</button>
    @endif
</form>
