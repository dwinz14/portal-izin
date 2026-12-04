<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\AttendanceRequest;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat yang menentukan SIAPA boleh bertindak atas sebuah approval.
 * Service ini hanya menjawab "siapa". Status pending dan urutan step tetap diperiksa di controller.
 */
class ApprovalAuthority
{
    /**
     * ID atasan yang saat ini mendelegasikan approval-nya ke $user.
     *
     * @return int[]
     */
    public function delegatedPrincipalIds(User $user, ?Carbon $on = null): array
    {
        return ApprovalDelegation::query()
            ->active($on)
            ->where('delegate_id', $user->id)
            ->pluck('delegator_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** Delegasi aktif milik atasan ini (untuk label "didelegasikan ke ..." di dropdown atasan). */
    public function activeDelegationFor(User|int $delegator, ?Carbon $on = null): ?ApprovalDelegation
    {
        $id = $delegator instanceof User ? $delegator->id : $delegator;

        return ApprovalDelegation::query()
            ->active($on)
            ->where('delegator_id', $id)
            ->with('delegate')
            ->latest('start_date')
            ->first();
    }

    /** Apakah $user sedang menerima delegasi (untuk menu dinamis). */
    public function hasIncomingDelegation(User $user, ?Carbon $on = null): bool
    {
        return $this->delegatedPrincipalIds($user, $on) !== [];
    }

    /** null = tidak berhak. Selain itu: konteks bertindak (langsung / atas nama). */
    public function resolveForApproval(User $actor, Approval $approval, ?Carbon $on = null): ?ActingContext
    {
        if ((int) $approval->approver_id === (int) $actor->id) {
            return ActingContext::direct();
        }

        $leave = $approval->leave;
        if (! $leave) {
            return null;
        }

        // Tidak boleh menyetujui pengajuannya sendiri
        if ((int) $leave->user_id === (int) $actor->id) {
            return null;
        }

        // Peran pengganti bersifat personal, tidak bisa didelegasikan
        if ($this->isPenggantiStep($approval, $leave)) {
            return null;
        }

        return $this->delegatedContext($actor, (int) $approval->approver_id, $on);
    }

    public function resolveForAttendance(User $actor, AttendanceRequest $request, ?Carbon $on = null): ?ActingContext
    {
        if ((int) $request->approver_id === (int) $actor->id) {
            return ActingContext::direct();
        }

        if ((int) $request->user_id === (int) $actor->id) {
            return null;
        }

        return $this->delegatedContext($actor, (int) $request->approver_id, $on);
    }

    public function canActOnApproval(User $actor, Approval $approval, ?Carbon $on = null): bool
    {
        return $this->resolveForApproval($actor, $approval, $on) !== null;
    }

    public function canActOnAttendance(User $actor, AttendanceRequest $request, ?Carbon $on = null): bool
    {
        return $this->resolveForAttendance($actor, $request, $on) !== null;
    }

    /** Step 1 yang approver-nya adalah pengganti cuti = peran pengganti (bukan atasan). */
    public function isPenggantiStep(Approval $approval, Leave $leave): bool
    {
        return $leave->pengganti_id !== null
            && (int) $approval->step === 1
            && (int) $approval->approver_id === (int) $leave->pengganti_id;
    }

    private function delegatedContext(User $actor, int $principalId, ?Carbon $on): ?ActingContext
    {
        $delegation = ApprovalDelegation::query()
            ->active($on)
            ->where('delegator_id', $principalId)
            ->where('delegate_id', $actor->id)
            ->first();

        return $delegation ? ActingContext::delegated($delegation) : null;
    }

    /** Apakah role user ini boleh mendelegasikan approval (config/delegation.php). */
    public function canDelegate(User $user): bool
    {
        $role = $user->role instanceof \BackedEnum ? $user->role->value : $user->role;

        return in_array($role, config('delegation.delegator_roles', []), true);
    }

    /**
     * Delegasi aktif untuk banyak atasan sekaligus (tanpa N+1), dikunci per delegator_id.
     * Aturan "tidak tumpang tindih" menjamin paling banyak satu delegasi aktif per atasan.
     *
     * @param  iterable<int>  $delegatorIds
     * @return Collection<int, \App\Models\ApprovalDelegation>
     */
    public function activeDelegationsForMany(iterable $delegatorIds, ?Carbon $on = null): Collection
    {
        $ids = collect($delegatorIds)->filter()->unique()->values()->all();

        if ($ids === []) {
            return collect();
        }

        return ApprovalDelegation::query()
            ->active($on)
            ->whereIn('delegator_id', $ids)
            ->with('delegate')
            ->orderBy('start_date')
            ->get()
            ->keyBy('delegator_id');
    }

    /**
     * Delegasi aktif yang DITERIMA $user (untuk banner di halaman approval).
     *
     * @return Collection<int, \App\Models\ApprovalDelegation>
     */
    public function incomingDelegations(User $user, ?Carbon $on = null): Collection
    {
        return ApprovalDelegation::query()
            ->active($on)
            ->where('delegate_id', $user->id)
            ->with('delegator')
            ->orderBy('end_date')
            ->get();
    }

    /**
     * Penerima delegasi aktif milik seorang atasan (kosong bila tidak ada).
     *
     * @return Collection<int, User>
     */
    public function activeDelegatesOf(User|int $principal, ?Carbon $on = null): Collection
    {
        $id = $principal instanceof User ? $principal->id : $principal;

        return ApprovalDelegation::query()
            ->active($on)
            ->where('delegator_id', $id)
            ->with('delegate')
            ->get()
            ->pluck('delegate')
            ->filter()
            ->values();
    }
}
