<form method="POST" action="{{ route('OB_kerjaan.aktif', $k) }}">
    @csrf @method('PATCH')
    <label class="sw"><input type="checkbox" @checked($k->aktif) onchange="this.form.submit()" aria-label="Aktif {{ $k->nama }}"><span></span></label>
</form>
