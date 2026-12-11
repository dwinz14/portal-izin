<?php

namespace App\Http\Controllers;

use App\Helpers\LeaveHelper;
use App\Models\Approval;
use App\Notifications\LeaveRequestApproved;
use App\Notifications\LeaveRequestSubmitted;
use App\Notifications\LeaveFinalApproved;
use App\Models\ApprovalHistory;
use App\Models\User;
use App\Notifications\LeaveRequestRejected;
use App\Notifications\LeaveRequestRevisionRequested;
use App\Services\LeaveApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ActivityLogger;
use App\Services\ActingContext;
use App\Services\ApprovalAuthority;

class ApprovalController extends Controller
{
    public function index()
    {
        $incoming = app(ApprovalAuthority::class)->incomingDelegations(Auth::user());

        $approvals = Approval::with(['leave.user', 'leave.leaveType', 'leave.pengganti', 'leave.approvals', 'approver'])
            ->pendingActionableBy(Auth::user())
            ->whereNotExists(function ($query) {
                $query->select(\DB::raw(1))
                    ->from('approvals as a2')
                    ->whereColumn('a2.leave_id', 'approvals.leave_id')
                    ->whereColumn('a2.step', '<', 'approvals.step')
                    ->where('a2.status', '!=', 'approved');
            })
            ->get();

        return view('approvals.index', compact('approvals', 'incoming'));
    }

    public function history()
    {
        $userId = Auth::id();

        $histories = ApprovalHistory::with([
            'leave.user' => fn($q) => $q->withTrashed(),
            'leave.user.position',
            'leave.leaveType',
            'leave.approvals' => function ($query) {
                $query->orderBy('step');
            },
            'leave.approvals.approver' => fn($q) => $q->withTrashed(),
            // Hanya tindakan penerima delegasi, untuk keterangan di timeline
            'leave.approvalHistories' => fn($q) => $q->whereNotNull('delegation_id')
                ->with(['approver' => fn($a) => $a->withTrashed(), 'onBehalfOf']),
            'approver' => fn($q) => $q->withTrashed(),
            'onBehalfOf',
        ])
            // Tindakan saya sendiri, atau tindakan penerima delegasi atas nama saya
            ->where(function ($q) use ($userId) {
                $q->where('approved_by', $userId)->orWhere('on_behalf_of_id', $userId);
            })
            ->latest()
            ->paginate(10);

        return view('approvals.history', compact('histories'));
    }

    public function approve(Approval $approval, Request $request)
    {
        $context = $this->authorizeApproval($approval);
        $actorLabel = $context->actorLabel(Auth::user());

        $approval->update(['status' => 'approved']);

        ApprovalHistory::create([
            'leave_id'        => $approval->leave_id,
            'approved_by'     => Auth::id(),
            'role'            => Auth::user()->role,
            'step'            => $approval->step,
            'status'          => 'approved',
            'catatan'         => $request->input('catatan'),
            'on_behalf_of_id' => $context->onBehalfOfId(),
            'delegation_id'   => $context->delegationId(),
        ]);

        $leave = $approval->leave;
        $employee = $leave->user;

        // Beritahu pemohon bahwa step ini sudah disetujui
        $employee->notify(new LeaveRequestApproved($leave, $actorLabel, $request->input('catatan')));

        // Cek apakah masih ada step approval berikutnya
        $nextApproval = $leave->approvals()
            ->where('step', '>', $approval->step)
            ->orderBy('step')
            ->first();

        if ($nextApproval) {
            // Masih ada approver berikutnya, kirim notifikasi ke mereka
            $nextApprover = User::find($nextApproval->approver_id);
            if ($nextApprover) {
                $nextApprover->notify(new LeaveRequestSubmitted($leave));
            }
        } else {
            // Semua step selesai, lakukan final approval
            $this->finalApprove($leave);
        }

        ActivityLogger::log(
            'approval.leave_approved',
            'Menyetujui cuti ' . ucwords($employee->name) .
                ' — ' . ($leave->leaveType?->name ?? '') . ' (' . $leave->total_hari . ' hari)' .
                $context->descriptionSuffix(),
            $leave,
            [
                'pemohon'    => $employee->name,
                'jenis_cuti' => $leave->leaveType?->name,
                'total_hari' => $leave->total_hari,
                'step'       => $approval->step,
            ] + $context->logProperties()
        );

        return back()->with('success', 'Approval disetujui.');
    }

