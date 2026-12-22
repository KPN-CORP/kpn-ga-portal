<label class="fd-l">Pengaruh ke KPI<select class="fd-in" name="sifat">
    @foreach(\App\Models\OB\OB_Master::SIFAT as $k => $n)<option value="{{ $k }}" @selected($nilai === $k)>{{ $n }}</option>@endforeach
</select></label>
<p class="fd-mt" style="margin-top:-4px">Mengurangi nilai: kelalaian OB. Tidak dihitung: di luar kendali OB (misal ruangan dipakai). Temuan vendor: tidak mengurangi nilai OB, masuk daftar temuan untuk vendor (misal bahan habis).</p>
