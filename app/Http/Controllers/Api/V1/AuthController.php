<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Models\User;
use App\Services\Auth\ProfessionalLoginVerification;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends BaseController
{
    /**
     * Login api
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request, ProfessionalLoginVerification $verification): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $validator->safe()->only(['email', 'password']);
        $guard = Auth::guard('web');
        $valid = $guard->validate($credentials);
        $user = $guard->getLastAttempted();

        if (! $valid || ! $user instanceof User) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Compte suspendu.',
                'errors' => ['error' => 'Account suspended'],
            ], 403);
        }

        if ($user->hasAppRole('commercial')) {
            return response()->json(['message' => __('commercial.login')], 403);
        }

        $professional = $user->requiresProfessionalLoginCode();
        if ($professional) {
            $proof = Validator::make($request->only(['challenge', 'code']), [
                'code' => 'nullable|string|max:6',
                'challenge' => ['nullable', 'string', 'regex:/\A[a-zA-Z0-9]{48}\z/'],
            ]);
            if ($proof->fails()) {
                return response()->json(['message' => __('client_login_code.api_incomplete'), 'errors' => $proof->errors()], 422);
            }

            $result = $this->verifyProfessionalLogin($verification, $user, $proof->validated());
            if ($result instanceof JsonResponse) {
                return $result;
            }

            $user = $result;
        }

        if (config('hashing.rehash_on_login', true) && Hash::needsRehash($user->getAuthPassword())) {
            $newHash = Hash::make($credentials['password']);
            $updated = User::query()->whereKey($user->getKey())->where('password', $user->getAuthPassword())->update(['password' => $newHash]);
            if ($updated !== 1) {
                return response()->json(['message' => 'Invalid credentials'], 401);
            }

            $user->forceFill(['password' => $newHash])->syncOriginalAttribute('password');
        }

        $abilities = $professional ? [$verification->tokenAbility($user)] : ['*'];
        $expiresAt = $professional ? now()->addHours(12) : null;
        event(new Login('api', $user, false));

        return response()->json([
            'access_token' => $user->createToken('AutosurApp', $abilities, $expiresAt)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    private function verifyProfessionalLogin(ProfessionalLoginVerification $verification, User $user, #[\SensitiveParameter] array $input): User|JsonResponse
    {
        $challenge = $input['challenge'] ?? null;
        $code = $input['code'] ?? null;

        if ($challenge === null && $code === null) {
            $delivery = $verification->beginApi($user);
            if ($delivery['status'] === 'sent') {
                return response()->json([
                    'message' => __('client_login_code.api_sent'),
                    'code' => 'mfa_required',
                    'challenge' => $delivery['challenge'],
                ], 403);
            }

            return $this->professionalChallengeError($delivery['status']);
        }

        if ($challenge === null || $code === null) {
            return response()->json(['message' => __('client_login_code.api_incomplete'), 'code' => 'mfa_challenge_required'], 422);
        }

        $result = $verification->verifyApi($user, $challenge, $code);

        return is_string($result) ? $this->professionalChallengeError($result) : $result;
    }

    private function professionalChallengeError(string $error): JsonResponse
    {
        [$code, $status] = match ($error) {
            'verify_limited', 'send_wait', 'send_limited' => ['mfa_rate_limited', 429],
            'mail_failed' => ['mfa_delivery_failed', 503],
            'busy' => ['mfa_busy', 409],
            'expired' => ['mfa_challenge_expired', 422],
            default => ['mfa_invalid', 422],
        };

        return response()->json(['message' => __('client_login_code.'.$error), 'code' => $code], $status);
    }

    /**
     * Logout api
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if (! $token instanceof PersonalAccessToken) {
            return response()->json(['message' => 'A personal access token is required.'], 403);
        }

        $token->delete();

        return response()->json([
            'message' => 'Successfully logged out'
        ], 200);
    }
}
