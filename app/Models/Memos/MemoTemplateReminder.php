<?php

namespace App\Models\Memos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pengingat bulanan untuk pekerjaan rutin: user mengatur sendiri "tiap bulan dari tanggal X
 * sampai Y" pada template yang bisa dia pakai, dan hanya dia yang diingatkan.
 * Selama rentang: tampil di sidebar + 1 email per hari, sampai ditandai selesai untuk bulan itu
 * (atau dia submit memo dari template tersebut). Bulan berikutnya aktif lagi sendiri.
 */
class MemoTemplateReminder extends Model
{
    protected $table = 'memo_template_reminders';

    protected $fillable = ['template_id', 'user_id', 'day_from', 'day_until', 'done_for', 'last_emailed_on'];

    protected $casts = [
        'day_from' => 'integer',
        'day_until' => 'integer',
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

    /** @return array{0:Carbon,1:Carbon}|null periode yang sedang berjalan hari ini */
    public function currentPeriod(): ?array
    {
        $thisMonth = today()->startOfMonth();

        foreach ([$thisMonth, $thisMonth->copy()->subMonth()] as $month) {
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

    /** Pasang, ubah, atau hapus ($from null) pengingat milik user. */
    public static function setFor(MemoTemplate $template, int $userId, ?int $from, ?int $until): void
    {
        $key = ['template_id' => $template->id, 'user_id' => $userId];

        if (!$from) {
            static::where($key)->delete();
            return;
        }

        $reminder = static::firstOrNew($key);
        $reminder->fill(['day_from' => $from, 'day_until' => $until ?: $from]);
        if ($reminder->isDirty(['day_from', 'day_until'])) {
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

    /** Memo dari template ini sudah di-submit: pekerjaan bulan ini selesai. */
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
