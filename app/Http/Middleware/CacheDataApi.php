<?php

namespace App\Http\Middleware;

class CacheDataApi
{
    public const string TTL_ATTRIBUTE = 'api.cache.ttl';

    public const string TAGS_ATTRIBUTE = 'api.cache.tags';

    /** An upper bound in seconds that holds whatever TTL the controller sets. */
    public const string MAX_TTL_ATTRIBUTE = 'api.cache.max_ttl';

    /** What a shared cache must never keep: drafts, old versions and errors. */
    public const string UNCACHEABLE = 'private, no-store';

    public function handle($request, \Closure $next, $maxAge = 3600, $serverMaxAge = 86400, $staleWhileRevalidate = 60)
    {
        $response = $next($request);

        // Draft and version responses depend on the preview rights of the
        // token, and a cached error would outlive its cause, so neither may
        // sit in the CDN where the next request with the same URL gets it.
        if ($request->input('vid', 'published') !== 'published' || $response->getStatusCode() >= 400) {
            $response->headers->set('cache-control', self::UNCACHEABLE);
            $response->headers->remove('cache-tag');

            return $response;
        }

        $ttl = $request->attributes->get(self::TTL_ATTRIBUTE);
        if (\is_int($ttl)) {
            $maxAge = min((int) $maxAge, $ttl);
            $serverMaxAge = $ttl;
        }

        $maxTtl = $request->attributes->get(self::MAX_TTL_ATTRIBUTE);
        if (\is_int($maxTtl)) {
            $maxAge = min((int) $maxAge, $maxTtl);
            $serverMaxAge = min((int) $serverMaxAge, $maxTtl);
        }

        // A response that must not be reused must not be served stale either.
        $staleIfError = 86400;
        if ((int) $maxAge === 0 || (int) $serverMaxAge === 0) {
            $staleWhileRevalidate = 0;
            $staleIfError = 0;
        }

        $response->header(
            'cache-control',
            "public, max-age=$maxAge, s-maxage=$serverMaxAge, stale-while-revalidate=$staleWhileRevalidate, stale-if-error=$staleIfError"
        );

        $tags = $request->attributes->get(self::TAGS_ATTRIBUTE);
        if (\is_array($tags) && $tags !== []) {
            $response->header('cache-tag', implode(',', $tags));
        }

        return $response;
    }
}
