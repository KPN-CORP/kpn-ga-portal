@extends('layouts.app_apartadmin_sidebar')
@section('title', 'Dashboard Apartemen')
@section('content')
@include('partials.drawer')
<div class="w-full">

    <x-apartemen.page-header title="Dashboard Apartemen" subtitle="Ringkasan unit, permintaan, dan agenda penempatan" />

    {{-- RINGKASAN: "Penghuni aktif" dan "Lewat jadwal" sama dengan isi halaman Monitoring --}}
    <div class="ap-kpis c5">
        <x-apartemen.stat-card label="Total apartemen" :value="$stats['total_apartemen']" color="blue" :href="route('apartemen.admin.apartemen')"><i class="fas fa-building"></i></x-apartemen.stat-card>
        <x-apartemen.stat-card label="Permintaan pending" :value="$stats['permintaan_pending']" color="yellow" :href="route('apartemen.admin.index')"><i class="far fa-clock"></i></x-apartemen.stat-card>
        <x-apartemen.stat-card label="Penghuni aktif" :value="$stats['penghuni_aktif']" color="green" :href="route('apartemen.admin.monitoring')"><i class="fas fa-user-check"></i></x-apartemen.stat-card>
        <x-apartemen.stat-card label="Lewat jadwal" :value="$stats['lewat_jadwal']" color="red" :href="route('apartemen.admin.monitoring')"><i class="fas fa-hourglass-end"></i></x-apartemen.stat-card>
        <x-apartemen.stat-card label="Maintenance" :value="$stats['unit_maintenance']" color="gray" :href="route('apartemen.admin.apartemen')"><i class="fas fa-tools"></i></x-apartemen.stat-card>
    </div>

    {{-- GRAFIK PENGHUNI MENGINAP PER BULAN: klik batang -> daftar nama di panel kanan --}}
    <div id="stSplit" class="flex gap-4 items-start mb-4">
        <div class="ap-card ap-block flex-1 min-w-0">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Penghuni menginap per bulan</h3>
                    <p class="ap-sub">Klik batang untuk melihat nama penghuni di panel kanan &middot; {{ $chartPenginap['total'] }} orang unik di {{ $chartPenginap['tahun'] }}</p>
                </div>
                <form method="GET" action="{{ route('apartemen.admin.dashboard') }}" class="flex items-center gap-2">
                    <label for="stTahun" class="ap-sub">Tahun</label>
                    <select id="stTahun" name="tahun" onchange="this.form.submit()" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        @foreach($chartPenginap['years'] as $th)
                            <option value="{{ $th }}" {{ $th == $chartPenginap['tahun'] ? 'selected' : '' }}>{{ $th }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            {{-- Legenda Bisnis Unit: klik untuk sembunyikan/tampilkan --}}
            <div id="stLegend" class="flex flex-wrap gap-2 mb-3"></div>
            <div class="relative w-full" style="height:340px">
                <canvas id="penginapChart" style="position:absolute;inset:0"></canvas>
            </div>
        </div>

        <aside id="stPanel" aria-label="Daftar penghuni"
               style="display:none;width:420px;flex-shrink:0;position:sticky;top:1rem;max-height:calc(100vh - 2rem)"
               class="bg-white rounded-2xl shadow border border-gray-200 flex-col overflow-hidden">
            <div class="flex items-start justify-between gap-3 px-4 pt-4 pb-3 border-b border-gray-100">
                <div class="min-w-0">
                    <h3 id="stTitle" class="text-base font-bold text-gray-900 truncate"></h3>
                    <p id="stCount" class="text-xs text-gray-400 mt-0.5"></p>
                </div>
                <button type="button" id="stClose" class="w-8 h-8 rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-700 text-xl leading-none" aria-label="Tutup">&times;</button>
            </div>
            <div class="px-4 py-3 overflow-y-auto flex-1 min-h-0">
                <input type="search" id="stSearch" placeholder="Cari nama, NIK, unit kerja, apartemen" aria-label="Cari"
                       class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-blue-300">
                <div id="stList" class="divide-y divide-gray-100"></div>
            </div>
        </aside>
    </div>

    {{-- PERLU TINDAKAN & PERMINTAAN PENDING --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
        <div class="ap-card overflow-hidden">
            <div class="ap-listhead">
                <h3>Perlu tindakan: lewat jadwal</h3>
                <a href="{{ route('apartemen.admin.monitoring') }}" class="ap-link">Monitoring</a>
            </div>
            @if($overdueAssigns->count() > 0)
                <div class="ap-list">
                    @foreach($overdueAssigns as $assign)
                    @php $lewat = (int) abs(now()->startOfDay()->diffInDays($assign->tanggal_selesai->copy()->startOfDay(), false)); @endphp
                    <div class="ap-item">
                        <div class="min-w-0">
                            <div class="ap-name truncate">{{ $assign->unit->apartemen->nama_apartemen ?? '-' }} · Unit {{ $assign->unit->nomor_unit ?? '-' }}</div>
                            <div class="ap-sub truncate">{{ $assign->penghuniAktif->pluck('nama')->join(', ') }}</div>
                            <div class="ap-rel late">Lewat {{ $lewat }} hari · selesai {{ $assign->tanggal_selesai->format('d/m/Y') }}{{ $assign->checkin_at ? '' : ' · belum check-in' }}</div>
                        </div>
                        <a href="{{ route('apartemen.admin.monitoring') }}" class="ap-btn ap-btn-red">Tindak</a>
                    </div>
                    @endforeach
                </div>
                @if($stats['lewat_jadwal'] > $overdueAssigns->count())
                    <div class="ap-sub p-3">Menampilkan {{ $overdueAssigns->count() }} teratas. Lihat semuanya di Monitoring.</div>
                @endif
            @else
                <x-apartemen.empty-state title="Tidak ada yang lewat jadwal" text="Semua penempatan yang berakhir sudah diselesaikan." />
            @endif
        </div>

        <div class="ap-card overflow-hidden">
            <div class="ap-listhead">
                <h3>Permintaan pending</h3>
                <a href="{{ route('apartemen.admin.index') }}" class="ap-link">Lihat semua</a>
            </div>
            @if($pendingRequests->count() > 0)
                <div class="ap-list">
                    @foreach($pendingRequests as $req)
                    <div class="ap-item">
                        <div class="min-w-0">
                            <div class="ap-name truncate">{{ $req->user->name ?? 'N/A' }}</div>
                            <div class="ap-sub">{{ $req->penghuni->count() }} penghuni · {{ $req->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <a href="{{ route('apartemen.admin.approve', $req->id) }}" class="ap-btn ap-btn-blue">Review</a>
                    </div>
                    @endforeach
                </div>
            @else
                <x-apartemen.empty-state title="Tidak ada permintaan pending" text="Semua permintaan sudah diproses." />
            @endif
        </div>
    </div>

    {{-- CHECK-OUT MENDATANG & UNIT MAINTENANCE --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
        <div class="ap-card overflow-hidden">
            <div class="ap-listhead">
                <h3>Check-out hari ini &amp; 7 hari ke depan</h3>
                <a href="{{ route('apartemen.admin.monitoring') }}" class="ap-link">Monitoring</a>
            </div>
            @if($upcomingCheckouts->count() > 0)
                <div class="ap-list">
                    @foreach($upcomingCheckouts as $assign)
                    @php
                        $hari = (int) now()->startOfDay()->diffInDays($assign->tanggal_selesai->copy()->startOfDay(), false);
                        $tone = $hari <= 0 ? 'late' : ($hari <= 2 ? 'soon' : '');
                    @endphp
                    <div class="ap-item">
                        <div class="min-w-0">
                            <div class="ap-name truncate">{{ $assign->unit->apartemen->nama_apartemen ?? '-' }} · Unit {{ $assign->unit->nomor_unit ?? '-' }}</div>
                            <div class="ap-sub truncate">{{ $assign->penghuniAktif->pluck('nama')->join(', ') }}</div>
                            <div class="ap-rel {{ $tone }}">{{ $hari <= 0 ? 'Hari ini' : 'Sisa ' . $hari . ' hari' }} · {{ $assign->tanggal_selesai->format('d/m/Y') }}</div>
                        </div>
                        <a href="{{ route('apartemen.admin.monitoring') }}" class="ap-btn ap-btn-ghost">Monitoring</a>
                    </div>
                    @endforeach
                </div>
            @else
                <x-apartemen.empty-state title="Tidak ada check-out" text="Belum ada penghuni yang selesai hari ini sampai 7 hari ke depan." />
            @endif
        </div>

        <div class="ap-card overflow-hidden">
            <div class="ap-listhead">
                <h3>Unit maintenance</h3>
                <a href="{{ route('apartemen.admin.apartemen') }}" class="ap-link">Kelola unit</a>
            </div>
            @if($maintenanceUnits->count() > 0)
                <div class="ap-list">
                    @foreach($maintenanceUnits as $unit)
                    <div class="ap-item">
                        <div class="min-w-0">
                            <div class="ap-name truncate">{{ $unit->apartemen->nama_apartemen ?? '-' }} · Unit {{ $unit->nomor_unit }}</div>
                            @if($unit->catatan)<div class="ap-sub truncate">{{ $unit->catatan }}</div>@endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <x-apartemen.empty-state title="Tidak ada unit maintenance" text="Semua unit tersedia untuk ditempati." />
            @endif
        </div>
    </div>

    {{-- KALENDER --}}
    <div class="ap-card ap-block">
        <h3 class="text-base font-semibold text-gray-900 mb-3">Agenda &amp; penempatan</h3>
        <div id="calendar" class="w-full"></div>
    </div>
</div>

{{-- DETAIL EVENT KALENDER (menggantikan alert bawaan browser) --}}
<div id="evModal" class="ap-modal pd" role="dialog" aria-modal="true" aria-labelledby="evTitle">
    <div class="ap-panel sm pd-box">
        <div class="ap-panel-h">
            <span class="ap-tile t-blue"><i class="far fa-calendar-check"></i></span>
            <div class="min-w-0">
                <h3 id="evTitle">-</h3>
                <p id="evSub">-</p>
            </div>
            <button data-pd-close type="button" class="ap-x" onclick="document.getElementById('evModal').classList.remove('is-open')" aria-label="Tutup"><i class="fas fa-times"></i></button>
        </div>
        <div class="ap-panel-b"><p id="evBody" class="text-sm text-gray-700 leading-relaxed"></p></div>
        <div class="ap-panel-f">
            <button type="button" class="ap-btn ap-btn-lg ap-btn-ghost" onclick="document.getElementById('evModal').classList.remove('is-open')">Tutup</button>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/locales-all.global.min.js"></script>
<style>
    /* Lebar kalender mengikuti kartu. min-width:0 mencegah kartu (grid/flex) melebar karena isi kalender. */
    .ap-card:has(#calendar) { min-width: 0; }
    #calendar { width: 100%; min-width: 0; }
    #calendar .fc { width: 100%; }

    /* PENYEBAB BAR PENDEK: layout memakai html { zoom: .8 } di layar >= 1280px. FullCalendar mengukur lebar sel
       dalam piksel layar lalu memakainya sebagai piksel CSS, sehingga bar jadi sekitar 80% terlalu pendek.
       Zoom dikembalikan ke 1 hanya di dalam kalender (0.8 x 1.25 = 1), jadi ukuran dan bar cocok kembali. */
    @media (min-width: 1280px) { #calendar { zoom: 1.25; } }

    /* .ap-block, .ap-list, .ap-item dipakai di halaman ini tetapi belum punya gaya di mana pun,
       sehingga teks menempel ke tepi kiri kartu dan tombol jatuh ke bawah teks. */
    .ap-block { padding: 1rem 1.25rem; }
    .ap-list { display: block; }
    .ap-item { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .8rem 1.25rem; }
    .ap-item + .ap-item { border-top: 1px solid #eef1f5; }
    .ap-item > .ap-btn { flex: none; }

    /* Bar event: ada jarak antar baris dan ruang di dalam bar, supaya teks tidak menempel */
    #calendar .fc-daygrid-event { margin-bottom: 3px; border-radius: 6px; font-size: .8125rem; line-height: 1.35; }
    #calendar .fc-daygrid-block-event .fc-event-main { padding: 3px 8px; }
    #calendar .fc-daygrid-block-event .fc-event-title { padding: 0; font-weight: 500; }
    #calendar .fc-daygrid-day-top { padding: 2px 4px 0; }
    #calendar .fc-daygrid-more-link { font-size: .75rem; font-weight: 600; color: #2563eb; margin: 0 6px 4px; }
    #calendar .fc-daygrid-more-link:hover { text-decoration: underline; background: transparent; }

    #calendar .fc-col-header-cell-cushion { padding: 8px 4px; }
    @media (max-width: 767px) { #calendar .fc-toolbar { flex-direction: column; gap: .5rem; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('calendar');
    const small = window.innerWidth < 768;
    const modal = document.getElementById('evModal');
    modal.addEventListener('mousedown', (e) => { if (e.target === modal) modal.classList.remove('is-open'); });

    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') modal.classList.remove('is-open'); });

    // Hanya satu popup yang tampil: popover "+n lainnya" ditutup saat detail event dibuka, dan sebaliknya.
    const closePopover = () => document.querySelectorAll('.fc-popover .fc-popover-close').forEach((b) => b.click());

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: small ? 'listMonth' : 'dayGridMonth',
        locale: 'id',
        firstDay: 1,                       // minggu dimulai Senin, Minggu di kolom paling kanan
        buttonText: { today: 'Hari ini', month: 'Bulan', week: 'Minggu', day: 'Hari', list: 'Daftar' },
        dayMaxEventRows: 4,                // maksimal 4 baris per hari, sisanya "+n lainnya" (hapus baris ini untuk menampilkan semua)
        moreLinkText: function (n) { return '+' + n + ' lainnya'; },
        moreLinkClick: function () {
            modal.classList.remove('is-open');   // tutup detail event bila sedang terbuka
            return 'popover';                    // lalu buka popover bawaan
        },
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: small ? 'dayGridMonth,listMonth' : 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: '{{ route("apartemen.admin.calendar.events") }}',
        eventClick: function (info) {
            closePopover();
            const props = info.event.extendedProps;
            document.getElementById('evTitle').textContent = info.event.title;
            if (props.type === 'unit') {
                document.getElementById('evSub').textContent = 'Penempatan unit';
                document.getElementById('evBody').textContent = 'Penghuni: ' + (props.penghuni || '-');
            } else {
                document.getElementById('evSub').textContent = 'Fasilitas';
                document.getElementById('evBody').textContent = 'Jumlah orang: ' + (props.jumlah_orang ?? '-');
            }
            modal.classList.add('is-open');
        },
        height: 'auto'
    });
    calendar.render();

    // Hitung ulang ukuran agar bar event penuh sampai tepi sel (sidebar, zoom, font CDN yang telat load)
    const refresh = () => requestAnimationFrame(() => calendar.updateSize());
    refresh();
    setTimeout(refresh, 150);
    setTimeout(refresh, 600);
    window.addEventListener('load', refresh);
    window.addEventListener('resize', refresh);
    if (window.ResizeObserver) {
        const ro = new ResizeObserver(refresh);
        ro.observe(calendarEl);
        if (calendarEl.parentElement) ro.observe(calendarEl.parentElement);
    }
    document.getElementById('sidebar-toggle')?.addEventListener('click', () => setTimeout(refresh, 350));
});
</script>
@endsection

@push('styles')
<style>
    #stSplit { contain: inline-size; }
    @media (max-width: 1023px) {
        #stSplit { flex-direction: column; }
        #stPanel { width: 100% !important; position: static !important; max-height: none !important; }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('penginapChart');
    if (!canvas || !window.Chart) return;

    const LABELS = @json($chartPenginap['labels']);
    const UNITS  = @json($chartPenginap['units']);
    const SERIES = @json($chartPenginap['series']);
    const PEOPLE = @json($chartPenginap['people']);
    const TAHUN  = @json($chartPenginap['tahun']);
    const BULAN  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    // Warna tetap per Bisnis Unit (dicocokkan dari potongan nama, tanpa membedakan huruf besar/kecil).
    // Format: [potongan nama, warna batang, warna teks di atas warna itu]
    const RULES = [
        ['cement',     '#EE8C86', '#5B1A16'],  // merah (lembut)
        ['corporat',   '#BE8575', '#3F1E14'],  // merah kecoklatan (KPN Corporation / Corporate)
        ['property',   '#C9D0D9', '#1F2937'],  // silver
        ['downstream', '#6F86BF', '#FFFFFF'],  // biru tua (lembut)
        ['plantation', '#8DB574', '#1E3510']   // hijau daun sawit (lembut)
    ];
    // Bisnis Unit lain (di luar daftar di atas) mendapat warna dari sini, urut sesuai kemunculan
    const PALETTE = ['#F3C777','#B9A8E6','#82CDD8','#EFAAC6','#F3B185','#A1AAEB','#82D0C2','#CBA3E2'];
    const COLOR = {}, TEXT = {};
    let extra = 0;
    UNITS.forEach(u => {
        const r = RULES.find(x => u.toLowerCase().includes(x[0]));
        if (r)                  { COLOR[u] = r[1]; TEXT[u] = r[2]; }
        else if (u === 'Lainnya') { COLOR[u] = '#C7CCD3'; TEXT[u] = '#1F2937'; }
        else                    { COLOR[u] = PALETTE[extra++ % PALETTE.length]; TEXT[u] = '#1F2937'; }
    });

    const $ = id => document.getElementById(id);
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const hidden = new Set();
    let sel = null, q = '';

    // layout memakai html{zoom:.8}: koordinat mouse Chart.js dikoreksi supaya klik kena batang yang benar
    const zoomFix = {
        id: 'apZoomFix',
        beforeEvent(chart, args) {
            const e = args.event, n = e && e.native;
            if (!n || typeof n.clientX !== 'number') return;
            const r = chart.canvas.getBoundingClientRect();
            if (!r.width || !r.height) return;
            e.x = (n.clientX - r.left) / r.width * chart.width;
            e.y = (n.clientY - r.top) / r.height * chart.height;
            args.inChartArea = chart.isPointInArea(e);
        }
    };

    const visible = () => UNITS.filter(u => !hidden.has(u));
    const totals  = () => LABELS.map((_, m) => visible().reduce((a, u) => a + SERIES[u][m], 0));
    const rowsOf  = m => PEOPLE[m].filter(p => !hidden.has(p.bu));

    // batang bulan terpilih dibuat solid, bulan lain sedikit pudar
    const shade = (hex, m) => (sel === null || sel === m) ? hex : hex + '80';

    function datasets() {
        const bars = UNITS.map(u => ({
            type: 'bar', label: u, data: hidden.has(u) ? LABELS.map(() => 0) : SERIES[u],
            backgroundColor: LABELS.map((_, m) => shade(COLOR[u], m)),
            borderRadius: 4, borderSkipped: false, stack: 'bu', barPercentage: 0.65, categoryPercentage: 0.8,
            datalabels: { display: false } // angka per Bisnis Unit cukup di tooltip, panel, dan legenda; di batang hanya total
        }));
        // garis tak terlihat hanya untuk menampilkan total di atas batang
        bars.push({
            type: 'line', label: 'Total', data: totals(), showLine: false, pointRadius: 0, pointHoverRadius: 0, order: -1,
            datalabels: { display: c => c.dataset.data[c.dataIndex] > 0, color: '#1F2937', anchor: 'end', align: 'top', offset: 2, font: { weight: 'bold', size: 12 } }
        });
        return bars;
    }

    function renderList() {
        const term = q.trim().toLowerCase();
        const all  = rowsOf(sel);
        const rows = all.filter(p => !term || [p.nama, p.nik, p.unit_kerja, p.bu, p.apartemen, p.unit].join(' ').toLowerCase().includes(term));
        $('stTitle').textContent = BULAN[sel] + ' ' + TAHUN;
        $('stCount').textContent = all.length + ' penghuni menginap' + (term ? ' · ' + rows.length + ' cocok' : '');
        $('stList').innerHTML = rows.length ? rows.map((p, i) =>
            '<div class="py-2.5 flex gap-3">' +
              '<div class="w-6 text-xs text-gray-400 pt-0.5">' + (i + 1) + '</div>' +
              '<div class="min-w-0 flex-1">' +
                '<div class="flex items-center gap-2 flex-wrap">' +
                  '<span class="text-sm font-semibold text-gray-900">' + esc(p.nama) + '</span>' +
                  '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" style="background:' + (COLOR[p.bu] || '#C7CCD3') + ';color:' + (TEXT[p.bu] || '#1F2937') + '">' + esc(p.bu) + '</span>' +
                '</div>' +
                '<div class="text-xs text-gray-500">' + esc([p.nik, p.unit_kerja].filter(Boolean).join(' · ')) + '</div>' +
                '<div class="text-xs text-gray-700 mt-0.5">' + esc(p.apartemen) + ' · Unit ' + esc(p.unit) + '</div>' +
                '<div class="text-[11px] text-gray-400">' + esc(p.periode) + ' · ' + esc(p.status) + '</div>' +
              '</div></div>').join('')
            : '<div class="py-8 text-center text-sm text-gray-400">Tidak ada penghuni yang sesuai.</div>';
    }

    function refresh() {
        chart.data.datasets = datasets();
        chart.update();
        setTimeout(() => chart.resize(), 30); // lebar grafik menyesuaikan saat panel muncul/hilang
    }

    function open(m) {
        if (sel === m && $('stPanel').style.display === 'flex') { close(); return; } // klik lagi = tutup
        sel = m; q = ''; $('stSearch').value = '';
        $('stPanel').style.display = 'flex';
        renderList(); refresh();
    }
    function close() { $('stPanel').style.display = 'none'; sel = null; refresh(); }

    // ===== Legenda Bisnis Unit =====
    function renderLegend() {
        const total = UNITS.map(u => SERIES[u].reduce((a, b) => a + b, 0));
        $('stLegend').innerHTML = UNITS.length ? UNITS.map((u, i) => {
            const off = hidden.has(u);
            return '<button type="button" data-u="' + esc(u) + '" title="Klik untuk ' + (off ? 'tampilkan' : 'sembunyikan') + '" ' +
                'class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-semibold transition" ' +
                'style="border-color:' + COLOR[u] + ';' + (off ? 'color:#9CA3AF;background:#fff;opacity:.6;text-decoration:line-through' : 'color:' + TEXT[u] + ';background:' + COLOR[u]) + '">' +
                esc(u) + ' <span style="opacity:.85">' + total[i] + '</span></button>';
        }).join('') : '<span class="ap-sub">Belum ada penghuni menginap di tahun ini.</span>';
    }
    $('stLegend').addEventListener('click', e => {
        const b = e.target.closest('button[data-u]');
        if (!b) return;
        const u = b.dataset.u;
        hidden.has(u) ? hidden.delete(u) : hidden.add(u);
        renderLegend();
        if (sel !== null) renderList();
        refresh();
    });

    const chart = new Chart(canvas, {
        type: 'bar',
        data: { labels: LABELS, datasets: datasets() },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 28, left: 8, right: 8 } },
            onClick: (e, els) => { if (els.length) open(els[0].index); },
            onHover: (e, els) => { if (e.native && e.native.target) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            plugins: {
                legend: { display: false },
                tooltip: {
                    filter: c => c.dataset.label === 'Total' || c.parsed.y > 0,
                    callbacks: {
                        title: c => BULAN[c[0].dataIndex] + ' ' + TAHUN,
                        label: c => ' ' + c.dataset.label + ': ' + c.parsed.y + ' penghuni'
                    }
                }
            },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { color: '#374151', font: { weight: 'bold' } } },
                y: { stacked: true, beginAtZero: true, grace: '15%', ticks: { precision: 0, color: '#6B7280' }, grid: { color: 'rgba(0,0,0,0.06)' } }
            }
        },
        plugins: [zoomFix, ChartDataLabels]
    });

    // klik nama bulan di sumbu X juga membuka panel
    canvas.addEventListener('click', function (ev) {
        const a = chart.chartArea, r = canvas.getBoundingClientRect();
        const x = (ev.clientX - r.left) * chart.width / r.width, y = (ev.clientY - r.top) * chart.height / r.height;
        if (y <= a.bottom || x < a.left || x > a.right) return;
        const i = Math.round(chart.scales.x.getValueForPixel(x));
        if (i >= 0 && i < LABELS.length) open(i);
    });

    renderLegend();
    $('stClose').addEventListener('click', close);
    $('stSearch').addEventListener('input', e => { if (sel !== null) { q = e.target.value; renderList(); } });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && sel !== null) close(); });
});
</script>
@endpush
