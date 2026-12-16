<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Services\ApprovalAuthority;

class AttendanceRequest extends Model
{
    use HasFactory;

    public const TYPE_LATE_ARRIVAL       = 'late_arrival';
    public const TYPE_EARLY_DEPARTURE    = 'early_departure';
    public const TYPE_LEAVE_DURING_WORK  = 'leave_during_work';
    public const TYPE_UPDATE_ATTENDANCE  = 'update_attendance';

    public const UPDATE_TYPE_CHECKIN_ONLY  = 'checkin_only';
    public const UPDATE_TYPE_CHECKOUT_ONLY = 'checkout_only';
    public const UPDATE_TYPE_BOTH          = 'both';

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPES = [
        self::TYPE_LATE_ARRIVAL,
        self::TYPE_EARLY_DEPARTURE,
        self::TYPE_LEAVE_DURING_WORK,
        self::TYPE_UPDATE_ATTENDANCE,
    ];

    public const UPDATE_TYPES = [
        self::UPDATE_TYPE_CHECKIN_ONLY,
        self::UPDATE_TYPE_CHECKOUT_ONLY,
        self::UPDATE_TYPE_BOTH,
    ];

    protected $fillable = [
        'user_id',
        'approver_id',
        'type',
        'update_type',
        'date',
        'start_time',
        'end_time',
        'reason',
        'proof_image',
        'status',
        'approved_at',
        'rejected_at',
        'approval_note',
        'rejection_reason',
        'acted_by_id',
        'delegation_id',
    ];

    protected $casts = [
        'date'        => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public static function typeLabels(): array
    {
        return [
            self::TYPE_LATE_ARRIVAL      => 'Datang Terlambat',
            self::TYPE_EARLY_DEPARTURE   => 'Pulang Lebih Awal',
            self::TYPE_LEAVE_DURING_WORK => 'Meninggalkan Pekerjaan',
            self::TYPE_UPDATE_ATTENDANCE => 'Update Absensi',
        ];
    }

    public static function updateTypeLabels(): array
    {
        return [
            self::UPDATE_TYPE_CHECKIN_ONLY  => 'Check-in Saja',
            self::UPDATE_TYPE_CHECKOUT_ONLY => 'Check-out Saja',
            self::UPDATE_TYPE_BOTH          => 'Check-in & Check-out',
        ];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /** Pelaku sebenarnya (bisa penerima delegasi). withTrashed untuk riwayat. */
    public function actedBy()
    {
        return $this->belongsTo(User::class, 'acted_by_id')->withTrashed();
    }

    public function delegation()
    {
        return $this->belongsTo(ApprovalDelegation::class, 'delegation_id');
    }

    public function isDelegated(): bool
    {
        return $this->delegation_id !== null;
    }

    public function scopePendingActionableBy(Builder $query, User $user): Builder
    {
        return $query->actionableBy($user)
            ->where('attendance_requests.status', self::STATUS_PENDING)
            ->whereHas('user');
    }

    public function scopeActionableBy(Builder $query, User $user): Builder
    {
        $delegated = app(ApprovalAuthority::class)->delegatedPrincipalIds($user);

        return $query->where(function (Builder $q) use ($user, $delegated) {
            $q->where('attendance_requests.approver_id', $user->id);

            if ($delegated !== []) {
                $q->orWhere(function (Builder $d) use ($user, $delegated) {
                    $d->whereIn('attendance_requests.approver_id', $delegated)
                        ->where('attendance_requests.user_id', '!=', $user->id);
                });
            }
        });
    }

    /**
     * Pengajuan kehadiran approved yang BOLEH dihapus oleh $user (atasan yang menyetujuinya).
     */
    public function scopeDeletableBy(Builder $query, User $user): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where('approver_id', $user->id);
    }

    public function scopeFilterForReport(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn(Builder $q, $v) => $q->where('status', $v))
            ->when($filters['type'] ?? null, fn(Builder $q, $v) => $q->where('type', $v))
            ->when($filters['date_from'] ?? null, fn(Builder $q, $v) => $q->whereDate('date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn(Builder $q, $v) => $q->whereDate('date', '<=', $v))
            ->when($filters['office_id'] ?? null, fn(Builder $q, $v) => $q->whereHas('user', fn($u) => $u->withTrashed()->where('office_id', $v)))
            ->when($filters['position_id'] ?? null, fn(Builder $q, $v) => $q->whereHas('user', fn($u) => $u->withTrashed()->where('position_id', $v)))
            ->when($filters['search'] ?? null, function (Builder $q, $search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->withTrashed()->where(function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
                });
            });
    }

    public function scopeOrderByReportSort(Builder $query, ?string $sort = 'date_desc'): Builder
    {
        return match ($sort) {
            'date_asc' => $query
                ->orderBy('date', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc'),
            'created_desc' => $query
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc'),
            default => $query
                ->orderBy('date', 'desc')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc'),
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    public function getUpdateTypeLabelAttribute(): string
    {
        return self::updateTypeLabels()[$this->update_type] ?? '-';
    }

    public function getFullTypeLabelAttribute(): string
    {
        return $this->type === self::TYPE_UPDATE_ATTENDANCE && $this->update_type
            ? "{$this->type_label} ({$this->update_type_label})"
            : $this->type_label;
    }

    public function getUpdateTimeDetailsAttribute(): array
    {
        if ($this->type !== self::TYPE_UPDATE_ATTENDANCE) {
            return [];
        }

        $checkIn  = ['key' => 'in',  'label' => 'Check-in',  'time' => $this->start_time ? substr($this->start_time, 0, 5) : null];
        $checkOut = ['key' => 'out', 'label' => 'Check-out', 'time' => $this->end_time ? substr($this->end_time, 0, 5) : null];

        return match ($this->update_type) {
            self::UPDATE_TYPE_CHECKIN_ONLY  => [$checkIn],
            self::UPDATE_TYPE_CHECKOUT_ONLY => [$checkOut],
            self::UPDATE_TYPE_BOTH          => [$checkIn, $checkOut],
            default                         => [],
        };
    }

    protected static function booted(): void
    {
        static::deleted(function (self $model) {
            app(\App\Services\ImageCompressionService::class)->delete($model->proof_image);
        });
    }
}
