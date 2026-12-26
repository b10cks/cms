<?php

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\TrustHosts;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrustHostsTest extends TestCase
{
    #[Test]
    public function a_plain_hostname_is_trusted_whole_and_a_pattern_stays_a_pattern(): void
    {
        config(['app.url' => 'https://app.example.com', 'app.trusted_hosts' => 'cms.example.org, ^10\.0\.\d+\.\d+$']);

        $patterns = array_filter(app(TrustHosts::class)->hosts());
        $matches = static fn (string $host): bool => collect($patterns)->contains(
            static fn (string $pattern): bool => preg_match('{'.$pattern.'}i', $host) === 1,
        );

        $this->assertTrue($matches('cms.example.org'));
        $this->assertFalse($matches('cms.example.org.evil.test'));
        $this->assertFalse($matches('cmsXexample.org'));
        $this->assertTrue($matches('10.0.3.7'));
    }
}
