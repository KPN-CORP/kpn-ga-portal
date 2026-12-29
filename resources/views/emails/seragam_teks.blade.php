{{-- Versi teks biasa dari emails.seragam (nilai berupa teks, bukan HTML) --}}
{!! $judul !!}

Halo {!! $nama !!},
{!! $isi !!}

@foreach ($rincian as [$label, $nilai])
{!! $label !!}: {!! $nilai !!}
@endforeach

@if (! empty($kotak))
{!! $kotak !!}

@endif
{!! $tombol[0] !!}: {!! $tombol[1] !!}

Email otomatis dari GA Portal. Mohon tidak membalas.
© {{ date('Y') }} GA Portal
