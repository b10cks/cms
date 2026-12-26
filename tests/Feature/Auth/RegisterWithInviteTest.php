<?php

namespace Tests\Feature\Auth;

use App\Models\Management\Invite;
use App\Models\Management\Space;
use App\Models\Management\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RegisterWithInviteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function registration_with_an_invite_requires_the_invited_email_address(): void
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();
        $space = Space::factory()->create(['team_id' => $team->id]);

        $this->assignTeamRole($team, $owner, 'owner');
        $this->assignSpaceRole($space, $owner, 'owner');

        $this->actingAs($owner);
        $this->postJson(route('mgmt.spaces.invites.store', $space), [
            'email' => 'invited@example.com',
            'role' => 'member',
            'expires_in_days' => 7,
        ])->assertCreated();

        /** @var Invite $invite */
        $invite = Invite::query()->firstOrFail();

        auth()->guard('web')->logout();

        $response = $this->postJson(route('auth.register'), [
            'firstname' => 'Jamie',
            'lastname' => 'Wrong',
            'email' => 'someone-else@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'invite_id' => $invite->id,
            'invite_token' => $invite->token,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseMissing('users', [
            'email' => 'someone-else@example.com',
        ]);

        $this->assertDatabaseHas('invites', [
            'id' => $invite->id,
            'accepted_at' => null,
        ]);
    }

    #[Test]
    public function registration_with_a_space_invite_returns_the_space_it_joined(): void
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();
        $space = Space::factory()->create(['team_id' => $team->id]);

        $this->assignTeamRole($team, $owner, 'owner');
        $this->assignSpaceRole($space, $owner, 'owner');

        $this->actingAs($owner)->postJson(route('mgmt.spaces.invites.store', $space), [
            'email' => 'invited@example.com',
            'role' => 'billing',
            'expires_in_days' => 7,
        ])->assertCreated();

        $this->registerWithTheInvite()
            ->assertJsonPath('invite.space_id', $space->id)
            ->assertJsonPath('invite.team_id', null);
    }

    #[Test]
    public function registration_with_a_team_invite_returns_the_team_it_joined(): void
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();

        $this->assignTeamRole($team, $owner, 'owner');

        $this->actingAs($owner)->postJson(route('mgmt.teams.invites.store', $team), [
            'email' => 'invited@example.com',
            'role' => 'member',
        ])->assertCreated();

        $this->registerWithTheInvite()
            ->assertJsonPath('invite.space_id', null)
            ->assertJsonPath('invite.team_id', $team->id);
    }

    /** Signs up as the invited address with the only invite and checks it was accepted. */
    private function registerWithTheInvite(): TestResponse
    {
        /** @var Invite $invite */
        $invite = Invite::query()->firstOrFail();

        auth()->guard('web')->logout();

        $response = $this->postJson(route('auth.register'), [
            'firstname' => 'Jamie',
            'lastname' => 'Invited',
            'email' => 'invited@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'invite_id' => $invite->id,
            'invite_token' => $invite->token,
        ])->assertCreated();

        $this->assertNotNull($invite->fresh()->accepted_at);

        return $response;
    }
}
