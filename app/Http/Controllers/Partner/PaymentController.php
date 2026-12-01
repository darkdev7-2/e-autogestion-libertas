<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewPartnerDashboard', User::class);
        $this->authorize('viewPartnerPortal', Payment::class);

        return view('partner.payments.index', [
            'payments' => $this->paymentService->paginateForPartner($request->user()),
        ]);
    }
}
