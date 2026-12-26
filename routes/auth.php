<?php

use App\Http\Controllers\Auth\BroadcastController;
use App\Http\Controllers\Auth\CreateOneTimeTokenController;
use App\Http\Controllers\Auth\DeleteTokenController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ImpersonationController;
use App\Http\Controllers\Auth\IssueTokenController;
use App\Http\Controllers\Auth\LoginOneTimeTokenController;
use App\Http\Controllers\Auth\PasskeyConfirmController;
use App\Http\Controllers\Auth\PasskeyLoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Auth\TwoFactorBackupCodesController;
use App\Http\Controllers\Auth\TwoFactorDisableController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\Auth\TwoFactorStatusController;
use App\Http\Controllers\Auth\TwoFactorVerifyController;

Route::post('register', RegisterController::class)
    ->middleware(['throttle:login', 'stateful'])
    ->name('register');

Route::post('token', IssueTokenController::class)
    ->middleware(['throttle:login', 'stateful'])
    ->name('token.login');

Route::post('social/2fa', [SocialLoginController::class, 'verifyTwoFactor'])
    ->middleware(['throttle:login', 'stateful'])
    ->name('social.2fa');

Route::delete('token', DeleteTokenController::class)
    ->middleware(['auth:sanctum', 'stateful'])
    ->name('token.logout');

Route::post('logout', DeleteTokenController::class)
    ->middleware(['auth:sanctum', 'stateful'])
    ->name('logout');

Route::post('impersonate', [ImpersonationController::class, 'store'])
    ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial'])
    ->name('impersonate.store');

Route::match(['get', 'post'], '/broadcast', BroadcastController::class)
    ->middleware(['auth:sanctum', 'stateful']);

Route::delete('impersonate', [ImpersonationController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'stateful'])
    ->name('impersonate.destroy');

Route::post('password/email', ForgotPasswordController::class)
    ->middleware('throttle:login')
    ->name('password.email');

Route::post('password/reset', ResetPasswordController::class)
    ->middleware('throttle:login')
    ->name('password.reset');

Route::post('one-time-token/create', CreateOneTimeTokenController::class)
    ->middleware('throttle:login')
    ->name('one-time-token.create');

Route::post('one-time-token/login', LoginOneTimeTokenController::class)
    ->middleware(['throttle:one-time', 'stateful'])
    ->name('one-time-token.login');

// The challenge of each ceremony lives in the session, so every passkey
// route is stateful. Confirming proves the signed-in owner is present and
// counts as the step-up for the `2fa` and `password` middleware for a few
// minutes (auth.passkeys.confirmation_window). Confirming sits in the `login`
// bucket, not `crucial`: an assertion cannot be guessed, and the action it
// unlocks already spends the user's `crucial` budget.
Route::group(['prefix' => 'passkeys'], function () {
    Route::post('login/options', [PasskeyLoginController::class, 'options'])
        ->middleware(['throttle:login', 'stateful'])
        ->name('passkeys.login.options');

    Route::post('login', [PasskeyLoginController::class, 'login'])
        ->middleware(['throttle:login', 'stateful'])
        ->name('passkeys.login');

    Route::post('confirm/options', [PasskeyConfirmController::class, 'options'])
        ->middleware(['auth:sanctum', 'stateful', 'throttle:login'])
        ->name('passkeys.confirm.options');

    Route::post('confirm', [PasskeyConfirmController::class, 'confirm'])
        ->middleware(['auth:sanctum', 'stateful', 'throttle:login'])
        ->name('passkeys.confirm');
});

Route::post('email/verify/send', [EmailVerificationController::class, 'send'])
    ->middleware(['auth:sanctum', 'stateful', 'throttle:login'])
    ->name('verification.send');

Route::group(['prefix' => '2fa'], function () {

    Route::get('status', TwoFactorStatusController::class)
        ->middleware(['auth:sanctum', 'stateful'])
        ->name('2fa.status');

    // Everything that changes which second factors work has to prove the
    // session belongs to the account owner, not merely that a session exists:
    // these endpoints hand out — or take away — the factor itself. An operator
    // inside an impersonation session is not the owner, so they are locked out
    // of all of them. Disabling and new backup codes need the password and
    // the current second factor: a stolen session or password alone must not
    // be enough to strip or replace the factor.
    Route::post('setup', [TwoFactorSetupController::class, 'start'])
        ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial', 'not-impersonating'])
        ->name('2fa.setup');

    Route::post('setup/confirm', [TwoFactorSetupController::class, 'confirm'])
        ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial', 'not-impersonating', 'password'])
        ->name('2fa.setup.confirm');

    Route::post('verify', TwoFactorVerifyController::class)
        ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial'])
        ->name('2fa.verify');

    Route::post('disable', TwoFactorDisableController::class)
        ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial', 'not-impersonating', 'password', '2fa:strict'])
        ->name('2fa.disable');

    Route::post('backup-codes/regenerate', [TwoFactorBackupCodesController::class, 'regenerate'])
        ->middleware(['auth:sanctum', 'stateful', 'throttle:crucial', 'not-impersonating', 'password', '2fa:strict'])
        ->name('2fa.backup-codes.regenerate');
});
