<?php

namespace App\Http\Middleware;

use App\Models\Management\Token;
use App\Services\Token\TokenUsageService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthenticateDataApi
{
    public const string TOKEN_ID_ATTRIBUTE = 'data_api.token_id';

    /** Rejected tokens one address may send per minute. */
    private const int UNKNOWN_TOKEN_LIMIT = 60;

    /** The `tokens.token` column width; anything longer cannot be a token. */
    private const int MAX_TOKEN_LENGTH = 150;

    /**
     * Delivery surface (path segment after api/v1) → ability resource.
     * Search, sitemaps and breadcrumbs all read content, so they share
     * the `contents` grant.
     */
    protected const array RESOURCE_MAP = [
        'contents' => 'contents',
        'breadcrumbs' => 'contents',
        'search' => 'contents',
        'sitemap' => 'contents',
        'sitemaps' => 'contents',
        'redirects' => 'redirects',
        'spaces' => 'spaces',
        'blocks' => 'blocks',
        'datasources' => 'data_sources',
        'iconify' => 'icons',
    ];

    /**
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next)
    {
        $start = now();
        $plainTextToken = $request->query('token');
        if (! $plainTextToken) {
            throw new AuthenticationException('No API token provided');
        }

        // The route throttle runs after this middleware and is keyed on the
        // token, so requests with an unknown token would otherwise cost a
        // lookup each without any limit.
        $failures = 'api|unknown-token|'.$request->ip();
        if (RateLimiter::tooManyAttempts($failures, self::UNKNOWN_TOKEN_LIMIT)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($failures));
        }

        $usageService = app(abstract: TokenUsageService::class);
        try {
            $token = $this->validateToken($plainTextToken);
            $this->authorizeRequest($request, $token);

            // Last, so a request the token may not make does not use up its limit.
            if (! $usageService->consumeExecution($token)) {
                throw new UnauthorizedHttpException('Bearer', 'Token usage limit exceeded');
            }
        } catch (UnauthorizedHttpException $e) {
            RateLimiter::hit($failures);

            throw $e;
        }
        $request->attributes->set(self::TOKEN_ID_ATTRIBUTE, $token->id);
        app()->offsetSet('currentSpace', $token->space);

        $execution = $usageService->startExecution($token, $start);

        try {
            $response = $next($request);
            $usageService->completeExecution($execution);

            return $response;
        } catch (\Throwable $e) {
            $usageService->failExecution($execution, $e);
            throw $e;
        }
    }

    /**
     * Tokens issued before ability enforcement were grandfathered to
     * `*:read` + `*:preview` by migration, so nothing that worked keeps
     * working by accident here — an explicit grant is always required.
     */
    protected function authorizeRequest(Request $request, Token $token): void
    {
        $resource = self::RESOURCE_MAP[$request->segment(3)] ?? null;

        // Unknown surfaces require an unrestricted read grant so a future
        // route can never silently widen a resource-scoped token.
        $canRead = $resource === null
            ? $token->hasAbility('*', 'read')
            : $token->hasAbility($resource, 'read');

        if (! $canRead) {
            throw new AccessDeniedHttpException('Token lacks read access to this resource');
        }

        // Anything but the published scope exposes unreleased versions and
        // needs the dedicated preview grant.
        if ($request->input('vid', 'published') !== 'published'
            && ! $token->hasAbility($resource ?? '*', 'preview')) {
            throw new AccessDeniedHttpException('Token lacks preview access to unpublished versions');
        }
    }

    protected function validateToken(mixed $plainTextToken): Token
    {
        // Checked here, inside the failure count: an array or an oversized
        // or non-ASCII value is a bad token like any other, not a 500.
        if (! \is_string($plainTextToken)
            || \strlen($plainTextToken) > self::MAX_TOKEN_LENGTH
            || ! mb_check_encoding($plainTextToken, 'ASCII')) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid or expired api token');
        }

        $token = Token::findValidToken($plainTextToken);
        if (! $token) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid or expired api token');
        }

        if ($token->space->state !== 'live') {
            throw new NotFoundHttpException;
        }

        return $token;
    }
}