    public function requestRevision(Approval $approval, Request $request)
    {
        $context = $this->authorizeApproval($approval);
        $actorLabel = $context->actorLabel(Auth::user());

        $request->validate([
            'revised_start_date' => 'required|date',
            'revised_end_date' => 'required|date|after_or_equal:revised_start_date',
        ]);

        $revisedTotalHari = LeaveHelper::calculateWorkingDays(
            $request->revised_start_date,
            $request->revised_end_date,
            $approval->leave->leaveType->workScheduleFor($approval->leave->user)
        );

        // Update approval dengan data revisi
        $approval->update([
            'revised_start_date' => $request->revised_start_date,
            'revised_end_date' => $request->revised_end_date,
            'revised_total_hari' => $revisedTotalHari,
            'revised_at' => now(),
        ]);

        // Update leave status
        $approval->leave->update([
            'is_revision_pending' => true,
            'revision_by_approval_id' => $approval->id,
        ]);

        ApprovalHistory::create([
            'leave_id'        => $approval->leave_id,
            'approved_by'     => Auth::id(),
            'role'            => Auth::user()->role,
            'step'            => $approval->step,
            'status'          => 'revision_requested',
            'catatan'         => "Revisi tanggal: {$request->revised_start_date} s/d {$request->revised_end_date} ({$revisedTotalHari} hari)",
            'on_behalf_of_id' => $context->onBehalfOfId(),
            'delegation_id'   => $context->delegationId(),
        ]);

        // Kirim notifikasi ke pemohon
        $approval->leave->user->notify(new LeaveRequestRevisionRequested(
            $approval->leave,
            $actorLabel,
            $request->revised_start_date,
            $request->revised_end_date,
            $revisedTotalHari,
            "Revisi tanggal: {$request->revised_start_date} s/d {$request->revised_end_date} ({$revisedTotalHari} hari)"
        ));

        ActivityLogger::log(
            'approval.revision_requested',
            'Meminta revisi tanggal cuti ' . ucwords($approval->leave->user->name) .
                ' — usulan ' . \Carbon\Carbon::parse($request->revised_start_date)->format('d/m/Y') .
                ' s/d ' . \Carbon\Carbon::parse($request->revised_end_date)->format('d/m/Y') .
                ' (' . $revisedTotalHari . ' hari)' .
                $context->descriptionSuffix(),
            $approval->leave,
            [
                'pemohon'       => $approval->leave->user->name,
                'revised_start' => $request->revised_start_date,
                'revised_end'   => $request->revised_end_date,
                'revised_hari'  => $revisedTotalHari,
            ] + $context->logProperties()
        );

        return back()->with('success', 'Permintaan revisi tanggal telah dikirim ke pemohon.');
    }

    public function reject(Approval $approval, Request $request)
    {
        $context = $this->authorizeApproval($approval);
        $actorLabel = $context->actorLabel(Auth::user());

        $approval->update(['status' => 'rejected']);

        $approval->leave->update(['status_final' => 'rejected']);

        ApprovalHistory::create([
            'leave_id'        => $approval->leave_id,
            'approved_by'     => Auth::id(),
            'role'            => Auth::user()->role,
            'step'            => $approval->step,
            'status'          => 'rejected',
            'catatan'         => $request->input('catatan'),
            'on_behalf_of_id' => $context->onBehalfOfId(),
            'delegation_id'   => $context->delegationId(),
        ]);

        // Kirim notifikasi ke pemohon cuti
        $approval->leave->user->notify(new LeaveRequestRejected($approval->leave, $actorLabel, $request->input('catatan')));

        ActivityLogger::log(
            'approval.leave_rejected',
            'Menolak cuti ' . ucwords($approval->leave->user->name) .
                ' — ' . ($approval->leave->leaveType?->name ?? '') .
                $context->descriptionSuffix(),
            $approval->leave,
            [
                'pemohon'    => $approval->leave->user->name,
                'jenis_cuti' => $approval->leave->leaveType?->name,
                'catatan'    => $request->input('catatan'),
            ] + $context->logProperties()
        );

        return back()->with('success', 'Approval ditolak.');
    }

    // proteksi supaya hanya approver terkait yang bisa bertindak & tidak lompat step
    private function authorizeApproval(Approval $approval): ActingContext
    {
        $context = app(ApprovalAuthority::class)->resolveForApproval(Auth::user(), $approval);
        abort_if($context === null, 403);

        $prev = $approval->leave->approvals->where('step', '<', $approval->step);
        abort_unless($prev->every(fn($x) => $x->status === 'approved'), 403);
        abort_if($approval->status !== 'pending', 400);

        return $context;
    }

    private function finalApprove($leave)
    {
        app(LeaveApprovalService::class)->finalApprove($leave);
    }
}
