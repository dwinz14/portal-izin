<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use App\Notifications\AttendanceRequestApproved;
use App\Notifications\AttendanceRequestRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ActivityLogger;
use App\Services\ActingContext;
use App\Services\ApprovalAuthority;

class AttendanceApprovalController extends Controller
{
    public function index()
    {
        $attendanceRequests = AttendanceRequest::with(['user.position', 'user.office', 'approver'])
            ->pendingActionableBy(Auth::user())
            ->oldest()
            ->paginate(10);

        $incoming = app(ApprovalAuthority::class)->incomingDelegations(Auth::user());

        return view('attendance-approvals.index', compact('attendanceRequests', 'incoming'));
    }

    public function history()
    {
        $userId = Auth::id();

        $histories = AttendanceRequest::with([
            'user' => fn($q) => $q->withTrashed(),
            'user.position',
            'user.office',
            'approver' => fn($q) => $q->withTrashed(),
            'actedBy',
        ])
            // Pengajuan yang ditujukan ke saya, atau yang saya proses atas nama atasan
            ->where(function ($q) use ($userId) {
                $q->where('approver_id', $userId)->orWhere('acted_by_id', $userId);
            })
            ->whereIn('status', [AttendanceRequest::STATUS_APPROVED, AttendanceRequest::STATUS_REJECTED])
            ->latest('updated_at')
            ->paginate(10);

        return view('attendance-approvals.history', compact('histories'));
    }


    public function approve(AttendanceRequest $attendanceRequest, Request $request)
    {
        $context = $this->authorizeAttendanceApproval($attendanceRequest);

        $request->validate([
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $attendanceRequest->update([
            'status' => AttendanceRequest::STATUS_APPROVED,
            'approved_at' => now(),
            'approval_note' => $request->approval_note,
            'acted_by_id' => Auth::id(),
            'delegation_id' => $context->delegationId(),
        ]);

        $attendanceRequest->user?->notify(new AttendanceRequestApproved($attendanceRequest, $context->actorLabel(Auth::user())));

        ActivityLogger::log(
            'approval.attendance_approved',
            'Menyetujui ' . $attendanceRequest->type_label .
                ' — ' . ucwords($attendanceRequest->user?->name ?? '') .
                ' (' . \Carbon\Carbon::parse($attendanceRequest->date)->format('d/m/Y') . ')' .
                $context->descriptionSuffix(),
            $attendanceRequest,
            [
                'pemohon' => $attendanceRequest->user?->name,
                'type'    => $attendanceRequest->type_label,
                'date'    => $attendanceRequest->date,
            ] + $context->logProperties()
        );

        return back()->with('success', 'Pengajuan kehadiran disetujui.');
    }

    public function reject(AttendanceRequest $attendanceRequest, Request $request)
    {
        $context = $this->authorizeAttendanceApproval($attendanceRequest);

        $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $attendanceRequest->update([
            'status' => AttendanceRequest::STATUS_REJECTED,
            'rejected_at' => now(),
            'rejection_reason' => $request->rejection_reason,
            'acted_by_id' => Auth::id(),
            'delegation_id' => $context->delegationId(),
        ]);

        $attendanceRequest->user?->notify(new AttendanceRequestRejected($attendanceRequest, $context->actorLabel(Auth::user())));

        ActivityLogger::log(
            'approval.attendance_rejected',
            'Menolak ' . $attendanceRequest->type_label .
                ' — ' . ucwords($attendanceRequest->user?->name ?? '') .
                ' (' . \Carbon\Carbon::parse($attendanceRequest->date)->format('d/m/Y') . ')' .
                $context->descriptionSuffix(),
            $attendanceRequest,
            [
                'pemohon' => $attendanceRequest->user?->name,
                'type'    => $attendanceRequest->type_label,
                'date'    => $attendanceRequest->date,
                'alasan'  => $request->rejection_reason,
            ] + $context->logProperties()
        );

        return back()->with('success', 'Pengajuan kehadiran ditolak.');
    }

    private function authorizeAttendanceApproval(AttendanceRequest $attendanceRequest): ActingContext
    {
        $context = app(ApprovalAuthority::class)->resolveForAttendance(Auth::user(), $attendanceRequest);
        abort_if($context === null, 403);
        abort_if($attendanceRequest->status !== AttendanceRequest::STATUS_PENDING, 400);

        return $context;
    }
}
