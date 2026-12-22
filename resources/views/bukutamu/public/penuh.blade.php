@extends('bukutamu.public._layout')

@section('content')
<div class="card center">
    <div class="ico no">!</div>
    <h2 style="margin:0 0 6px">{{ $judul ?? 'Buku tamu penuh' }}</h2>
    <p class="muted">{{ $pesan }}</p>
</div>
@endsection
