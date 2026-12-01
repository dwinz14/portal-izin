<?php

namespace App\Policies;

use App\Models\ApprovalDelegation;
use App\Models\User;
use App\Services\ApprovalAuthority;
use Carbon\Carbon;

class ApprovalDelegationPolicy
{
    public function viewAny(User $user): bool
    {
        return app(ApprovalAuthority::class)->canDelegate($user);
    }

    public function create(User $user): bool
    {
        return app(ApprovalAuthority::class)->canDelegate($user);
    }

    /** Hanya atasan pemilik delegasi, dan hanya selama belum dicabut / belum berakhir. */
    public function revoke(User $user, ApprovalDelegation $delegation): bool
    {
        return (int) $delegation->delegator_id === (int) $user->id
            && $delegation->revoked_at === null
            && $delegation->end_date->gte(Carbon::today());
    }
}
