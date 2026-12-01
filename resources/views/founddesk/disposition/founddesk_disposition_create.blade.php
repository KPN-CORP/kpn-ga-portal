@extends('layouts.app-sidebar')

@section('title', 'Serahkan Barang')

@section('sidebar_navigation')
@include('founddesk.founddesk_sidebar')
@endsection

@push('styles')
@include('founddesk.founddesk_styles')
@endpush

@section('content')
@php
    $today = now()->toDateString();
    $todayLabel = now()->locale('id')->translatedFormat('d M Y');
    $selectedId = old('item_id', $item->id ?? '');
@endphp
<div class="fd">
    @include('founddesk.founddesk_flash')

    <div class="fd-hd">
        <a class="fd-btn gh" href="{{ route('founddesk.index') }}" aria-label="Kembali"><i class="fas fa-chevron-left"></i></a>
        <h1>Serahkan barang</h1>
    </div>

    <form id="fdForm" action="{{ route('founddesk.disposition.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="disposition_date" value="{{ $today }}">
        <div class="fd-wide">
            <div class="fd-stp" id="fdStp"></div>

            {{-- LANGKAH 1: DATA PENERIMA --}}
            <section id="s1" style="display:flex;flex-direction:column;gap:16px">
                <div>
                    <label class="fd-l" for="item_id">Barang yang diserahkan <em>*</em></label>
                    <select class="fd-in @error('item_id') bad @enderror" id="item_id" name="item_id">
                        <option value="">Pilih barang</option>
                        @foreach($items as $o)
                            <option value="{{ $o->id }}" data-code="{{ $o->item_code }}" data-name="{{ $o->name }}" data-stock="{{ $o->current_stock }}" data-unit="{{ $o->unit ?: 'pcs' }}" @selected($selectedId == $o->id)>
                                [{{ $o->item_code }}] {{ $o->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('item_id')<div class="fd-err">{{ $message }}</div>@enderror
                </div>

                <div class="fd-fm">
                    <div id="qtyWrap" style="display:none">
                        <label class="fd-l" for="quantity">Jumlah diserahkan <em>*</em></label>
                        <input class="fd-in @error('quantity') bad @enderror" id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}">
                        <div class="fd-mt" id="qtyHint"></div>
                        @error('quantity')<div class="fd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="fd-l" for="recipient_name">Nama penerima <em>*</em></label>
                        <input class="fd-in @error('recipient_name') bad @enderror" id="recipient_name" name="recipient_name" type="text" maxlength="100" value="{{ old('recipient_name') }}">
                        @error('recipient_name')<div class="fd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="fd-l" for="recipient_id">No. identitas karyawan <em>*</em></label>
                        <input class="fd-in @error('recipient_id') bad @enderror" id="recipient_id" name="recipient_id" type="text" maxlength="100" value="{{ old('recipient_id') }}" placeholder="Contoh: KPN-20418">
                        @error('recipient_id')<div class="fd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="fd-l" for="recipient_contact">No. HP atau kontak</label>
                        <input class="fd-in" id="recipient_contact" name="recipient_contact" type="text" maxlength="50" value="{{ old('recipient_contact') }}">
                    </div>
                    <div>
                        <label class="fd-l" for="notes">Catatan</label>
                        <input class="fd-in" id="notes" name="notes" type="text" value="{{ old('notes') }}">
                    </div>
                    <div>
                        <label class="fd-l">Foto kartu identitas <em>*</em></label>
                        <div class="fd-up @error('id_card_photo') bad @enderror" role="button" tabindex="0" id="upId">
                            <input type="file" name="id_card_photo" accept="image/*" capture="environment">
                            <div class="lbl"><i class="fas fa-camera fa-lg"></i><br>Ambil foto atau pilih file</div>
                        </div>
                        @error('id_card_photo')<div class="fd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="fd-l">Foto serah terima <em>*</em></label>
                        <div class="fd-up @error('handover_photo') bad @enderror" role="button" tabindex="0" id="upHand">
                            <input type="file" name="handover_photo" accept="image/*" capture="environment">
                            <div class="lbl"><i class="fas fa-camera fa-lg"></i><br>Ambil foto atau pilih file</div>
                        </div>
                        @error('handover_photo')<div class="fd-err">{{ $message }}</div>@enderror
                    </div>
                </div>
                @if($errors->any())<div class="fd-cal">Foto perlu dipilih ulang setelah ada kesalahan pengisian.</div>@endif
                <p class="fd-mt">Tanggal penyerahan {{ $todayLabel }}, terisi otomatis.</p>
                <div class="fd-foot"><button class="fd-btn" type="button" id="toS2">Lanjut ke konfirmasi</button></div>
            </section>

            {{-- LANGKAH 2: KONFIRMASI --}}
            <section id="s2" style="display:none;flex-direction:column;gap:16px">
                <div class="fd-sec">
                    <dl class="fd-dl" id="sum"></dl>
                    <div class="fd-ps" id="sumPics"></div>
                </div>
                <div class="fd-cal">Penyerahan dicatat permanen atas nama Anda. Jika ada yang salah, pembatalan wajib disertai alasan dan ikut tercatat di riwayat.</div>
                <div class="fd-foot">
                    <button class="fd-btn" type="submit" id="fdGo">Konfirmasi dan serahkan</button>
                    <button class="fd-btn gh" type="button" id="toS1">Ubah data</button>
                </div>
            </section>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('founddesk.founddesk_photo')
<script>
(() => {
    const f = document.getElementById('fdForm'), s1 = document.getElementById('s1'), s2 = document.getElementById('s2');
    const sel = f.item_id, qty = f.quantity, esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const stp = n => document.getElementById('fdStp').innerHTML =
        `<span class="on">1</span><b>Data penerima</b><i></i><span class="${n > 1 ? 'on' : ''}">2</span><b style="${n > 1 ? '' : 'color:var(--mut);font-weight:500'}">Konfirmasi</b>`;
    stp(1);

    const opt = () => sel.options[sel.selectedIndex];
    function syncItem() {
        const o = opt(), stock = parseInt(o?.dataset.stock || '0', 10);
        const wrap = document.getElementById('qtyWrap');
        if (!o || !o.value) { wrap.style.display = 'none'; return; }
        qty.max = stock;
        if (stock <= 1) { qty.value = 1; wrap.style.display = 'none'; }
        else { wrap.style.display = ''; document.getElementById('qtyHint').textContent = 'Tersedia ' + stock + ' ' + o.dataset.unit; }
    }
    sel.addEventListener('change', syncItem); syncItem();

    document.getElementById('toS2').onclick = () => {
        fdClear(f);
        let bad = false;
        const need = (el, msg) => { if (!el.value || !el.value.trim()) { fdErr(el, msg); bad = true; } };
        need(sel, 'Pilih barang yang diserahkan');
        need(f.recipient_name, 'Nama penerima wajib diisi');
        if (!f.recipient_id.value.trim()) { fdErr(f.recipient_id, 'No. identitas karyawan wajib diisi'); bad = true; }
        else if (f.recipient_id.value.trim().length < 4) { fdErr(f.recipient_id, 'No. identitas minimal 4 karakter'); bad = true; }
        const stock = parseInt(opt()?.dataset.stock || '1', 10), q = parseInt(qty.value || '0', 10);
        if (sel.value && (q < 1 || q > stock)) { fdErr(qty, 'Jumlah harus 1 sampai ' + stock); bad = true; }
        [['upId', 'Foto kartu identitas wajib diunggah'], ['upHand', 'Foto serah terima wajib diunggah']].forEach(([id, msg]) => {
            const box = document.getElementById(id);
            if (!box.querySelector('input').files.length) { box.classList.add('bad'); fdErr(box, msg); bad = true; }
        });
        if (bad) { const x = f.querySelector('.bad'); if (x) x.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }

        const o = opt(), pic = id => { const i = document.getElementById(id).querySelector('input').files[0]; return URL.createObjectURL(i); };
        document.getElementById('sum').innerHTML =
            `<dt>Barang</dt><dd>${esc(o.dataset.name)} (${esc(o.dataset.code)})</dd>` +
            (parseInt(o.dataset.stock, 10) > 1 ? `<dt>Jumlah</dt><dd>${q} ${esc(o.dataset.unit)}</dd>` : '') +
            `<dt>Penerima</dt><dd>${esc(f.recipient_name.value)}</dd><dt>No. identitas</dt><dd>${esc(f.recipient_id.value)}</dd>` +
            `<dt>Kontak</dt><dd>${esc(f.recipient_contact.value || '-')}</dd><dt>Tanggal</dt><dd>{{ $todayLabel }}</dd>`;
        document.getElementById('sumPics').innerHTML =
            `<a><img src="${pic('upId')}" alt="Foto kartu identitas"></a><a><img src="${pic('upHand')}" alt="Foto serah terima"></a>`;
        s1.style.display = 'none'; s2.style.display = 'flex'; stp(2); window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    document.getElementById('toS1').onclick = () => { s2.style.display = 'none'; s1.style.display = 'flex'; stp(1); };
    f.addEventListener('submit', () => { const b = document.getElementById('fdGo'); b.disabled = true; b.textContent = 'Menyimpan…'; });
})();
</script>
@endpush
