<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ReferralService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $referralService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasAppRole('client'), 403);

        return view('client.referrals.index', $this->referralService->getClientReferralDashboard($request->user()));
    }
}
