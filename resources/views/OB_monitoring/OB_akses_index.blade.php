@extends('layouts.OB_sidebar')
@section('title', 'Akses OB')
@section('content')
    @php($peran = ['OB_user' => 'OB', 'OB_supervisor' => 'Supervisor'])
    <div class="fd-sec">
        <form class="ob-stack" method="GET">
            <label class="fd-l">Tambah akses<input class="fd-in" name="q" value="{{ $cari }}" minlength="2" placeholder="Cari nama atau username"></label>
            <button class="fd-btn block">Cari</button>
        </form>
        @foreach($hasil as $h)
            @php($a = $akses->get(mb_strtolower($h->username)))
            <div class="ob-item">
                <b>{{ $h->name }}</b> <span class="fd-mt">{{ $h->username }}</span>
                <div class="ob-row" style="margin-top:8px">
                    @foreach($peran as $k => $n)
                        @if($a && $a->$k)<span class="fd-chip">{{ $n }}</span>
                        @else
                            <form method="POST" action="{{ route('OB_akses.store') }}">@csrf
                                <input type="hidden" name="user_id" value="{{ $h->id }}"><input type="hidden" name="peran" value="{{ $k }}">
                                <button class="fd-btn gh"><i class="fas fa-plus"></i>{{ $n }}</button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
        @if(mb_strlen($cari) >= 2 && $hasil->isEmpty())<p class="fd-mt" style="margin-top:12px">Tidak ditemukan. Akunnya harus sudah terdaftar di GA Portal.</p>@endif
    </div>
    <div class="fd-sec">
        <h2>Yang punya akses ({{ $users->count() }})</h2>
        @forelse($users as $u)
            @php($a = $akses->get(mb_strtolower($u->username)))
            <div class="ob-item">
                <b>{{ $u->name }}</b> <span class="fd-mt">{{ $u->username }}</span>
                @if($a?->OB_superadmin)<span class="fd-chip diserahkan">Superadmin</span>@endif
                <div class="ob-row" style="margin-top:6px">
                    @foreach($peran as $k => $n)
                        @if($a?->$k)
                            <form method="POST" action="{{ route('OB_akses.destroy', $u->id) }}" data-tanya="Cabut akses {{ $n }} dari {{ $u->name }}?">@csrf @method('DELETE')
                                <input type="hidden" name="peran" value="{{ $k }}">
                                <button class="fd-btn dng">Cabut {{ $n }}</button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <p class="fd-mt">Belum ada.</p>
        @endforelse
        <p class="fd-mt" style="margin-top:12px">Superadmin OB diatur lewat halaman Setting Access.</p>
    </div>
@endsection
