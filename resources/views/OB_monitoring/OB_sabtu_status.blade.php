<span class="fd-chip {{ $l->sudahSubmit() ? '' : 'w' }}">{{ $l->sudahSubmit() ? 'Submit' : 'Draft' }}</span>
@if($l->gagal_count)<span class="fd-chip kadaluarsa">Sinkron gagal</span>@endif
