<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->usesPhoneAccess(), 403);
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verification resend failed.', [
                'user_id' => $request->user()->id,
                'exception_type' => $exception::class,
            ]);

            return redirect()->route('verification.notice')
                ->with('warning', __('client_portal.verify_delivery_failed'));
        }

        return back()->with('status', 'verification-link-sent');
    }
}
