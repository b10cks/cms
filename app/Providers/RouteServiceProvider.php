<?php

namespace App\Providers;

use App\Http\Controllers\Web\SetupController;
use App\Http\Middleware\AuthenticateDataApi;
use App\Support\EditionGate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        // The Redis limiter does one EVAL per limit instead of 5 to 10 cache
        // round trips. Self-hosted file/database cache stores keep the plain one.
        $this->app->bind(ThrottleRequests::class, fn ($app) => config('cache.default') === 'redis'
            ? $app->make(ThrottleRequestsWithRedis::class)
            : new ThrottleRequests($app->make(\Illuminate\Cache\RateLimiter::class)));

        RateLimiter::for('mgmt', function (Request $request) {
            // MCP sub-requests are already throttled via the outer /mcp/v1 request.
            if ($request->attributes->get('mcp-internal')) {
                return Limit::none();
            }

            return Limit::perMinute((int) config('app.mgmt_rate_limit', 1000))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            // Clients read the revision before every render and the CDN holds
            // it for seconds only, so a throttled token would also fail the
            // renders whose content the CDN still serves. Answering costs no
            // more than the 429 would: the token lookup has already run.
            if ($request->routeIs('api.spaces.show')) {
                return Limit::none();
            }

            $tokenId = $request->attributes->get(AuthenticateDataApi::TOKEN_ID_ATTRIBUTE);

            if ($tokenId === null) {
                return Limit::perMinute(600)->by("api|ip|{$request->ip()}");
            }

            $perMinute = config('app.data_api_rate_limit');

            return [
                Limit::perMinute($perMinute)->by("api|token|{$tokenId}"),
                Limit::perMinute($perMinute * 2)->by("api|ip|{$request->ip()}"),
            ];
        });

        // The per-account limit is keyed on the address as the database matches
        // it (case-insensitive), and only exists when one was sent: the social
        // and SAML routes share this limiter and would otherwise all count
        // against one empty key.
        $emailLimit = static function (Request $request, string $name, int $perMinute): array {
            $email = Str::lower(trim((string) $request->input('email')));

            return $email === '' ? [] : [Limit::perMinute($perMinute)->by("{$name}|{$email}")];
        };

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(60)->by("login|{$request->ip()}"),
            ...$emailLimit($request, 'login', 5),
        ]);

        RateLimiter::for('one-time', fn (Request $request) => [
            Limit::perMinute(5)->by("one-time|{$request->ip()}"),
            ...$emailLimit($request, 'one-time', 1),
        ]);

        RateLimiter::for('shares', function (Request $request) {
            return Limit::perMinute(60)->by("shares|{$request->ip()}");
        });

        // Image previews load many-per-page from <img> tags, so they get a
        // higher ceiling than the JSON share endpoints.
        RateLimiter::for('share-previews', function (Request $request) {
            return Limit::perMinute(300)->by("share-previews|{$request->ip()}");
        });

        RateLimiter::for('share-unlock', function (Request $request) {
            return [
                Limit::perMinute(10)->by("share-unlock|{$request->ip()}"),
                Limit::perMinute(5)->by("share-unlock|{$request->route('token')}"),
            ];
        });

        // Media delivery is unauthenticated and each request can hold a worker
        // for the length of a transfer or a decode, so the ceiling sits well
        // above normal browsing — a content-heavy page pulls many assets at
        // once — while still bounding a flood.
        RateLimiter::for('ilum', function (Request $request) {
            return Limit::perMinute((int) config('ilum.rate_limit', 600))->by("ilum|{$request->ip()}");
        });

        RateLimiter::for('crucial', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // Invites are sent in batches (a bulk resend fires one request per
        // invite), so they get their own bucket instead of sharing the
        // credential-change limiter and blocking a password change.
        RateLimiter::for('invites', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // Work that costs provider money (AI) or a heavy job (exports, imports,
        // backups, zip builds) gets a bucket per user and one per space, far
        // below the general mgmt limit. Throttling runs before route binding,
        // so `space` is still the raw id here.
        $costly = static function (Request $request, string $name, int $perUser, int $perSpace): array {
            $space = $request->route('space') ?? $request->query('spaceId');
            $spaceId = $space instanceof Model ? (string) $space->getKey() : (is_string($space) ? $space : '');
            $limits = [Limit::perMinute($perUser)->by("{$name}|user|".($request->user()?->id ?: $request->ip()))];

            return $spaceId === '' ? $limits : [...$limits, Limit::perMinute($perSpace)->by("{$name}|space|{$spaceId}")];
        };

        RateLimiter::for('ai', fn (Request $request) => $costly($request, 'ai', 30, 120));
        RateLimiter::for('bulk', fn (Request $request) => $costly($request, 'bulk', 10, 30));

        $this->routes(function () {
            Route::prefix('auth/v1')
                ->middleware('api')
                ->name('auth.')
                ->group(base_path('routes/auth.php'));

            Route::middleware(['mgmt', 'auth:sanctum', 'verified'])
                ->prefix('mgmt/v1')
                ->name('mgmt.')
                ->group(base_path('routes/private_mgmt.php'));

            Route::middleware(['mgmt'])
                ->prefix('mgmt/v1')
                ->name('mgmt.')
                ->group(base_path('routes/public_mgmt.php'));

            Route::middleware(['auth.data', 'api'])
                ->prefix('api/v1')
                ->name('api.')
                ->group(base_path('routes/data_api.php'));

            // Webhook endpoints: no auth, each verifies its provider's signature.
            // Stripe billing callbacks only exist on the billed SaaS deployment.
            if (EditionGate::billingEnabled()) {
                Route::middleware(['api'])
                    ->prefix('webhooks')
                    ->name('webhooks.')
                    ->group(base_path('routes/webhooks.php'));
            }

            // One-shot installer for hosts without shell access; 404s unless
            // explicitly enabled and self-disarms after a successful run.
            // Deliberately outside the 'web' group: session/cookie encryption
            // would require the very APP_KEY this endpoint generates.
            Route::get('/setup', SetupController::class)->name('setup');

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::prefix('ilum')
                ->name('ilum.')
                ->group(base_path('routes/ilum.php'));
        });
    }
}
