<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Leave;
use App\Models\Position;
use App\Models\Office;
use App\Models\LeaveType;
use App\Exports\RekapCutiExport;
use Maatwebsite\Excel\Facades\Excel;

class RekapController extends Controller
{
    public function index(Request $request)
    {
        $positions = Position::all();
        $offices = Office::all();
        $leaveTypes = LeaveType::all();

        // Validasi input
        $validated = $request->validate([
            'position_id' => 'nullable|exists:positions,id',
            'office_id' => 'nullable|exists:offices,id',
            'leave_type_id' => 'nullable|exists:leave_types,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending_pengganti,pending_atasan,approved,rejected',
            'sort' => 'nullable|in:periode_desc,periode_asc,created_desc',
            'per_page' => 'nullable|integer|min:10|max:100'
        ]);

        $positionId = $validated['position_id'] ?? null;
        $officeId = $validated['office_id'] ?? null;
        $leaveTypeId = $validated['leave_type_id'] ?? null;
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $search = $validated['search'] ?? null;
        $status = $validated['status'] ?? null;
        $sort = $validated['sort'] ?? 'periode_desc';
        $perPage = $validated['per_page'] ?? 15;

        // Query optimized dengan select specific columns dan eager loading
        $query = Leave::select([
            'id',
            'user_id',
            'leave_type_id',
            'pengganti_id',
            'start_date',
            'end_date',
            'total_hari',
            'alasan',
            'proof_image',
            'status_final',
            'is_mendadak',
            'created_at'
        ])
            ->with([
                'user' => fn($q) => $q->withTrashed()->select('id', 'name', 'nik', 'position_id', 'office_id'),
                'user.position:id,nama_jabatan',
                'user.office:id,nama_kantor',
                'leaveType:id,name',
                'pengganti' => fn($q) => $q->withTrashed()->select('id', 'name'),
                'approvals.approver' => fn($q) => $q->withTrashed()->select('id', 'name'),
                'approvalHistories' => fn($q) => $q->whereNotNull('delegation_id')
                    ->with(['approver' => fn($a) => $a->withTrashed()->select('id', 'name')]),
            ]);

        // Apply filters
        if ($positionId) {
            $query->whereHas('user', function ($q) use ($positionId) {
                $q->withTrashed()->where('position_id', $positionId);
            });
        }

        if ($officeId) {
            $query->whereHas('user', function ($q) use ($officeId) {
                $q->withTrashed()->where('office_id', $officeId);
            });
        }

        if ($leaveTypeId) {
            $query->where('leave_type_id', $leaveTypeId);
        }

        if ($search) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->withTrashed()->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            });
        }

        match ($status) {
            'pending_pengganti' => $query->pendingAtPengganti(),
            'pending_atasan'    => $query->pendingAtAtasan(),
            'approved', 'rejected' => $query->where('status_final', $status),
            default => null,
        };

        $query->inDateRange($startDate, $endDate);

        $leaves = $query
            ->orderByRekapSort($sort)
            ->paginate($perPage)
            ->withQueryString();

        return view('hrd.rekap', compact(
            'leaves',
            'positions',
            'offices',
            'leaveTypes',
            'positionId',
            'officeId',
            'leaveTypeId',
            'startDate',
            'endDate',
            'perPage',
            'search',
            'status',
            'sort'
        ));
    }

    public function export(Request $request)
    {
        $validated = $request->validate([
            'position_id' => 'nullable|exists:positions,id',
            'office_id' => 'nullable|exists:offices,id',
            'leave_type_id' => 'nullable|exists:leave_types,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending_pengganti,pending_atasan,approved,rejected',
            'sort' => 'nullable|in:periode_desc,periode_asc,created_desc',
        ]);

        $filename = 'rekap_cuti_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new RekapCutiExport($validated), $filename);
    }
}
