<table class="bt-isi">
    <thead><tr><th>Label isian</th><th>Teks bantu</th><th class="c">Tampil</th><th class="c">Wajib</th></tr></thead>
    <tbody>
        <tr class="tetap"><td>Nama lengkap</td><td></td><td class="c"><i class="fas fa-check"></i></td><td class="c"><i class="fas fa-check"></i></td></tr>
        <tr class="tetap"><td>Nomor HP</td><td></td><td class="c"><i class="fas fa-check"></i></td><td class="c"><i class="fas fa-check"></i></td></tr>
        @foreach($baris as $b)
            <tr>
                <td><input name="{{ $b['n'] }}[label]" value="{{ $b['f']['label'] }}" maxlength="60" class="bt-in" aria-label="Label {{ $b['k'] }}"></td>
                <td><input name="{{ $b['n'] }}[bantu]" value="{{ $b['f']['bantu'] }}" maxlength="80" class="bt-in" placeholder="opsional" aria-label="Teks bantu {{ $b['k'] }}"></td>
                <td class="c"><input type="checkbox" name="{{ $b['n'] }}[tampil]" value="1" data-tampil @checked($b['f']['tampil'])></td>
                <td class="c">@if($b['k'] !== 'jumlah_orang')<input type="checkbox" name="{{ $b['n'] }}[wajib]" value="1" data-wajib @checked($b['f']['wajib'])>@else<input type="hidden" name="{{ $b['n'] }}[wajib]" value="1"><span class="bt-note" title="Kalau ditampilkan selalu wajib; kalau disembunyikan otomatis 1">auto</span>@endif</td>
            </tr>
        @endforeach
    </tbody>
</table>
