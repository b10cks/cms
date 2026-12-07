<?php

namespace Tests\Unit\Services\Automation;

use App\Services\Automation\SecretRedactor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SecretRedactorTest extends TestCase
{
    #[Test]
    public function it_masks_secret_values_encoded_or_not_and_url_credentials(): void
    {
        $redactor = new SecretRedactor(['token' => 'a b/c+secret', 'short' => 'abc']);

        $message = 'cURL error 7 for https://user:pw@hooks.example.com/path?key=a%20b%2Fc%2Bsecret&x=1: '
            .'got a b/c+secret, abc stays';

        $this->assertSame(
            'cURL error 7 for https://hooks.example.com/path?[redacted] got [redacted], abc stays',
            $redactor->redact($message),
        );
    }
}
