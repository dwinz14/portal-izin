<?php

namespace App\Services;

use App\Models\Office;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menentukan siapa yang boleh menerima delegasi approval dari seorang atasan
 */
class DelegateEligibilityService
{
    /** @return Collection<int, User> */
    public function forDelegator(User $delegator): Collection
    {
        return $this->baseQuery($delegator)->with('position')->orderBy('name')->get();
    }

    public function isEligible(User $delegator, int $delegateId): bool
    {
        return $this->baseQuery($delegator)->whereKey($delegateId)->exists();
    }

    private function baseQuery(User $delegator): Builder
    {
        // Kantor kosong menghasilkan [] sehingga tidak ada kandidat (aman)
        $officeIds = Office::groupedOfficeIds($delegator->office_id);

        return User::query()
            ->where('id', '!=', $delegator->id)
            ->where('status', 'approved')
            ->whereIn('office_id', $officeIds);
    }
}
