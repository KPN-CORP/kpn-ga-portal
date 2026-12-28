{{-- Tombol batalkan, hanya selama permintaan masih pending. $permintaan wajib, $kelas opsional. --}}
@if($permintaan->status === 'pending')
<form method="POST" action="{{ route('supplies.permintaan.batal', $permintaan->id) }}" class="inline"
      onsubmit="return confirm('Batalkan permintaan #{{ $permintaan->id }}? Permintaan yang dibatalkan tidak bisa dikembalikan.')">
    @csrf
    <button type="submit" class="{{ $kelas ?? 'px-3 py-1 text-xs' }} inline-flex items-center justify-center rounded font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Batalkan</button>
</form>
@endif
