<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\EmailLoginChallenges;
use App\Support\ClientPhone;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientPhoneAccessController extends Controller implements HasMiddleware
{
    private const FLOW = EmailLoginChallenges::CLIENT_PHONE_SETUP;
    private const SESSION_KEY = 'client_login.phone_setup';

    public function __construct(private readonly EmailLoginChallenges $challenges) {}

    public static function middleware(): array
    {
        return [static function (Request $request, Closure $next) {
            if (! config('auth.client_sms_login')) {
                $request->session()->forget(self::SESSION_KEY);

                return redirect()->route('client.login')->with('status', __('client_phone.email_required'));
            }

            return $next($request);
        }];
    }

    public function create(): View
    {
        return view('auth.phone-access', ['confirm' => false]);
    }

    public function send(Request $request): RedirectResponse
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9 .()\-]+$/D']])['phone'];
        $phone = ClientPhone::normalize($phone);
        if (! preg_match('/^\+?[0-9]{8,19}$/D', $phone)) {
            return back()->withErrors(['phone' => __('client_phone.invalid_phone')]);
        }

        $this->challenges->cancel(self::FLOW, $request->session()->pull(self::SESSION_KEY));
        $request->session()->regenerate(true);
        $client = ClientPhone::find($phone);
        if ($client?->usesPhoneAccess() && $client->isActive()) {
            $id = $this->challenges->create(self::FLOW, $client);
            $request->session()->put(self::SESSION_KEY, $id);
            $this->challenges->send(self::FLOW, $id);
        }

        return redirect()->route('client.phone.code');
    }

    public function code(): View
    {
        return view('auth.phone-access', ['confirm' => true]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'confirmed', Password::defaults()->min(8)->mixedCase()->numbers()],
        ]);
        $client = $this->challenges->verify(self::FLOW, $request->session()->get(self::SESSION_KEY), $data['code']);
        if (! $client instanceof User || ! $client->usesPhoneAccess()) {
            return back()->withErrors(['code' => __('client_login_code.invalid')]);
        }

        $request->session()->forget(self::SESSION_KEY);
        $updated = DB::transaction(function () use ($client, $data): ?User {
            $current = User::lockForUpdate()->find($client->id);
            if (! $current || $this->challenges->stamp($current) !== $this->challenges->stamp($client)) {
                return null;
            }
            $current->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
                'phone_verified_at' => now(),
            ])->save();
            $current->tokens()->delete();
            return $current;
        });
        if (! $updated) {
            return back()->withErrors(['code' => __('client_login_code.expired')]);
        }
        event(new PasswordReset($updated));

        return redirect()->route('client.login')->with('status', __('client_phone.ready'));
    }
}
