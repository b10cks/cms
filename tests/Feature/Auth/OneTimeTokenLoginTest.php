<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OneTimeTokenLoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function only_the_exact_issued_code_signs_in(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = User::factory()->create();
        Cache::put('user:'.$user->id.':one-time-token', ['123400'], 120);

        $login = fn (string $token) => $this->postJson(route('auth.one-time-token.login'), [
            'email' => $user->email,
            'token' => $token,
        ]);

        // Numerically equal, textually different: a loose compare accepted it.
        $login('1234e2')->assertUnauthorized();
        $this->assertGuest('web');

        $login('123400')->assertOk();
        $this->assertAuthenticatedAs($user, 'web');
    }
}
