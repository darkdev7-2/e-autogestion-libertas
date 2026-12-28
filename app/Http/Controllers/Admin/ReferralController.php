<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parrainage;
use App\Services\ReferralService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $referralService) {}

    public function index(Request $request): View
    {
        $filters = array_filter($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:pending,validated,rejected'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('date_from') ? ['after_or_equal:date_from'] : [])],
        ]), 'filled');
        $sponsorships = $this->referralService->paginateForAdmin($filters);

        return view('admin.referrals.index', [
            'sponsorships' => $sponsorships,
            'filters' => $filters,
            'statusCounts' => $this->referralService->statusCountsForAdmin($filters),
            'rewardPreviews' => $this->referralService->pendingRewardPreviews($sponsorships),
        ]);
    }

    public function validateSponsorship(Parrainage $parrainage): RedirectResponse
    {
        $this->referralService->validate($parrainage);

        return back()->with('success', __('Parrainage validé avec succès.'));
    }

    public function rejectSponsorship(Parrainage $parrainage): RedirectResponse
    {
        $this->referralService->reject($parrainage);

        return back()->with('success', __('Parrainage rejeté.'));
    }

    public function destroy(Parrainage $parrainage): RedirectResponse
    {
        $parrainage->delete();

        return back()->with('success', __('Parrainage supprimé.'));
    }
}
