<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Mengirim notifikasi "ada yang perlu disetujui" ke approver DAN penerima delegasi aktifnya.
 */
class ApproverNotifier
{
    public function __construct(private readonly ApprovalAuthority $authority) {}

    /**
     * @param  callable(?string): Notification  $make  menerima nama atasan yang diwakili
     *                                                  (null untuk approver sendiri)
     * @param  int|null  $exceptUserId  user yang tidak boleh ikut dikirimi (mis. pemohon sendiri,
     *                                  karena tidak boleh menyetujui pengajuannya sendiri)
     */
    public function notifyApprover(User $approver, callable $make, ?int $exceptUserId = null): void
    {
        $approver->notify($make(null));

        foreach ($this->authority->activeDelegatesOf($approver) as $delegate) {
            if ($exceptUserId !== null && (int) $delegate->id === $exceptUserId) {
                continue;
            }

            $delegate->notify($make($approver->name));
        }
    }
}
