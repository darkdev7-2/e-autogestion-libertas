<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = User::query()->where('email', $validated['email'])->first();
        $confirmedInvitation = false;

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user) use ($validated, &$confirmedInvitation): void {
                $confirmedInvitation = $this->updatePassword($user, $validated['password']);
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        $loginRoute = match (true) {
            $user?->isBackofficeUser() => 'admin.login',
            $user?->isCommercialUser() => 'commercial.login',
            default => 'client.login',
        };

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput(['email' => $validated['email']])->withErrors(['email' => __($status)]);
        }

        $response = redirect()->route($loginRoute)->with('status', __($status));

        return $confirmedInvitation
            ? $response->with('status', __('client_dashboard.invitation_completed'))->with('invitation_email', $validated['email'])
            : $response;
    }

    private function updatePassword(User $user, string $password): bool
    {
        [$account, $confirmedInvitation] = DB::transaction(function () use ($user, $password): array {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($account->email !== $user->email) {
                throw ValidationException::withMessages(['email' => __('passwords.user')]);
            }

            $confirmedInvitation = $account->hasAppRole('client') && $account->isActive() && ! $account->hasVerifiedEmail()
                && $account->approvedCommercialSubmission()->where('email', $account->email)->exists();
            $account->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
                ...($confirmedInvitation ? ['email_verified_at' => now()] : []),
            ])->save();

            return [$account, $confirmedInvitation];
        }, 3);

        event(new PasswordReset($account));
        if ($confirmedInvitation) {
            event(new Verified($account));
        }

        return $confirmedInvitation;
    }
}
