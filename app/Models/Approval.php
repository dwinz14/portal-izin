<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Services\ApprovalAuthority;

class Approval extends Model
{
    use HasFactory;

    protected $fillable = [
        'leave_id',
        'approver_id',
        'step',
        'status',
        'revised_start_date',
        'revised_end_date',
        'revised_total_hari',
        'revised_at'
    ];

    protected $casts = [
        'revised_start_date' => 'date',
        'revised_end_date' => 'date',
        'revised_at' => 'datetime',
    ];


    public function leave()
    {
        return $this->belongsTo(Leave::class);
    }
    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
    public function scopePendingActionableBy(Builder $query, User $user): Builder
    {
        return $query->actionableBy($user)
            ->where('approvals.status', 'pending')
            ->whereHas('leave.user');
    }
    public function scopeActionableBy(Builder $query, User $user): Builder
    {
        $delegated = app(ApprovalAuthority::class)->delegatedPrincipalIds($user);

        return $query->where(function (Builder $q) use ($user, $delegated) {
            $q->where('approvals.approver_id', $user->id);

            if ($delegated !== []) {
                $q->orWhere(function (Builder $d) use ($user, $delegated) {
                    $d->whereIn('approvals.approver_id', $delegated)
                        ->whereHas('leave', function (Builder $l) use ($user) {
                            $l->where('leaves.user_id', '!=', $user->id)
                                ->where(function (Builder $x) {
                                    // Bukan step "pengganti" (peran pengganti bersifat personal)
                                    $x->whereNull('leaves.pengganti_id')
                                        ->orWhere('approvals.step', '!=', 1)
                                        ->orWhereColumn('approvals.approver_id', '!=', 'leaves.pengganti_id');
                                });
                        });
                });
            }
        });
    }
    public function isFinalStep(): bool
    {
        return (int) $this->step === (int) $this->leave->approvals->max('step');
    }
}
