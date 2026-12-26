<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\AuthenticateSession;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WebSessionCheckTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function signing_out_everywhere_also_ends_the_session_on_web_routes(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['session_epoch' => 1])->save();

        // A session stamped before "sign out everywhere" bumped the epoch.
        $this->actingAs($user, 'web')
            ->withSession([AuthenticateSession::EPOCH_KEY => 0])
            ->get(route('auth.social.link.redirect', 'github'))
            ->assertUnauthorized();

        $this->assertGuest('web');
    }
}
