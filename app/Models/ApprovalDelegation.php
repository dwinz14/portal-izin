<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalDelegation extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_ENDED     = 'ended';
    public const STATUS_REVOKED   = 'revoked';

    protected $fillable = [
        'delegator_id',
        'delegate_id',
        'start_date',
        'end_date',
        'reason',
        'revoked_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'revoked_at' => 'datetime',
    ];

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    /**
     * Delegasi yang berlaku pada tanggal $on (default: hari ini). Status dihitung dari tanggal, jadi berakhir otomatis tanpa job.
     */
    public function scopeActive(Builder $query, ?Carbon $on = null): Builder
    {
        $date = ($on ?? Carbon::today())->toDateString();

        return $query->whereNull('revoked_at')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->whereHas('delegate')
            ->whereHas('delegator', fn(Builder $q) => $q->whereIn('role', config('delegation.delegator_roles', [])));
    }

    /** Belum dicabut dan belum berakhir (terjadwal atau sedang berjalan). */
    public function scopeCurrentOrUpcoming(Builder $query, ?Carbon $on = null): Builder
    {
        return $query->whereNull('revoked_at')
            ->where('end_date', '>=', ($on ?? Carbon::today())->toDateString());
    }

    /** Kebalikannya: sudah dicabut atau sudah berakhir (riwayat). */
    public function scopePast(Builder $query, ?Carbon $on = null): Builder
    {
        $date = ($on ?? Carbon::today())->toDateString();

        return $query->where(function (Builder $q) use ($date) {
            $q->whereNotNull('revoked_at')->orWhere('end_date', '<', $date);
        });
    }

    /** Teks singkat untuk pilihan atasan */
    public function approverNote(): string
    {
        return 'delegasi ke ' . ucwords($this->delegate?->name ?? '-')
            . ' s/d ' . $this->end_date->format('d/m/Y');
    }

    /** Status untuk tampilan: scheduled | active | ended | revoked. */
    public function status(?Carbon $on = null): string
    {
        $today = ($on ?? Carbon::today())->copy()->startOfDay();

        if ($this->revoked_at) {
            return self::STATUS_REVOKED;
        }
        if ($today->lt($this->start_date)) {
            return self::STATUS_SCHEDULED;
        }
        if ($today->gt($this->end_date)) {
            return self::STATUS_ENDED;
        }

        return self::STATUS_ACTIVE;
    }
}
