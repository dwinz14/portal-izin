<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDelegation;
use App\Services\DelegationMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Monitoring delegasi approval untuk HRD (baca-saja). */
class DelegationMonitoringController extends Controller
{
    public function __construct(private readonly DelegationMonitoringService $monitoring) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status'    => ['nullable', Rule::in(ApprovalDelegation::STATUSES)],
            'q'         => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('hrd.delegations.index', [
            'delegations' => $this->monitoring->paginate($filters),
            'summary'     => $this->monitoring->summary(),
            'filters'     => $filters,
        ]);
    }
}
