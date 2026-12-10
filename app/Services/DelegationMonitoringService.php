<?php

namespace App\Services;

use App\Models\ApprovalDelegation;
use App\Models\ApprovalHistory;
use App\Models\AttendanceRequest;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;

/** Data untuk halaman HRD "Monitoring Delegasi". Hanya membaca. */
class DelegationMonitoringService
{
    /**
     * Jumlah delegasi per status dalam satu query.
     *
     * @return array{total:int, active:int, scheduled:int, ended:int, revoked:int}
     */
    public function summary(?Carbon $on = null): array
    {
        $date = ($on ?? Carbon::today())->toDateString();

        $row = ApprovalDelegation::query()->toBase()->selectRaw(
            'COUNT(*) AS total,
             COALESCE(SUM(revoked_at IS NULL AND start_date <= ? AND end_date >= ?), 0) AS active,
             COALESCE(SUM(revoked_at IS NULL AND start_date > ?), 0) AS scheduled,
             COALESCE(SUM(revoked_at IS NULL AND end_date < ?), 0) AS ended,
             COALESCE(SUM(revoked_at IS NOT NULL), 0) AS revoked',
            [$date, $date, $date, $date]
        )->first();

        return array_map('intval', (array) $row);
    }

    /**
     * @param  array{status?:?string, q?:?string, date_from?:?string, date_to?:?string}  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $today = Carbon::today();
        $date  = $today->toDateString();

        $paginator = ApprovalDelegation::query()
            ->with([
                // withTrashed: riwayat tetap utuh walau atasan/penerima kemudian dihapus
                'delegator' => fn($q) => $q->withTrashed()->with(['position', 'office']),
                'delegate'  => fn($q) => $q->withTrashed()->with(['position', 'office']),
            ])
            ->when($filters['status'] ?? null, fn($q, $status) => $q->ofStatus($status, $today))
            ->when($filters['q'] ?? null, function ($q, $keyword) {
                // Escape wildcard LIKE agar input "%" atau "_" tidak dianggap pola
                $keyword = addcslashes($keyword, '%_\\');

                $q->where(function ($w) use ($keyword) {
                    $w->whereHas('delegator', fn($u) => $u->withTrashed()->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('delegate', fn($u) => $u->withTrashed()->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->overlapping($filters['date_from'] ?? null, $filters['date_to'] ?? null)
            // Aktif dulu, lalu terjadwal, lalu riwayat; di dalamnya yang terbaru lebih dulu
            ->orderByRaw(
                'CASE WHEN revoked_at IS NULL AND start_date <= ? AND end_date >= ? THEN 0
                      WHEN revoked_at IS NULL AND start_date > ? THEN 1
                      ELSE 2 END',
                [$date, $date, $date]
            )
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $this->attachActionCounts($paginator);

        return $paginator;
    }

    /** Jumlah tindakan yang diproses penerima per delegasi: 2 query untuk seluruh halaman. */
    private function attachActionCounts(LengthAwarePaginator $paginator): void
    {
        $ids = $paginator->getCollection()->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $leaveActions = ApprovalHistory::query()
            ->whereIn('delegation_id', $ids)
            ->selectRaw('delegation_id, COUNT(*) AS total')
            ->groupBy('delegation_id')
            ->pluck('total', 'delegation_id');

        $attendanceActions = AttendanceRequest::query()
            ->whereIn('delegation_id', $ids)
            ->selectRaw('delegation_id, COUNT(*) AS total')
            ->groupBy('delegation_id')
            ->pluck('total', 'delegation_id');

        $paginator->getCollection()->each(function (ApprovalDelegation $delegation) use ($leaveActions, $attendanceActions) {
            $delegation->setAttribute('leave_actions', (int) ($leaveActions[$delegation->id] ?? 0));
            $delegation->setAttribute('attendance_actions', (int) ($attendanceActions[$delegation->id] ?? 0));
        });
    }
}
