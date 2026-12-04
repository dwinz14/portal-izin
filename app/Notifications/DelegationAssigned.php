<?php

namespace App\Notifications;

use App\Channels\WhatsAppChannel;
use App\DTOs\WhatsAppMessage;
use App\Models\ApprovalDelegation;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Dikirim ke penerima saat delegasi approval dibuat: "Anda ditunjuk ... (mulai/selesai)". */
class DelegationAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    /** Maksimal percobaan kirim */
    public int $tries     = 3;

    /** Jeda retry eksponensial jika gagal: 60s → 120s → 300s */
    public array $backoff = [60, 120, 300];

    public function __construct(
        public string $delegatorName,
        public string $startDate, // Y-m-d
        public string $endDate,   // Y-m-d
        public ?string $reason,
        public int $delegationId,
    ) {}

    public static function fromDelegation(ApprovalDelegation $delegation): self
    {
        $delegation->loadMissing(['delegator' => fn($q) => $q->withTrashed()]);

        return new self(
            $delegation->delegator?->name ?? '-',
            $delegation->start_date->toDateString(),
            $delegation->end_date->toDateString(),
            $delegation->reason,
            $delegation->id,
        );
    }

    public function via($notifiable): array
    {
        return ['database', WhatsAppChannel::class];
    }

    public function toDatabase($notifiable): array
    {
        $start = Carbon::parse($this->startDate)->isoFormat('D MMM Y');
        $end   = Carbon::parse($this->endDate)->isoFormat('D MMM Y');

        return [
            'type'    => 'delegation_assigned',
            'title'   => 'Anda Ditunjuk Menerima Delegasi',
            'message' => ucwords($this->delegatorName) . " mendelegasikan approval kepada anda: {$start} s/d {$end}.",
            'data'    => ['delegation_id' => $this->delegationId],
        ];
    }

    public function toWhatsApp($notifiable): WhatsAppMessage
    {
        $startC = Carbon::parse($this->startDate);
        $endC   = Carbon::parse($this->endDate);
        $days   = (int) $startC->diffInDays($endC) + 1;
        $reason = $this->reason ? "Alasan: \"{$this->reason}\"\n" : '';
        $name   = ucwords($this->delegatorName);

        return WhatsAppMessage::create(
            "DELEGASI APPROVAL\n\n" .
                "Halo " . ucwords($notifiable->name) . ",\n" .
                "Anda ditunjuk menerima delegasi approval dari {$name}.\n\n" .
                "Periode: " . $startC->isoFormat('D MMMM Y') . ' s/d ' . $endC->isoFormat('D MMMM Y') . " ({$days} hari)\n" .
                $reason . "\n" .
                "Selama periode ini anda dapat menyetujui, menolak, atau meminta revisi atas pengajuan " .
                "izin/cuti dan kehadiran yang ditujukan kepada {$name}. Tindakan approval anda tercatat atas nama {$name}.\n\n"
        );
    }
}
