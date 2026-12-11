<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\LeaveType;
use App\Enums\WorkSchedule;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const REPLACEMENT_REQUIRED = 'required';
    public const REPLACEMENT_OPTIONAL = 'optional';
    public const REPLACEMENT_NONE     = 'none';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nik',
        'pin',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'division_id',
        'position_id',
        'office_id',
        'tanggal_aktif_kerja',
        'last_login_at',
        'must_change_password',
        'gender',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Apakah role user termasuk salah satu dari $roles (mendukung atribut string maupun BackedEnum). */
    public function hasAnyRole(array $roles): bool
    {
        $role = $this->role instanceof \BackedEnum ? $this->role->value : $this->role;

        return in_array($role, $roles, true);
    }

    public function replacementRequirement(): string
    {
        $role = $this->role instanceof \BackedEnum ? $this->role->value : $this->role;
        $mode = config("approval_flow.replacement.{$role}");

        return match ($mode) {
            self::REPLACEMENT_REQUIRED, self::REPLACEMENT_OPTIONAL => $mode,
            null, self::REPLACEMENT_NONE                           => self::REPLACEMENT_NONE,
            default                                                => self::REPLACEMENT_REQUIRED,
        };
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function workSchedule(): WorkSchedule
    {
        return $this->position?->work_schedule ?? WorkSchedule::Weekday;
    }

    public function office()
    {
        return $this->belongsTo(Office::class);
    }

    public function userLeaveBalances()
    {
        return $this->hasMany(UserLeaveBalance::class);
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    public function attendanceRequests()
    {
        return $this->hasMany(AttendanceRequest::class);
    }

    public function attendanceApprovals()
    {
        return $this->hasMany(AttendanceRequest::class, 'approver_id');
    }

    public function masaKerjaTahun()
    {
        if (!$this->tanggal_aktif_kerja) return 0;

        return Carbon::parse($this->tanggal_aktif_kerja)->diffInYears(now());
    }

    public function masaKerjaTahunBulan()
    {
        if (!$this->tanggal_aktif_kerja) return 'Belum ditentukan';

        $startDate = Carbon::parse($this->tanggal_aktif_kerja);
        $now = now();

        $years = (int) $startDate->diffInYears($now);
        $months = (int) $startDate->diffInMonths($now) % 12;

        if ($years == 0 && $months == 0) {
            return 'Kurang dari 1 bulan';
        }

        $result = [];
        if ($years > 0) {
            $result[] = $years . ' tahun';
        }
        if ($months > 0) {
            $result[] = $months . ' bulan';
        }

        return implode(' ', $result);
    }

    public function eligibleForAnnualLeave()
    {
        $cutiTahunan = LeaveType::where('name', 'cuti tahunan')->first();
        if (!$cutiTahunan) return false;

        return $this->masaKerjaTahun() >= $cutiTahunan->min_years;
    }

    /**
     * Get annual leave balance for current year
     */
    public function getAnnualLeaveBalance()
    {
        $annualLeaveType = \App\Models\LeaveType::where('name', 'Cuti Tahunan')->first();
        if (!$annualLeaveType) {
            return 0;
        }

        $balance = $this->userLeaveBalances()
            ->where('leave_type_id', $annualLeaveType->id)
            ->where('year', now()->year)
            ->first();

        return $balance ? $balance->remaining : 0;
    }


    /**
     * Get the username field for authentication.
     */
    public function username()
    {
        return 'nik';
    }

    /**
     * Routing untuk WhatsApp notification channel.
     * Menormalisasi nomor HP ke format internasional Indonesia (628xxx).
     * Mengembalikan null jika nomor tidak ada atau tidak valid.
     */
    public function routeNotificationForWhatsApp(): ?string
    {
        if (empty($this->phone)) {
            return null;
        }

        // Hapus semua karakter bukan angka
        $phone = preg_replace('/[^0-9]/', '', $this->phone);

        // 0812xxx → 62812xxx
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        // Pastikan diawali 62
        if (! str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }

        // Validasi panjang: nomor Indonesia 10–15 digit setelah normalisasi
        return (strlen($phone) >= 10 && strlen($phone) <= 15) ? $phone : null;
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::deleting(function (User $user) {
            $user->userLeaveBalances()->delete();
        });
    }
}
