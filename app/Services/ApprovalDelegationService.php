<?php

namespace App\Services;

use App\Models\ApprovalDelegation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Notifications\DelegationAssigned;
use App\Notifications\DelegationRevoked;

class ApprovalDelegationService
{
    public function __construct(
        private readonly DelegateEligibilityService $eligibility,
        private readonly ApprovalAuthority $authority,
    ) {}

    /**
     * @param  array{delegate_id:int|string, start_date:string, end_date:string, reason?:?string}  $data
     *
     * @throws ValidationException
     */
    public function create(User $delegator, array $data): ApprovalDelegation
    {
        abort_unless($this->authority->canDelegate($delegator), 403);

        $delegation = DB::transaction(function () use ($delegator, $data) {
            // Kunci baris atasan: dua pembuatan bersamaan tidak boleh lolos cek tumpang tindih
            User::query()->whereKey($delegator->id)->lockForUpdate()->first();

            $delegateId = (int) $data['delegate_id'];

            if (! $this->eligibility->isEligible($delegator, $delegateId)) {
                throw ValidationException::withMessages([
                    'delegate_id' => 'Penerima delegasi harus user aktif di kantor Anda (atau grup kantor yang sama).',
                ]);
            }

            $overlaps = ApprovalDelegation::query()
                ->where('delegator_id', $delegator->id)
                ->whereNull('revoked_at')
                ->where('start_date', '<=', $data['end_date'])
                ->where('end_date', '>=', $data['start_date'])
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'start_date' => 'Periode ini bertumpuk dengan delegasi Anda yang lain. '
                        . 'Cabut delegasi tersebut atau pilih periode lain.',
                ]);
            }

            $delegation = ApprovalDelegation::create([
                'delegator_id' => $delegator->id,
                'delegate_id'  => $delegateId,
                'start_date'   => $data['start_date'],
                'end_date'     => $data['end_date'],
                'reason'       => $data['reason'] ?? null,
            ]);

            $delegate = User::findOrFail($delegateId);

            ActivityLogger::log(
                'delegation.created',
                'Mendelegasikan approval kepada ' . ucwords($delegate->name)
                    . ' (' . $delegation->start_date->format('d/m/Y') . ' s/d ' . $delegation->end_date->format('d/m/Y') . ')',
                $delegation,
                [
                    'penerima' => $delegate->name,
                    'mulai'    => $delegation->start_date->toDateString(),
                    'selesai'  => $delegation->end_date->toDateString(),
                    'alasan'   => $delegation->reason,
                ]
            );

            return $delegation;
        });

        $this->notifySafely($delegation->delegate_id, DelegationAssigned::fromDelegation($delegation));

        return $delegation;
    }

    /** Idempoten: delegasi yang sudah dicabut dibiarkan apa adanya. */
    public function revoke(ApprovalDelegation $delegation, User $actor): ApprovalDelegation
    {
        $revokedNow = false;

        $locked = DB::transaction(function () use ($delegation, $actor, &$revokedNow) {
            $locked = ApprovalDelegation::query()->lockForUpdate()->findOrFail($delegation->id);

            if ($locked->revoked_at !== null) {
                return $locked;
            }

            $locked->update(['revoked_at' => now()]);
            $revokedNow = true;

            $delegate = User::withTrashed()->find($locked->delegate_id);

            ActivityLogger::log(
                'delegation.revoked',
                'Mencabut delegasi approval kepada ' . ucwords($delegate?->name ?? '-'),
                $locked,
                [
                    'penerima'     => $delegate?->name,
                    'mulai'        => $locked->start_date->toDateString(),
                    'selesai'      => $locked->end_date->toDateString(),
                    'dicabut_oleh' => $actor->name,
                ]
            );

            return $locked;
        });

        if ($revokedNow) {
            $this->notifySafely($locked->delegate_id, DelegationRevoked::fromDelegation($locked));
        }

        return $locked;
    }

    /** Notifikasi hanyalah efek samping: kegagalannya dilaporkan, tidak menggagalkan aksi bisnis. */
    private function notifySafely(int $userId, $notification): void
    {
        try {
            // User yang sudah dihapus tidak perlu diberi tahu (find mengabaikan soft delete)
            User::find($userId)?->notify($notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
