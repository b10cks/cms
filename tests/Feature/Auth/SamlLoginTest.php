<?php

namespace Tests\Feature\Auth;

use App\Enums\MembershipSource;
use App\Exceptions\AccountSuspendedException;
use App\Models\Management\Team;
use App\Models\Management\TeamSamlProvider;
use App\Models\User;
use App\Services\Auth\SamlLoginService;
use App\Services\Team\TeamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery;
use OneLogin\Saml2\Auth;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A team's identity provider may sign an assertion for any address its owner
 * likes, so who it is allowed to vouch for is the whole security boundary.
 */
class SamlLoginTest extends TestCase
{
    use RefreshDatabase;

    private function provider(Team $team, bool $allowJit = false): TeamSamlProvider
    {
        return TeamSamlProvider::create([
            'team_id' => $team->id,
            'enabled' => true,
            'idp_entity_id' => 'https://idp.attacker.test/metadata',
            'sso_url' => 'https://idp.attacker.test/sso',
            'idp_x509_cert' => 'irrelevant-for-this-test',
            'attribute_mapping' => ['email' => 'email', 'external_id' => 'nameId'],
            'allow_jit' => $allowJit,
            'default_role' => 'member',
        ]);
    }

    private function assertion(string $email, string $externalId = 'ext-1'): Auth
    {
        $auth = Mockery::mock(Auth::class);
        $auth->shouldReceive('processResponse')->andReturnNull();
        $auth->shouldReceive('getErrors')->andReturn([]);
        $auth->shouldReceive('isAuthenticated')->andReturnTrue();
        $auth->shouldReceive('getAttributes')->andReturn([
            'email' => [$email],
            'nameId' => [$externalId],
        ]);
        $auth->shouldReceive('getNameId')->andReturn($email);
        $auth->shouldReceive('getSessionIndex')->andReturn('session-1');

        return $auth;
    }

    /**
     * The attack: every registered user owns a personal team and may configure
     * a SAML provider on it, and a team owner may attach any user id to their
     * own team. That attached membership must not become the claim that lets
     * the attacker's IdP assert the victim's address.
     */
    #[Test]
    public function an_attached_member_is_not_vouchable_by_the_teams_idp(): void
    {
        $attacker = User::factory()->create();
        $victim = User::factory()->create(['email' => 'victim@corp.test']);

        $team = app(TeamService::class)->createTeam(['name' => 'Attacker Team'], $attacker);
        app(TeamService::class)->attachUser($team, $victim->id, 'member');

        $this->assertDatabaseHas('team_user', [
            'team_id' => $team->id,
            'user_id' => $victim->id,
            'source' => MembershipSource::Direct->value,
        ]);

        $provider = $this->provider($team);

        $this->expectException(ValidationException::class);

        app(SamlLoginService::class)->completeLogin(
            $provider,
            $this->assertion('victim@corp.test'),
            'request-1',
        );
    }

