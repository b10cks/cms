<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\ThrottlesStepUpVerification;
use App\Services\Auth\PasskeyService;
use App\Services\Auth\TwoFactorAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTotpVerification
{
    use ThrottlesStepUpVerification;

    public function __construct(
        private TwoFactorAuthService $twoFactorService,
        private PasskeyService $passkeys,
    ) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = auth()->user();

        if (! $user) {
            return response()->json([
                'message' => __('auth.unauthenticated'),
            ], 401);
        }

        // A passkey confirmation proves possession and user verification,
        // which covers both the TOTP code and the password.
        if ($this->passkeys->hasRecentConfirmation($request, $user)) {
            return $next($request);
        }

        if (! $user->hasEnabledTwoFactor()) {
            return $this->handlePasswordVerification($request, $next, $user);
        }

        if ($mode !== 'strict' && $this->twoFactorService->hasGracePeriod($request, $user)) {
            return $next($request);
        }

        $totpCode = $request->header('x-totp-code');

        if (! $totpCode) {
            return response()->json([
                'message' => __('auth.2fa_required'),
                'error_code' => 'TOTP_VERIFICATION_REQUIRED',
                'requires_2fa' => true,
            ], 423);
        }

        if ($lockout = $this->stepUpLockout($user, 'totp')) {
            return $lockout;
        }

        if (! $this->twoFactorService->verifyTotp($user, $totpCode)) {
            $this->recordStepUpFailure($user, 'totp');

            return response()->json([
                'message' => __('auth.invalid_2fa_code'),
                'error_code' => 'INVALID_TOTP_CODE',
            ], 403);
        }

        $this->clearStepUpAttempts($user, 'totp');
        $this->twoFactorService->setGracePeriod($request, $user, config('auth.2fa_grace_period', 30));

        return $next($request);
    }

    private function handlePasswordVerification(Request $request, Closure $next, $user): Response
    {
        $password = $request->header('x-password-confirmation');

        if (! $password) {
            return response()->json([
                'message' => __('auth.password_confirmation_required'),
                'error_code' => 'PASSWORD_CONFIRMATION_REQUIRED',
                'requires_password' => true,
            ], 423);
        }

        if ($lockout = $this->stepUpLockout($user, 'password')) {
            return $lockout;
        }

        if (! password_verify($password, $user->password)) {
            $this->recordStepUpFailure($user, 'password');

            return response()->json([
                'message' => __('auth.invalid_password'),
                'error_code' => 'INVALID_PASSWORD',
            ], 403);
        }

        $this->clearStepUpAttempts($user, 'password');

        return $next($request);
    }
}
