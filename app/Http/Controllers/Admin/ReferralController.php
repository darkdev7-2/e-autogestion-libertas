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
        return view('admin.referrals.index', [
            'sponsorships' => $this->referralService->paginateForAdmin($request->only([
                'search',
                'status',
                'date_from',
                'date_to',
            ])),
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
