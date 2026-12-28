<?php

namespace App\Console\Commands;

use App\Models\Leave;
use App\Models\UserLeaveBalance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Perbaikan data: leave approved yang quota_year-nya salah (bug lama memakai
 * now()->year saat approval/deduct, bukan tahun tanggal MULAI cuti). Pindahkan
 * pemotongan saldo dari tahun yang salah ke tahun yang benar.
 */
class FixLeaveQuotaYear extends Command
{
    protected $signature = 'leaves:fix-quota-year {--dry-run : Tampilkan saja data yang akan diperbaiki, tanpa mengubah apapun}';

    protected $description = 'Perbaiki leaves.quota_year & saldo kuota yang salah tahun akibat bug lama (now()->year saat approval, bukan tahun tanggal cuti)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = Leave::query()
            ->where('status_final', 'approved')
            ->whereNotNull('quota_year')
            ->whereNotNull('start_date')
            ->with('leaveType:id,name,quota')
            ->get()
            ->filter(fn(Leave $leave) => (int) $leave->quota_year !== Carbon::parse($leave->start_date)->year);

        if ($candidates->isEmpty()) {
            $this->info('Tidak ada data leave dengan quota_year yang tidak sesuai. Tidak ada yang perlu diperbaiki.');
            return Command::SUCCESS;
        }

        $this->warn("Ditemukan {$candidates->count()} leave dengan quota_year tidak sesuai tanggal mulai cuti:");
        $this->table(
            ['ID', 'User ID', 'Jenis Cuti', 'Tanggal Mulai', 'quota_year (salah)', 'Harusnya', 'Hari'],
            $candidates->map(fn(Leave $l) => [
                $l->id,
                $l->user_id,
                $l->leaveType->name ?? '-',
                $l->start_date,
                $l->quota_year,
                Carbon::parse($l->start_date)->year,
                $l->total_hari,
            ])
        );

        if ($dryRun) {
            $this->comment('Mode --dry-run: tidak ada perubahan yang disimpan.');
            return Command::SUCCESS;
        }

        if (! $this->confirm('Lanjutkan perbaikan data di atas?', true)) {
            $this->comment('Dibatalkan.');
            return Command::SUCCESS;
        }

        $fixed = 0;
        $failed = 0;

        foreach ($candidates as $candidate) {
            try {
                DB::transaction(function () use ($candidate, &$fixed) {
                    $leave = Leave::whereKey($candidate->id)->lockForUpdate()->first();

                    $wrongYear   = (int) $leave->quota_year;
                    $correctYear = Carbon::parse($leave->start_date)->year;
                    $days        = (int) $leave->total_hari;

                    if ($wrongYear === $correctYear) {
                        return; // sudah dibenarkan proses lain
                    }

                    // 1) Kembalikan hari yang salah dipotong dari tahun yang salah.
                    $wrongBalance = UserLeaveBalance::where('user_id', $leave->user_id)
                        ->where('leave_type_id', $leave->leave_type_id)
                        ->where('year', $wrongYear)
                        ->lockForUpdate()
                        ->first();

                    if ($wrongBalance) {
                        $wrongBalance->update([
                            'used'      => max(0, $wrongBalance->used - $days),
                            'remaining' => $wrongBalance->remaining + $days,
                        ]);
                    } else {
                        Log::warning("FixLeaveQuotaYear: saldo tahun salah ({$wrongYear}) tidak ditemukan untuk leave #{$leave->id}, lanjut tanpa pengembalian.");
                    }

                    // 2) Potong dari tahun yang benar.
                    $correctBalance = UserLeaveBalance::where('user_id', $leave->user_id)
                        ->where('leave_type_id', $leave->leave_type_id)
                        ->where('year', $correctYear)
                        ->lockForUpdate()
                        ->first();

                    if (! $correctBalance) {
                        throw new \RuntimeException("Saldo kuota tahun {$correctYear} belum ada untuk user #{$leave->user_id} — generate kuota tahun {$correctYear} dulu sebelum menjalankan perbaikan ini.");
                    }

                    $correctBalance->update([
                        'used'      => $correctBalance->used + $days,
                        'remaining' => max(0, $correctBalance->remaining - $days),
                    ]);

                    // 3) Perbaiki quota_year pada leave itu sendiri.
                    $leave->forceFill(['quota_year' => $correctYear])->save();

                    Log::info("FixLeaveQuotaYear: leave #{$leave->id} dipindah dari tahun {$wrongYear} ke {$correctYear} ({$days} hari).");

                    $fixed++;
                });
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Leave #{$candidate->id} gagal diperbaiki: {$e->getMessage()}");
                Log::error("FixLeaveQuotaYear gagal untuk leave #{$candidate->id}: " . $e->getMessage());
            }
        }

        $this->info("Selesai. Berhasil diperbaiki: {$fixed}, gagal: {$failed}.");

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
