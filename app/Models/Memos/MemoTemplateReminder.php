<?php

namespace App\Models\Memos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pengingat rutin untuk pekerjaan berkala: user mengatur sendiri "dari tanggal X sampai Y" pada
 * template yang bisa dia pakai, tiap bulan atau hanya di bulan tertentu (kolom months, mis.
 * [1,4,7,10] = per 3 bulan; kosong = tiap bulan). Hanya dia yang diingatkan.
 * Selama rentang: tampil di sidebar + 1 email per hari, sampai ditandai selesai untuk bulan itu
 * (atau dia submit memo dari template tersebut). Bulan berikutnya aktif lagi sendiri.
 */
class MemoTemplateReminder extends Model
{
    protected $table = 'memo_template_reminders';

    protected $fillable = ['template_id', 'user_id', 'day_from', 'day_until', 'months', 'done_for', 'last_emailed_on'];

    public const MONTH_NAMES = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    protected $casts = [
        'day_from' => 'integer',
        'day_until' => 'integer',
        'months' => 'array',
        'done_for' => 'date:Y-m-d',
        'last_emailed_on' => 'date:Y-m-d',
    ];

    public static function enabled(): bool
    {
        return (bool) config('memo.reminder');
    }

    public function template()
    {
        return $this->belongsTo(MemoTemplate::class, 'template_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Tanggal $day pada bulan $month; bulan yang lebih pendek memakai hari terakhirnya. */
    private static function dayIn(Carbon $month, int $day): Carbon
    {
        return $month->copy()->startOfMonth()->day(min($day, $month->daysInMonth));
    }

    /** @return array{0:Carbon,1:Carbon} periode yang mulai di bulan $month */
    private function periodStartingIn(Carbon $month): array
    {
        $endMonth = $this->day_until >= $this->day_from ? $month : $month->copy()->startOfMonth()->addMonth();

        return [self::dayIn($month, $this->day_from), self::dayIn($endMonth, $this->day_until)];
    }

    /** Bulan yang dipilih (1-12). Kosong = tiap bulan. */
    public function monthList(): array
    {
        return collect($this->months ?? [])->map(fn ($m) => (int) $m)->filter(fn ($m) => $m >= 1 && $m <= 12)
            ->unique()->sort()->values()->all();
    }

    /** Periode pengingat boleh dimulai di bulan $month? */
    public function allowsMonth(Carbon $month): bool
    {
        $list = $this->monthList();

        return $list === [] || in_array($month->month, $list, true);
    }

    /** "Tiap bulan" atau "Jan, Apr, Jul, Okt". */
    public function monthsLabel(): string
    {
        $list = $this->monthList();

        return $list === [] ? 'Tiap bulan' : collect($list)->map(fn ($m) => self::MONTH_NAMES[$m])->implode(', ');
    }

    /** Tanggal mulai pengingat berikutnya (hari ini atau sesudahnya), untuk informasi di halaman pengaturan. */
    public function nextStart(): ?Carbon
    {
        $month = today()->startOfMonth();
        for ($i = 0; $i < 13; $i++, $month = $month->copy()->addMonth()) {
            if (!$this->allowsMonth($month)) {
                continue;
            }
            [$start] = $this->periodStartingIn($month);
            if ($start->gte(today())) {
                return $start;
            }
        }

        return null;
    }

    /** @return array{0:Carbon,1:Carbon}|null periode yang sedang berjalan hari ini */
    public function currentPeriod(): ?array
    {
        $thisMonth = today()->startOfMonth();

        foreach ([$thisMonth, $thisMonth->copy()->subMonth()] as $month) {
            if (!$this->allowsMonth($month)) {
                continue;
            }
            [$start, $end] = $this->periodStartingIn($month);
            if (today()->betweenIncluded($start, $end)) {
                return [$start, $end];
            }
        }

        return null;
    }

    /** Sedang dalam rentang dan belum selesai untuk periode ini. */
    public function isActive(): bool
    {
        $period = $this->currentPeriod();

        return $period !== null && $this->done_for?->toDateString() !== $period[0]->toDateString();
    }

    public function periodLabel(): string
    {
        $period = $this->currentPeriod();

        return $period
            ? collect($period)->map(fn ($d) => $d->locale('id')->translatedFormat('d M Y'))->unique()->implode(' - ')
            : '';
    }

    public function finishCurrentPeriod(): void
    {
        if ($period = $this->currentPeriod()) {
            $this->update(['done_for' => $period[0]->toDateString()]);
        }
    }

    /**
     * Pasang, ubah, atau hapus ($from null) pengingat milik user.
     * $months: bulan 1-12 tempat pengingat aktif; kosong atau ke-12 bulan = tiap bulan (disimpan null).
     */
    public static function setFor(MemoTemplate $template, int $userId, ?int $from, ?int $until, array $months = []): void
    {
        $key = ['template_id' => $template->id, 'user_id' => $userId];

        if (!$from) {
            static::where($key)->delete();
            return;
        }

        $reminder = static::firstOrNew($key);
        $months = collect($months)->map(fn ($m) => (int) $m)->filter(fn ($m) => $m >= 1 && $m <= 12)->unique()->sort()->values()->all();
        $reminder->fill([
            'day_from' => $from,
            'day_until' => $until ?: $from,
            'months' => (count($months) === 0 || count($months) === 12) ? null : $months,
        ]);
        if ($reminder->isDirty(['day_from', 'day_until', 'months'])) {
            $reminder->done_for = null;
        }
        $reminder->save();
    }

    /** Pengingat aktif milik user, untuk template yang masih boleh dia pakai. */
    public static function activeFor(User $user): Collection
    {
        $active = static::where('user_id', $user->id)->get()->filter->isActive();
        if ($active->isEmpty()) {
            return $active;
        }

        $templates = MemoTemplate::usableBy($user)->whereIn('id', $active->pluck('template_id'))->get()->keyBy('id');

        return $active->filter(fn ($r) => $templates->has($r->template_id))
            ->each(fn ($r) => $r->setRelation('template', $templates[$r->template_id]))
            ->sortBy(fn ($r) => $r->currentPeriod()[1])->values();
    }

    /** Angka di sidebar. Gangguan pada pengingat tidak boleh mematikan halaman e-Memo. */
    public static function activeCount(?User $user): int
    {
        if (!$user || !static::enabled()) {
            return 0;
        }

        try {
            return static::activeFor($user)->count();
        } catch (\Throwable $e) {
            report($e);
            return 0;
        }
    }

    /** Memo dari template ini sudah di-submit: pekerjaan periode ini selesai. */
    public static function finishAfterSubmit(int $userId, ?int $templateId): void
    {
        if (!$templateId || !static::enabled()) {
            return;
        }

        try {
            static::where('user_id', $userId)->where('template_id', $templateId)->first()?->finishCurrentPeriod();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
