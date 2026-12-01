@extends('layouts.app-sidebar')

@section('title', 'Tambah Barang Temuan')

@section('sidebar_navigation')
@include('founddesk.founddesk_sidebar')
@endsection

@push('styles')
@include('founddesk.founddesk_styles')
@endpush

@section('content')
<div class="fd">
    @include('founddesk.founddesk_flash')

    <div class="fd-hd">
        <a class="fd-btn gh" href="{{ route('founddesk.index') }}" aria-label="Kembali"><i class="fas fa-chevron-left"></i></a>
        <h1>Tambah barang temuan</h1>
    </div>

    <form id="fdForm" action="{{ route('founddesk.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="fd-wide">
            <div class="fd-fm">
                <div class="full">
                    <label class="fd-l">Foto barang <em>*</em></label>
                    <div class="fd-up @error('photo') bad @enderror" role="button" tabindex="0" id="upPhoto">
                        <input type="file" name="photo" accept="image/*" capture="environment">
                        <div class="lbl"><i class="fas fa-camera fa-lg"></i><br>Ambil foto atau pilih file</div>
                    </div>
                    @error('photo')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="fd-l" for="name">Nama barang <em>*</em></label>
                    <input class="fd-in @error('name') bad @enderror" id="name" name="name" type="text" maxlength="200" value="{{ old('name') }}" placeholder="Contoh: dompet kulit hitam">
                    @error('name')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="fd-l" for="location_id">Lokasi ditemukan <em>*</em></label>
                    <select class="fd-in @error('location_id') bad @enderror" id="location_id" name="location_id">
                        <option value="">Pilih lokasi</option>
                        @foreach($locations as $l)
                            <option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }}</option>
                        @endforeach
                    </select>
                    @error('location_id')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="fd-l" for="found_date">Tanggal ditemukan <em>*</em></label>
                    <input class="fd-in @error('found_date') bad @enderror" id="found_date" name="found_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('found_date', now()->toDateString()) }}">
                    @error('found_date')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="fd-l" for="found_by">Ditemukan oleh</label>
                    <input class="fd-in" id="found_by" name="found_by" type="text" maxlength="100" value="{{ old('found_by') }}" placeholder="Nama penemu">
                    @error('found_by')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <details class="fd-sec full" @if($errors->hasAny(['category_id','condition_id','current_stock','unit','found_location_detail','description'])) open @endif>
                    <summary>Detail lainnya (opsional)</summary>
                    <div class="fd-fm" style="margin-top:12px">
                        <div>
                            <label class="fd-l" for="category_id">Kategori</label>
                            <select class="fd-in" id="category_id" name="category_id">
                                <option value="">Pilih kategori</option>
                                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="fd-l" for="condition_id">Kondisi</label>
                            <select class="fd-in" id="condition_id" name="condition_id">
                                <option value="">Pilih kondisi</option>
                                @foreach($conditions as $c)<option value="{{ $c->id }}" @selected(old('condition_id') == $c->id)>{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="fd-l" for="current_stock">Jumlah</label>
                            <div style="display:flex;gap:8px">
                                <input class="fd-in" id="current_stock" name="current_stock" type="number" min="1" value="{{ old('current_stock', 1) }}">
                                <select class="fd-in" name="unit" style="width:110px" aria-label="Satuan">
                                    @foreach(['pcs','buah','unit','pasang','lembar'] as $u)<option value="{{ $u }}" @selected(old('unit', 'pcs') === $u)>{{ $u }}</option>@endforeach
                                </select>
                            </div>
                            @error('current_stock')<div class="fd-err">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="fd-l" for="found_location_detail">Detail lokasi</label>
                            <input class="fd-in" id="found_location_detail" name="found_location_detail" type="text" value="{{ old('found_location_detail') }}" placeholder="Contoh: dekat meja resepsionis">
                        </div>
                        <div class="full">
                            <label class="fd-l" for="description">Deskripsi</label>
                            <textarea class="fd-in" id="description" name="description" placeholder="Ciri-ciri yang membantu pemilik mengenali barang">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </details>

                <p class="fd-mt full">Kode barang (saat ini {{ $itemCode }}) dibuat otomatis saat disimpan. Foto besar dikompres otomatis, tidak ada batas 2 MB.</p>
            </div>

            <div class="fd-foot">
                <button class="fd-btn" type="submit" id="fdSave">Simpan barang</button>
                <a class="fd-btn gh" href="{{ route('founddesk.index') }}">Batal</a>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('founddesk.founddesk_photo')
<script>
document.getElementById('fdForm').addEventListener('submit', function (e) {
    fdClear(this);
    let bad = false;
    const need = (el, msg) => { if (!el.value || !el.value.trim()) { fdErr(el, msg); bad = true; } };
    const up = document.getElementById('upPhoto'), file = up.querySelector('input');
    if (!file.files.length) { up.classList.add('bad'); fdErr(up, 'Foto barang wajib diunggah'); bad = true; }
    need(this.name, 'Nama barang wajib diisi');
    need(this.location_id, 'Pilih lokasi ditemukan');
    need(this.found_date, 'Tanggal ditemukan wajib diisi');
    if (bad) { e.preventDefault(); const f = this.querySelector('.bad'); if (f) f.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    document.getElementById('fdSave').disabled = true;
});
</script>
@endpush
