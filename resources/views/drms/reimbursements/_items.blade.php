{{--
    Daftar item pengajuan (dipakai halaman driver & admin).
    $reimb       : Reimbursement (items sudah di-load)
    $reviewable  : true = tampilkan pilihan Setujui/Tolak per item (admin, status submitted)
--}}
@php
    $reviewable = $reviewable ?? false;
    $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $groups = [
        'Pengeluaran'     => $reimb->items->where('source_type', 'expense'),
        'BBM / Charging'  => $reimb->items->where('source_type', 'fuel'),
    ];
    $itemChip = [
        'pending'  => 'bg-amber-50 text-amber-700',
        'approved' => 'bg-emerald-50 text-emerald-700',
        'rejected' => 'bg-rose-50 text-rose-700',
    ];
@endphp

@foreach($groups as $title => $rows)
    @continue($rows->isEmpty())
    <div class="bg-white border rounded-2xl mb-4 overflow-hidden">
        <div class="px-4 py-2.5 bg-gray-50 border-b flex items-center justify-between">
            <p class="font-semibold text-gray-700 text-sm">{{ $title }} ({{ $rows->count() }})</p>
            <p class="text-xs text-gray-500">{{ $fmt($rows->sum('amount')) }}</p>
        </div>
        <ul class="divide-y">
            @foreach($rows as $it)
                <li class="px-4 py-3 {{ $it->status === 'rejected' ? 'bg-rose-50/40' : '' }}" @if($reviewable) x-data="{ st: '{{ old("decisions.{$it->id}.status", 'approved') }}' }" @endif>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-800 {{ $it->status === 'rejected' ? 'line-through text-gray-400' : '' }}">
                                {{ $it->category_label }}
                                @if($it->description)<span class="font-normal text-gray-500">· {{ $it->description }}</span>@endif
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $it->item_date->translatedFormat('d M Y') }}
                                @if($it->isFuel() && $it->quantity)
                                    · {{ $qty($it->quantity) }} {{ $it->unit_label }}
                                    @if($it->unit_price) × {{ $fmt($it->unit_price) }} @endif
                                @endif
                                @if($it->request) · #{{ $it->request->request_no }} {{ $it->request->destination }} @endif
                                @if($it->receipt_file)
                                    · <a href="{{ route('drms.private.image.viewer', $it->receipt_file) }}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-image"></i> Struk</a>
                                @endif
                                @if($it->isFuel())
                                    · <a href="{{ route('drms.fuel-logs.show', $it->source_id) }}" target="_blank" class="text-blue-600 hover:underline">Log BBM</a>
                                @endif
                            </p>
                            @if($it->status === 'rejected' && $it->reject_reason)
                                <p class="text-xs text-rose-600 mt-1"><i class="fas fa-circle-xmark"></i> Ditolak: {{ $it->reject_reason }}</p>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold {{ $it->status === 'rejected' ? 'line-through text-gray-400' : 'text-gray-800' }}">{{ $fmt($it->amount) }}</p>
                            @unless($reviewable)
                                <span class="drv-chip inline-flex mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $itemChip[$it->status] ?? '' }}">
                                    {{ \App\Models\Drms\ReimbursementItem::ITEM_STATUSES[$it->status] ?? $it->status }}
                                </span>
                            @endunless
                        </div>
                    </div>

                    @if($reviewable)
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <label class="flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border cursor-pointer"
                                   :class="st === 'approved' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'text-gray-500'">
                                <input type="radio" class="sr-only" name="decisions[{{ $it->id }}][status]" value="approved" x-model="st"> <i class="fas fa-check"></i> Setujui
                            </label>
                            <label class="flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg border cursor-pointer"
                                   :class="st === 'rejected' ? 'border-rose-500 bg-rose-50 text-rose-700' : 'text-gray-500'">
                                <input type="radio" class="sr-only" name="decisions[{{ $it->id }}][status]" value="rejected" x-model="st"> <i class="fas fa-xmark"></i> Tolak
                            </label>
                            <input type="text" name="decisions[{{ $it->id }}][reason]" maxlength="255" x-show="st === 'rejected'" x-cloak
                                   :required="st === 'rejected'" value="{{ old("decisions.{$it->id}.reason") }}"
                                   class="review-reason flex-1 min-w-[180px] border border-rose-200 rounded-lg px-2 py-1.5 text-xs" placeholder="Alasan ditolak (wajib)">
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