    #[Test]
    public function a_member_who_accepted_an_invite_can_sign_in_through_the_teams_idp(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'member@corp.test']);

        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);
        app(\App\Services\Auth\MembershipService::class)
            ->assignTeamRole($team, $member, 'member', MembershipSource::Invite);

        $user = app(SamlLoginService::class)->completeLogin(
            $this->provider($team),
            $this->assertion('member@corp.test'),
            'request-1',
        );

        $this->assertTrue($user->is($member));
    }

    #[Test]
    public function a_suspended_member_gets_no_role_or_identity_from_the_idp(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'member@corp.test', 'suspended_at' => now()]);
        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);
        app(\App\Services\Auth\MembershipService::class)
            ->assignTeamRole($team, $member, 'member', MembershipSource::Invite);

        try {
            app(SamlLoginService::class)->completeLogin($this->provider($team), $this->assertion('member@corp.test'), 'request-1');
            $this->fail('A suspended account signed in.');
        } catch (AccountSuspendedException) {
        }

        $this->assertDatabaseMissing('user_saml_identities', ['user_id' => $member->id]);
    }

    #[Test]
    public function the_team_owner_can_always_sign_in_through_their_own_idp(): void
    {
        $owner = User::factory()->create(['email' => 'owner@corp.test']);
        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);

        // Every login re-applies the provider's role, and demoting the only
        // owner is refused by MembershipGuard — so the provider has to map
        // them back to owner for the sign-in to get that far.
        $provider = $this->provider($team);
        $provider->update(['default_role' => 'owner']);

        $user = app(SamlLoginService::class)->completeLogin(
            $provider,
            $this->assertion('owner@corp.test'),
            'request-1',
        );

        $this->assertTrue($user->is($owner));
    }

    /**
     * An unrelated account is not reachable either — that was the hole the
     * team scoping closed, and it stays closed.
     */
    #[Test]
    public function a_non_member_cannot_be_asserted_without_jit(): void
    {
        $attacker = User::factory()->create();
        User::factory()->create(['email' => 'stranger@corp.test']);

        $team = app(TeamService::class)->createTeam(['name' => 'Attacker Team'], $attacker);

        $this->expectException(ValidationException::class);

        app(SamlLoginService::class)->completeLogin(
            $this->provider($team),
            $this->assertion('stranger@corp.test'),
            'request-1',
        );
    }

    /**
     * JIT provisioning marks the new account verified on the strength of the
     * assertion alone, so it must not be adoptable by a later social sign-in.
     */
    #[Test]
    public function a_jit_provisioned_account_is_recorded_as_idp_sourced(): void
    {
        $attacker = User::factory()->create();
        $team = app(TeamService::class)->createTeam(['name' => 'Attacker Team'], $attacker);

        $user = app(SamlLoginService::class)->completeLogin(
            $this->provider($team, allowJit: true),
            $this->assertion('newcomer@corp.test'),
            'request-1',
        );

        $this->assertSame("saml:{$team->id}", $user->source);
        $this->assertDatabaseHas('team_user', [
            'team_id' => $team->id,
            'user_id' => $user->id,
            'source' => MembershipSource::Saml->value,
        ]);
    }

    /**
     * Without a pending AuthnRequest, OneLogin skips the InResponseTo check,
     * so a captured response could be replayed, or posted through a victim's
     * browser to sign it into the attacker's account.
     */
    #[Test]
    public function an_unsolicited_response_is_refused(): void
    {
        $owner = User::factory()->create();
        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);
        $this->provider($team);

        $service = Mockery::mock(SamlLoginService::class);
        $service->shouldReceive('authFor')->andReturn($this->assertion($owner->email));
        $service->shouldReceive('completeLogin')->andReturn($owner);
        $this->app->instance(SamlLoginService::class, $service);

        $this->post(route('auth.saml.acs', $team), ['SAMLResponse' => 'captured'])
            ->assertRedirectContains('saml_error=1');

        $this->assertGuest('web');
    }

    /**
     * The team's IdP vouches for the user, but the session it opens reaches
     * every other team of that account too. The account's own second factor
     * still has to be passed.
     */
    #[Test]
    public function a_saml_login_still_asks_for_the_accounts_second_factor(): void
    {
        $owner = User::factory()->create([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_enabled_at' => now(),
        ]);
        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);
        $provider = $this->provider($team);

        $service = Mockery::mock(SamlLoginService::class);
        $service->shouldReceive('authFor')->andReturn($this->assertion($owner->email));
        $service->shouldReceive('completeLogin')->andReturn($owner->fresh());
        $this->app->instance(SamlLoginService::class, $service);

        $this->withSession(['auth.saml.request_id.'.$provider->id => 'request-1'])
            ->post(route('auth.saml.acs', $team), ['SAMLResponse' => 'signed'])
            ->assertRedirectContains('social_2fa=1');

        $this->assertGuest('web');
        $this->assertSame($owner->id, session('auth.social.pending_2fa_user_id'));
    }

    #[Test]
    public function a_logout_message_that_does_not_validate_keeps_the_session(): void
    {
        $owner = User::factory()->create();
        $team = app(TeamService::class)->createTeam(['name' => 'Corp'], $owner);
        $this->provider($team);

        $this->actingAs($owner)
            ->withSession(['marker' => true])
            ->get(route('auth.saml.sls', $team))
            ->assertRedirect('/login');

        $this->assertTrue(session()->has('marker'));
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }
}
