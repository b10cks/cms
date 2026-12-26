<?php

namespace App\Http;

use App\Http\Middleware\AcceptHeader;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\AuthenticateDataApi;
use App\Http\Middleware\CacheDataApi;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureRevision;
use App\Http\Middleware\EnsureRoot;
use App\Http\Middleware\EnsureSpaceMembership;
use App\Http\Middleware\HandleManagementCors;
use App\Http\Middleware\PreventDuringImpersonation;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RequirePasswordVerification;
use App\Http\Middleware\RequireTotpVerification;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustHosts;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\ValidateSignature;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Middleware\VersionHeader;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        TrustHosts::class,
        SecurityHeaders::class,
        VersionHeader::class,
        TrustProxies::class,
        HandleCors::class,
        HandleManagementCors::class,
        PreventRequestsDuringMaintenance::class,
        ValidatePostSize::class,
        ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            // The same session check the stateful API runs (see `mgmt`), so a
            // password change, "sign out everywhere" or a suspension also ends
            // the session on the web routes (social and SAML links, downloads).
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
        ],

        'mgmt' => [
            // Runs the session check configured as
            // `sanctum.middleware.authenticate_session` (AuthenticateSession):
            // it binds each session to the password hash it was created under,
            // so changing a password logs out every other browser, and to the
            // user's session epoch, so "sign out everywhere" and suspension end
            // every session. Running it inside the stateful pipeline covers the
            // stateful auth routes (2FA, broadcasting) too.
            EnsureFrontendRequestsAreStateful::class,
            ThrottleRequests::class.':mgmt',
            AcceptHeader::class,
            SubstituteBindings::class,
        ],

        'api' => [
            ThrottleRequests::class.':api',
            AcceptHeader::class,
            SubstituteBindings::class,
        ],

        // Public image delivery. Unauthenticated, and every distinct
        // transformation string forces a fresh decode at the origin, so it
        // needs a ceiling of its own.
        'ilum' => [
            ThrottleRequests::class.':ilum',
            SubstituteBindings::class,
        ],
    ];

    /**
     * Laravel's order, with the e-mail and space membership checks moved in
     * front of route model binding: a non-member must be turned away before
     * any `{content}` or `{asset}` is looked up in the space database, or the
     * 404 for a missing record tells them what exists there.
     *
     * @var array<int, class-string|string>
     */
    protected $middlewarePriority = [
        \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
        ThrottleRequests::class,
        \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class,
        \Illuminate\Contracts\Session\Middleware\AuthenticatesSessions::class,
        EnsureEmailIsVerified::class,
        EnsureSpaceMembership::class,
        SubstituteBindings::class,
        Authorize::class,
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => Authenticate::class,
        'auth.basic' => AuthenticateWithBasicAuth::class,
        'auth.session' => AuthenticateSession::class,
        'auth.data' => AuthenticateDataApi::class,
        'cache.data' => CacheDataApi::class,
        'cache.headers' => SetCacheHeaders::class,
        'can' => Authorize::class,
        'guest' => RedirectIfAuthenticated::class,
        'not-impersonating' => PreventDuringImpersonation::class,
        'signed' => ValidateSignature::class,
        'throttle' => ThrottleRequests::class,
        'verified' => EnsureEmailIsVerified::class,
        'revision' => EnsureRevision::class,
        'root' => EnsureRoot::class,
        'space.member' => EnsureSpaceMembership::class,
        '2fa' => RequireTotpVerification::class,
        'stateful' => EnsureFrontendRequestsAreStateful::class,
        'password' => RequirePasswordVerification::class,
    ];
}
