{{-- Tombol aksi satu request (dipakai tampilan tabel desktop & kartu HP). Butuh: $req, $detailData. Opsional $sebaris = true (sel tabel desktop: tombol tidak turun baris).
     Aturan: satu tombol berwarna (aksi utama) per baris, Tolak bergaris merah, Detail bergaris abu, aksi jarang di menu ⋯. --}}
@php
    $btnGaris = 'px-3 py-1 rounded text-xs font-semibold bg-white border';
    $btnAbu   = $btnGaris.' border-gray-300 text-gray-700 hover:bg-gray-50';
    $btnMerah = $btnGaris.' border-red-300 text-red-600 hover:bg-red-50';
    $bisaGanti   = $req->status === 'approved_admin' && $req->driver_id && !$req->merged_into_id;
    $bisaPending = $req->status === 'approved_admin' && $req->canReturnToPending;
@endphp
<div class="flex flex-wrap items-center gap-2" @if($sebaris ?? false) style="flex-wrap:nowrap" @endif>
        {{-- Pending L1: Approve/Tolak L1 atas nama atasan (hanya admin yang terdaftar di drms_l1_override_admins) --}}
        @if($req->status === 'pending_l1' && ($canApproveL1 ?? false))
            <form action="{{ route('drms.approval.admin.approve_l1', $req->id) }}" method="POST"
                  onsubmit="return confirm(@js('Approve L1 atas nama atasan ('.($req->approverL1->name ?? '-').') untuk '.$req->request_no.'?'))">
                @csrf
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs font-semibold border border-transparent">Approve L1</button>
            </form>
            <form action="{{ route('drms.approval.admin.reject_l1', $req->id) }}" method="POST"
                  onsubmit="var r = prompt('Alasan penolakan L1:'); if (!r || !r.trim()) { return false; } this.rejection_reason.value = r.trim(); return true;">
                @csrf
                <input type="hidden" name="rejection_reason" value="">
                <button type="submit" class="{{ $btnMerah }}">Tolak L1</button>
            </form>
        @endif

        {{-- Pending Admin: Proses / Tolak (Forward di menu ⋯) --}}
        @if($req->status === 'approved_l1')
            <a href="{{ route('drms.approval.admin.edit', $req->id) }}" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs font-semibold inline-flex items-center border border-transparent">Proses</a>
            <button type="button" @click="openRejectModal({{ $req->id }})" class="{{ $btnMerah }}">Tolak</button>
        @endif

        {{-- Disetujui: Selesai / Selesai hari ini (Ganti driver & Kembalikan ke Pending di menu ⋯) --}}
        @if($req->status === 'approved_admin')
            @if($req->canComplete)
                <form action="{{ route('drms.approval.admin.complete', $req->id) }}" method="POST" onsubmit="return confirm('Tandai perjalanan ini selesai?')">
                    @csrf
                    <button type="submit" title="Tandai perjalanan ini selesai. Driver &amp; kendaraan kembali tersedia." class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs font-semibold border border-transparent">Selesai</button>
                </form>
            @else
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded text-xs font-semibold bg-gray-100 text-gray-400 cursor-not-allowed border border-transparent" title="{{ $req->completeBlockReason }}">
                    <i class="fas fa-lock" aria-hidden="true"></i> Selesai
                </span>
            @endif
            @include('drms.partials.release_box', ['req' => $req, 'gaya' => 'garis'])
        @endif

        <button type="button" @click="openDetailModal({{ json_encode($detailData) }})" title="Lihat detail permintaan" class="{{ $btnAbu }}">Detail</button>

        @if($req->status === 'approved_l1' || $bisaGanti || $bisaPending)
            <x-aksi-lainnya>
                @if($req->status === 'approved_l1')
                    <button type="button" class="aksi-item" @click="openForwardModal({{ $req->id }})">
                        <i class="fas fa-share w-4 text-gray-400" aria-hidden="true"></i> Forward ke admin lain
                    </button>
                @endif
                @if($bisaGanti)
                    <button type="button" class="aksi-item"
                            @click="openSwapModal({{ $req->id }}, @js($req->driver->name ?? '-'), @js($req->vehicle ? ($req->vehicle->type.' - '.$req->vehicle->plate_number) : '-'))"
                            title="Ganti driver dan/atau kendaraan. Request tetap berstatus Disetujui.">
                        <i class="fas fa-right-left w-4 text-gray-400" aria-hidden="true"></i> Ganti driver / kendaraan
                    </button>
                @endif
                @if($bisaPending)
                    <button type="button" class="aksi-item" @click="openReturnModal({{ $req->id }}, @js($req->request_no))"
                            title="Kembalikan ke Pending Admin untuk diproses ulang. Driver &amp; kendaraan dilepas. Hanya bisa sebelum jam perjalanan berakhir dan bukan request voucher.">
                        <i class="fas fa-rotate-left w-4 text-gray-400" aria-hidden="true"></i> Kembalikan ke Pending
                    </button>
                @endif
            </x-aksi-lainnya>
        @endif
</div>
