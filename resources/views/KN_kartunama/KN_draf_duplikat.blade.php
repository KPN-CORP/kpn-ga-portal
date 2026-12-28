{{-- $aksi, $pilih (BU awal), $unit --}}
<form method="POST" action="{{ $aksi }}" class="kn-row">@csrf
    @if($unit->count() > 1)
        <select class="fd-in" name="bisnis_unit_id" required aria-label="Duplikat ke BU" style="width:auto;max-width:190px">
            <option value="">Ke BU...</option>
            @foreach($unit as $id => $nama)<option value="{{ $id }}" @selected($id === $pilih)>{{ $nama }}</option>@endforeach
        </select>
    @else<input type="hidden" name="bisnis_unit_id" value="{{ $unit->keys()->first() }}">@endif
    <button class="fd-btn gh"><i class="fas fa-copy"></i>Duplikat</button>
</form>
