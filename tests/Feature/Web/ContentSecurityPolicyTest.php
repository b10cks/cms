<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    #[Test]
    public function static_docs_can_load_their_bootstrap_and_same_origin_scripts_without_a_nonce(): void
    {
        $public = Storage::fake('docs-public');
        $public->put('docs/guide.html', '<script src="/docs/app.js"></script>');
        $this->app->usePublicPath($public->path(''));

        $response = $this->get('/docs/guide')->assertOk();
        $policy = (string) $response->headers->get('content-security-policy');

        $this->assertStringContainsString("script-src 'self' 'unsafe-inline'", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringNotContainsString('nonce-', $policy);
    }

    #[Test]
    public function the_console_runs_only_scripts_that_carry_this_requests_nonce(): void
    {
        $this->withoutVite();

        $response = $this->get('/')->assertOk();
        $policy = (string) $response->headers->get('content-security-policy');

        $this->assertMatchesRegularExpression("~script-src 'nonce-([A-Za-z0-9]{40})' 'strict-dynamic'~", $policy);
        preg_match("~'nonce-([A-Za-z0-9]+)'~", $policy, $match);

        foreach (["object-src 'none'", "base-uri 'none'", "frame-ancestors 'none'", "default-src 'self'"] as $directive) {
            $this->assertStringContainsString($directive, $policy);
        }
        $this->assertStringNotContainsString('unsafe-eval', $policy);

        $html = $response->getContent();
        $this->assertSame(substr_count($html, '<script'), substr_count($html, "<script nonce=\"{$match[1]}\""));
        $this->assertStringContainsString("<meta property=\"csp-nonce\" nonce=\"{$match[1]}\"", $html);

        $next = (string) $this->get('/')->headers->get('content-security-policy');
        $this->assertStringNotContainsString($match[1], $next);
    }
}
