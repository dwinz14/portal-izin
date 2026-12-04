<?php

namespace App\Notifications;

use App\Channels\WhatsAppChannel;
use App\DTOs\WhatsAppMessage;
use App\Models\ApprovalDelegation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Dikirim ke penerima saat atasan mencabut delegasi sebelum waktunya. */
class DelegationRevoked extends Notification implements ShouldQueue
{
    use Queueable;

    /** Maksimal percobaan kirim */
    public int $tries     = 3;

    /** Jeda retry eksponensial jika gagal: 60s → 120s → 300s */
    public array $backoff = [60, 120, 300];

    public function __construct(
        public string $delegatorName,
        public int $delegationId,
    ) {}

    public static function fromDelegation(ApprovalDelegation $delegation): self
    {
        $delegation->loadMissing(['delegator' => fn($q) => $q->withTrashed()]);

        return new self($delegation->delegator?->name ?? '-', $delegation->id);
    }

    public function via($notifiable): array
    {
        return ['database', WhatsAppChannel::class];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type'    => 'delegation_revoked',
            'title'   => 'Delegasi Dicabut',
            'message' => 'Delegasi approval dari ' . ucwords($this->delegatorName)
                . ' telah dicabut. Anda tidak lagi dapat memproses approval atas namanya.',
            'data'    => ['delegation_id' => $this->delegationId],
        ];
    }

    public function toWhatsApp($notifiable): WhatsAppMessage
    {
        return WhatsAppMessage::create(
            "DELEGASI DICABUT\n\n" .
                "Halo " . ucwords($notifiable->name) . ",\n" .
                "Delegasi approval dari " . ucwords($this->delegatorName) . " telah dicabut.\n" .
                "Anda tidak lagi dapat memproses approval atas namanya.\n"
        );
    }
}
