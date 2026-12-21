<?php

namespace App\Models\Memos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengingat memo pribadi: user memasang rentang tanggal sendiri untuk memo yang bisa dia lihat,
 * dan hanya dia yang diingatkan. Tidak dipasang = tidak ada notifikasi.
 * Selama rentang: tampil di sidebar + 1 email per hari, sampai ditandai selesai (done_at).
 * Hanya memo 'submitted' yang diingatkan.
 */
class MemoReminder extends Model
{
    /** Panjang rentang maksimal (hari), karena email dikirim tiap hari. */
    public const MAX_DAYS = 31;

    protected $table = 'memo_reminders';

    protected $fillable = ['memo_id', 'user_id', 'remind_from', 'remind_until', 'last_emailed_on', 'done_at'];

    protected $casts = [
        'remind_from' => 'date:Y-m-d',
        'remind_until' => 'date:Y-m-d',
        'last_emailed_on' => 'date:Y-m-d',
        'done_at' => 'datetime',
    ];

    public static function enabled(): bool
    {
        return (bool) config('memo.reminder');
    }

    public function memo()
    {
        return $this->belongsTo(Memos::class, 'memo_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Aturan validasi input rentang (form memo & halaman detail). */
    public static function rules(): array
    {
        return [
            'remind_from'  => 'nullable|date_format:Y-m-d|required_with:remind_until',
            'remind_until' => 'nullable|date_format:Y-m-d',
        ];
    }

    public static function messages(): array
    {
        return ['remind_from.required_with' => 'Isi tanggal mulai pengingat.'];
    }

    /** @return array{0:string,1:string}|null rentang dari input; "sampai" kosong = satu hari saja */
    public static function rangeFrom(?string $from, ?string $until): ?array
    {
        return $from ? [$from, $until ?: $from] : null;
    }

    /** @return array{0:string,1:string}|null rentang milik user untuk memo ini */
    public static function rangeFor(Memos $memo, ?int $userId): ?array
    {
        if (!static::enabled() || !$userId) {
            return null;
        }

        return static::where('memo_id', $memo->id)->where('user_id', $userId)->first()?->range();
    }

    /** @return array{0:string,1:string} */
    public function range(): array
    {
        return [$this->remind_from->toDateString(), $this->remind_until->toDateString()];
    }

    public function rangeLabel(): string
    {
        $from = $this->remind_from->locale('id')->translatedFormat('d M Y');
        $until = $this->remind_until->locale('id')->translatedFormat('d M Y');

        return $from === $until ? $from : "{$from} - {$until}";
    }

    /** Pasang, ubah, atau hapus ($range null) pengingat milik user. */
    public static function setFor(Memos $memo, int $userId, ?array $range): void
    {
        $key = ['memo_id' => $memo->id, 'user_id' => $userId];

        if (!$range) {
            static::where($key)->delete();
            return;
        }

        $reminder = static::firstOrNew($key);
        if ($reminder->exists && $reminder->range() === $range) {
            return;
        }

        // Rentang baru = aktif lagi. last_emailed_on dibiarkan supaya tidak dua email dalam sehari.
        $reminder->fill(['remind_from' => $range[0], 'remind_until' => $range[1], 'done_at' => null])->save();
    }

    /** Pesan error rentang; rentang lama yang tidak diubah selalu diterima. */
    public static function rangeError(?array $range, ?array $current = null): ?string
    {
        if (!$range || $range === $current) {
            return null;
        }

        [$from, $until] = $range;

        return match (true) {
            $until < $from => 'Tanggal sampai tidak boleh sebelum tanggal mulai pengingat.',
            $until < today()->toDateString() => 'Rentang pengingat sudah lewat. Pilih tanggal yang belum lewat.',
            Carbon::parse($from)->diffInDays(Carbon::parse($until)) >= self::MAX_DAYS
                => 'Rentang pengingat maksimal ' . self::MAX_DAYS . ' hari.',
            default => null,
        };
    }

    /** Pengingat milik user, selama memonya submitted dan masih boleh dia lihat. */
    public function scopeForUser($query, User $user)
    {
        return $query->where('user_id', $user->id)
            ->whereHas('memo', fn ($m) => $m->where('status', 'submitted')->viewable($user));
    }

    /** Hari ini di dalam rentang dan belum ditandai selesai. */
    public function scopeActive($query)
    {
        $today = today()->toDateString();

        return $query->whereNull('done_at')->where('remind_from', '<=', $today)->where('remind_until', '>=', $today);
    }

    public function scopeNotEmailedToday($query)
    {
        return $query->where(fn ($q) => $q->whereNull('last_emailed_on')
            ->orWhere('last_emailed_on', '<', today()->toDateString()));
    }

    /** Angka di sidebar. Gangguan pada pengingat tidak boleh mematikan halaman e-Memo. */
    public static function activeCount(?User $user): int
    {
        if (!$user || !static::enabled()) {
            return 0;
        }

        try {
            return static::forUser($user)->active()->count();
        } catch (\Throwable $e) {
            report($e);
            return 0;
        }
    }
}
