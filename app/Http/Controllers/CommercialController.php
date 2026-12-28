<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommercialRequest;
use App\Models\ActivityLog;
use App\Models\CommercialClientSubmission;
use App\Models\User;
use App\Services\CommercialAttributionService;
use App\Services\CommercialPerformanceService;
use App\Services\UserAdminService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CommercialController extends Controller
{
    public function __construct(
        private readonly CommercialAttributionService $attributions,
        private readonly CommercialPerformanceService $performance,
    ) {}

    public function dashboard(Request $request): View
    {
        $commercial = $request->user();
        abort_unless($commercial->isActive() && $commercial->isCommercialUser() && $commercial->commercial_code, 403);

        return $this->clients($request, $commercial, false);
    }

    public function index(Request $request): View
    {
        $period = $this->period($request);
        $perPage = config('libertas.admin_list_per_page');
        $search = $request->validate(['search' => ['nullable', 'string', 'max:255']])['search'] ?? '';
        $commercials = $this->performance->overview($period);

        if ($search !== '') {
            $commercials->where(fn (Builder $query) => $query
                ->whereLike('users.name', '%'.$search.'%')
                ->orWhereLike('users.commercial_code', '%'.$search.'%'));
        }

        return view('commercial.admin', [
            'period' => $period,
            'search' => $search,
            'totals' => $this->performance->totals($this->performance->clients($period)),
            'commercials' => $commercials->paginate($perPage)->withQueryString(),
            'pendingSubmissions' => CommercialClientSubmission::query()->whereNull('approved_at')->count(),
            'activeCommercials' => $this->attributions->activeCommercials()->orderBy('name')->get(['id', 'name', 'commercial_code']),
            'corrections' => ActivityLog::where('action', 'commercial_attribution_updated')->with('user')->latest('id')
                ->paginate($perPage, ['*'], 'historique')->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['commercialCreation' => true]);
    }

    public function store(StoreCommercialRequest $request, UserAdminService $accounts): RedirectResponse
    {
        $validated = $request->validated();

        $accounts->create(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            role: $validated['role'],
            phone: $validated['phone'] ?? null,
        );

        return redirect()->route('admin.users.index', ['role' => 'commercial'])
            ->with('success', __('commercial.account_created'));
    }

    public function show(Request $request, User $commercial): View
    {
        abort_unless($commercial->commercial_code, 404);

        return $this->clients($request, $commercial, true);
    }

    public function updateAttribution(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_email' => ['required', 'string', 'max:255', 'regex:/^(?:[^\s@]+@[^\s@]+|\+?[0-9 .()\-]{8,30})$/D'],
            'commercial_id' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->attributions->correct($request->user(), Str::lower($validated['client_email']), (int) $validated['commercial_id'] ?: null, $validated['reason']);

        return back()->with('success', __('commercial.correction_saved'));
    }

    private function clients(Request $request, User $commercial, bool $isAdmin): View
    {
        $period = $this->period($request);
        $clients = $this->performance->clients($period, $commercial);
        $overview = $request->routeIs('commercial.dashboard') && ! $request->hasAny(['du', 'au', 'page']);
        $totals = $this->performance->totals($clients);
        $clients->orderByDesc('clients.created_at')->orderByDesc('clients.id');

        return view($isAdmin ? 'commercial.admin-clients' : 'commercial.clients', [
            'commercial' => $commercial,
            'period' => $period,
            'overview' => $overview,
            'pendingSubmissions' => $overview ? CommercialClientSubmission::query()->where('commercial_id', $commercial->id)->whereNull('approved_at')->count() : 0,
            'filterUrl' => $isAdmin ? route('admin.commercials.show', $commercial) : route('commercial.clients.index'),
            'totals' => $totals,
            'clients' => $overview ? $clients->limit(5)->get() : $clients->paginate(config('libertas.admin_list_per_page'))->withQueryString(),
        ]);
    }

    private function period(Request $request): array
    {
        return $request->validate([
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d', ...($request->filled('du') ? ['after_or_equal:du'] : [])],
        ]);
    }
}
