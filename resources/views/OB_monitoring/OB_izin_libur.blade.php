        {{-- Libur nasional --}}
        <section class="fd-sec" style="max-width:780px">
            <h2>Hari libur {{ $bulan->year }}</h2>
            <form class="ob-filter-row" method="POST" action="{{ route('OB_izin.libur.store') }}" style="grid-template-columns:minmax(140px,170px) minmax(160px,1fr) auto">
                @csrf
                <label class="fd-l">Tanggal<input class="fd-in" type="date" name="tanggal" required value="{{ old('tanggal') }}"></label>
                <label class="fd-l">Nama<input class="fd-in" name="nama" required maxlength="100" value="{{ old('nama') }}" placeholder="Misal: Natal"></label>
                <button class="fd-btn"><i class="fas fa-plus"></i>Tambah</button>
            </form>
            <p class="fd-mt">Tanggal libur tidak dihitung untuk kepatuhan lapor, sama seperti hari yang bukan hari kerja.</p>
            <div style="max-height:280px;overflow:auto">
                @forelse($liburTahun as $l)
                    <div class="ob-row ob-item">
                        <span style="min-width:110px" class="fd-mt">{{ $l->tanggal->locale('id')->isoFormat('ddd, D MMM') }}</span>
                        <span class="ob-grow">{{ $l->nama }}</span>
                        <form method="POST" action="{{ route('OB_izin.libur.destroy', $l->tanggal->toDateString()) }}" data-tanya="Hapus hari libur ini?">@csrf @method('DELETE')<button class="fd-btn gh" aria-label="Hapus {{ $l->nama }}"><i class="fas fa-trash"></i></button></form>
                    </div>
                @empty
                    <p class="fd-mt">Belum ada hari libur tahun ini.</p>
                @endforelse
            </div>
        </section>
