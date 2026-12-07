<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginOneTimeTokenController extends AuthController
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'email' => 'required|email:rfc,filter',
            'token' => 'required|string|min:6|max:6',
        ]);

        // Unknown email and wrong token return the same 401 so the endpoint
        // can't be used to tell whether an address is registered.
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response(['message' => __('auth.failed')], 401);
        }

        $cacheKey = 'user:' . $user->id . ':one-time-token';

        if (!$this->matchesIssuedToken((string) $request->input('token'), \Cache::get($cacheKey, []))) {
            return response(['message' => __('auth.failed')], 401);
        }

        Auth::guard('web')->login($user);

        if ($user->hasEnabledTwoFactor()) {
            $totpCode = $request->header('X-TOTP-Code');
            if (!$totpCode) {
                $this->logoutSession($request);

                return response()->json([
                    'message' => __('auth.2fa_required'),
                    'error_code' => 'TOTP_VERIFICATION_REQUIRED',
                    'requires_2fa' => true,
                ], 423);
            }

            if ($lockout = $this->totpLockoutResponse($user)) {
                $this->logoutSession($request);

                return $lockout;
            }

            if (!app(\App\Services\Auth\TwoFactorAuthService::class)->attemptTotp($user, $totpCode)) {
                $this->logoutSession($request);

                return response()->json([
                    'message' => __('auth.invalid_2fa_code'),
                    'error_code' => 'INVALID_TOTP_CODE',
                ], 403);
            }
        }

        $this->updateUserLogin($user);
        \Cache::delete($cacheKey);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'message' => __('auth.login_successful'),
        ]);
    }

    /**
     * Compares as strings in constant time. A loose in_array() let PHP coerce
     * the submitted value against the stored integers.
     *
     * @param  array<int, int|string>  $issued
     */
    private function matchesIssuedToken(string $token, array $issued): bool
    {
        $matched = false;
        foreach ($issued as $candidate) {
            $matched = hash_equals((string) $candidate, $token) || $matched;
        }

        return $matched;
    }
}
