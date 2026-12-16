<?php

namespace App\Http\Controllers;

use App\Exports\RekapKehadiranExport;
use App\Models\AttendanceRequest;
use App\Models\Office;
use App\Models\Position;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReportController extends Controller
{
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'status'      => ['nullable', 'in:pending,approved,rejected'],
            'type'        => ['nullable', 'in:late_arrival,early_departure,leave_during_work,update_attendance'],
            'date_from'   => ['nullable', 'date'],
            'date_to'     => ['nullable', 'date', 'after_or_equal:date_from'],
            'office_id'   => ['nullable', 'exists:offices,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'search'      => ['nullable', 'string', 'max:100'],
            'sort'        => ['nullable', 'in:date_desc,date_asc,created_desc'],
            'per_page'    => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $sort    = $filters['sort'] ?? 'date_desc';
        $perPage = (int) ($filters['per_page'] ?? 15);

        $attendanceRequests = AttendanceRequest::with([
            'user' => fn($q) => $q->withTrashed(),
            'user.position',
            'user.office',
            'approver' => fn($q) => $q->withTrashed(),
            'actedBy',
        ])
            ->filterForReport($filters)
            ->orderByReportSort($sort)
            ->paginate($perPage)
            ->withQueryString();

        $typeLabels = AttendanceRequest::typeLabels();
        $offices    = Office::orderBy('nama_kantor')->get();
        $positions  = Position::orderBy('nama_jabatan')->get();

        return view('hrd.attendance', compact(
            'attendanceRequests',
            'typeLabels',
            'filters',
            'offices',
            'positions',
            'sort',
            'perPage',
        ));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);

        $filename = 'rekap_kehadiran_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new RekapKehadiranExport($filters), $filename);
    }
}
