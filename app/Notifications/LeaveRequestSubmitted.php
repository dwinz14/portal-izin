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
use App\Notifications\Concerns\MentionsOnBehalfOf;

class LeaveRequestSubmitted extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels, MentionsOnBehalfOf;

    /** Maksimal percobaan kirim */
    public int $tries     = 3;

    /** Jeda retry eksponensial jika gagal: 60s → 120s → 300s */
    public array $backoff = [60, 120, 300];

    public function __construct(public Leave $leave) {}

    public function via($notifiable): array
    {
        return ['database', WhatsAppChannel::class];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type'    => 'leave_request',
            'title'   => 'Pengajuan Baru',
            'message' => "Pengajuan izin/cuti dari {$this->leave->user->name} membutuhkan persetujuan anda{$this->onBehalfOfSuffix()}.",
            'data'    => ['leave_id' => $this->leave->id],
        ];
    }

    public function toWhatsApp($notifiable): WhatsAppMessage
    {
        $start = Carbon::parse($this->leave->start_date)->isoFormat('D MMMM Y');
        $end   = Carbon::parse($this->leave->end_date)->isoFormat('D MMMM Y');
        $penggantiLine = '';
        if ((int) $notifiable->id !== (int) $this->leave->pengganti_id) {
            $pengganti     = $this->leave->pengganti?->name;
            $penggantiLine = 'Pengganti: ' . ($pengganti ? ucwords($pengganti) : 'Tanpa pengganti') . "\n";
        }

        return WhatsAppMessage::create(
            "PENGAJUAN IZIN/CUTI BARU\n\n" .
                "Halo " . ucwords($notifiable->name) . ",\n" .
                $this->onBehalfOfLine() .
                "Ada pengajuan izin/cuti yang membutuhkan persetujuan anda:\n\n" .
                "Pemohon : " . ucwords($this->leave->user->name) . "\n" .
                "Jenis Cuti : " . ($this->leave->leaveType->name ?? '-') . "\n" .
                "Periode : {$start} s/d {$end}\n" .
                "Durasi : {$this->leave->total_hari} hari kerja\n" .
                $penggantiLine .
                "Alasan : \"{$this->leave->alasan}\"\n\n" .
                "Tinjau dan setujui di SIMIKA\n"
        );
    }
}
