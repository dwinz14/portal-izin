<?php

namespace App\Notifications;

use App\Channels\WhatsAppChannel;
use App\DTOs\WhatsAppMessage;
use App\Models\Leave;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class PenggantiReleased extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Maksimal percobaan kirim */
    public int $tries     = 3;

    /** Jeda retry eksponensial jika gagal: 60s → 120s → 300s */
    public array $backoff = [60, 120, 300];

    public function __construct(
        public Leave  $leave,
        public string $atasanName,
        public string $newPenggantiName,
    ) {}

    public function via($notifiable): array
    {
        return ['database', WhatsAppChannel::class];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type'    => 'pengganti_released',
            'title'   => 'Tidak Lagi Menjadi Pengganti',
            'message' => "Anda tidak lagi menjadi pengganti untuk izin/cuti {$this->leave->user->name}. "
                . "Digantikan oleh {$this->newPenggantiName} atas keputusan {$this->atasanName}.",
            'data'    => ['leave_id' => $this->leave->id],
        ];
    }

    public function toWhatsApp($notifiable): WhatsAppMessage
    {
        $start = Carbon::parse($this->leave->start_date)->isoFormat('D MMMM Y');
        $end   = Carbon::parse($this->leave->end_date)->isoFormat('D MMMM Y');

        return WhatsAppMessage::create(
            "PERGANTIAN PENGGANTI CUTI\n\n" .
                "Halo " . ucwords($notifiable->name) . ",\n" .
                "Anda tidak lagi menjadi pengganti untuk izin/cuti berikut:\n\n" .
                "Pemohon: " . ucwords($this->leave->user->name) . "\n" .
                "Periode: {$start} s/d {$end}\n\n" .
                "Tugas pengganti ini telah dialihkan ke " . ucwords($this->newPenggantiName) .
                " atas keputusan " . ucwords($this->atasanName) . ".\n" .
                "Terima kasih atas kesediaan Anda sebelumnya.\n"
        );
    }
}
