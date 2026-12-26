<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline response headers for the whole application.
 *
 * The admin console is a session-authenticated SPA. `frame-ancestors 'none'`
 * stops any site from framing it and clickjacking a logged-in owner, and the
 * script policy means an HTML-injection bug cannot run script: only tags that
 * carry this request's nonce run, plus whatever they load (`strict-dynamic`
 * covers the Vite chunks and PostHog's lazy extensions).
 *
 * The other directives stay wide on purpose. Uploads go straight to each
 * space's own S3-compatible endpoint, previews frame whatever site an
 * environment names, and assets come from any CDN, so none of these can be
 * listed up front.
 *
 * Responses that need their own policy (the field-plugin sandbox, image
 * delivery, icon delivery) set `content-security-policy` themselves and are
 * left alone here.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        $headers->set('x-content-type-options', 'nosniff', false);
        $headers->set('referrer-policy', 'strict-origin-when-cross-origin', false);

        // A response that ships its own policy has already decided who may
        // frame it: the plugin sandbox is framed by the console on purpose,
        // and X-Frame-Options would override its frame-ancestors in browsers
        // that still honour the older header.
        if (! $headers->has('content-security-policy')) {
            $headers->set('content-security-policy', $this->policy($request, $response, $nonce));
            $headers->set('x-frame-options', 'DENY', false);
        }

        if ($request->isSecure()) {
            $headers->set('strict-transport-security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }

    private function policy(Request $request, Response $response, string $nonce): string
    {
        // VitePress builds the HTML and inline bootstrap scripts ahead of time.
        if ($request->routeIs('docs') && $response instanceof BinaryFileResponse) {
            return "frame-ancestors 'none'; object-src 'none'; base-uri 'none'; script-src 'self' 'unsafe-inline'";
        }

        // Laravel's debug error page runs its own inline script.
        if ($response->getStatusCode() >= 400 && config('app.debug')) {
            return "frame-ancestors 'none'";
        }

        // On an https page the browser blocks http and ws as mixed content
        // anyway (localhost aside); plain-http installs need them for their
        // own storage, previews and Reverb.
        $http = $request->isSecure() ? [] : ['http:'];
        $ws = $request->isSecure() ? [] : ['ws:'];
        $local = ['http://localhost:*', 'http://127.0.0.1:*'];

        // The asset CDN and, in development, the Vite dev server serve
        // stylesheets, fonts and images from another origin.
        $hot = Vite::isRunningHot() ? $this->origin(file_get_contents(Vite::hotFile())) : null;
        $extra = array_values(array_filter([$this->origin(config('app.asset_url')), $hot]));
        $hotSocket = $hot === null ? [] : [preg_replace('/^http/', 'ws', $hot)];

        $directives = [
            'default-src' => ["'self'"],
            // `'self' https:` only matter to browsers without strict-dynamic.
            'script-src' => ["'nonce-{$nonce}'", "'strict-dynamic'", "'self'", 'https:'],
            'style-src' => ["'self'", "'unsafe-inline'", ...$extra],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:', ...$http, ...$extra],
            'media-src' => ["'self'", 'data:', 'blob:', 'https:', ...$http, ...$extra],
            'font-src' => ["'self'", 'data:', ...$extra],
            'connect-src' => ["'self'", 'https:', 'wss:', ...$http, ...$ws, ...$local, ...$extra, ...$hotSocket],
            'frame-src' => ["'self'", 'https:', ...$http, ...$local],
            'worker-src' => ["'self'", 'blob:'],
            'object-src' => ["'none'"],
            'base-uri' => ["'none'"],
            'frame-ancestors' => ["'none'"],
        ];

        return implode('; ', array_map(
            static fn (string $name, array $sources): string => $name.' '.implode(' ', array_unique($sources)),
            array_keys($directives),
            $directives,
        ));
    }

    /** The scheme, host and port of a URL, as a CSP source. */
    private function origin(mixed $url): ?string
    {
        $parts = is_string($url) ? parse_url(trim($url)) : false;

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return "{$parts['scheme']}://{$parts['host']}".(isset($parts['port']) ? ":{$parts['port']}" : '');
    }
}
