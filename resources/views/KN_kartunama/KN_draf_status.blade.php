<form method="POST" action="{{ route('KN_draf.status', $d->id) }}">@csrf @method('PATCH')
    @if($d->status === 'aktif')
        <button class="fd-btn dng" name="status" value="nonaktif" data-tanya="Nonaktifkan draf {{ $d->nama }}? Pemohon tidak bisa memilihnya lagi.">Nonaktifkan</button>
    @else
        <button class="fd-btn" name="status" value="aktif">Aktifkan</button>
    @endif
</form>
@if($d->bolehDihapus(auth()->user()))
<form method="POST" action="{{ route('KN_draf.destroy', $d->id) }}">@csrf @method('DELETE')
    <button class="fd-btn dng" data-tanya="Hapus draf {{ $d->nama }}? Tidak bisa dikembalikan. Pengajuan yang sudah masuk tetap aman."><i class="fas fa-trash"></i>Hapus</button>
</form>
@endif
