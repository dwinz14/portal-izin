<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApprovalDelegationRequest;
use App\Models\ApprovalDelegation;
use App\Services\ApprovalDelegationService;
use App\Services\DelegateEligibilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ApprovalDelegationController extends Controller
{
    public function __construct(
        private readonly DelegateEligibilityService $eligibility,
        private readonly ApprovalDelegationService $delegations,
    ) {}

    public function index()
    {
        Gate::authorize('viewAny', ApprovalDelegation::class);

        $user = Auth::user();
        // Penerima yang kemudian dihapus tetap tampil di riwayat
        $withDelegate = ['delegate' => fn($q) => $q->withTrashed()->with('position')];

        $current = ApprovalDelegation::query()
            ->where('delegator_id', $user->id)
            ->currentOrUpcoming()
            ->with($withDelegate)
            ->orderBy('start_date')
            ->get();

        $history = ApprovalDelegation::query()
            ->where('delegator_id', $user->id)
            ->past()
            ->with($withDelegate)
            ->latest('start_date')
            ->paginate(10);

        return view('delegations.index', compact('current', 'history'));
    }

    public function create()
    {
        Gate::authorize('create', ApprovalDelegation::class);

        $delegates = $this->eligibility->forDelegator(Auth::user());

        return view('delegations.create', compact('delegates'));
    }

    public function store(StoreApprovalDelegationRequest $request)
    {
        $this->delegations->create(Auth::user(), $request->validated());

        return redirect()->route('delegation.index')
            ->with('success', 'Delegasi berhasil dibuat.');
    }

    public function revoke(ApprovalDelegation $delegation)
    {
        Gate::authorize('revoke', $delegation);

        $this->delegations->revoke($delegation, Auth::user());

        return redirect()->route('delegation.index')
            ->with('success', 'Delegasi dicabut. Penerima tidak lagi dapat memproses approval atas nama Anda.');
    }
}
