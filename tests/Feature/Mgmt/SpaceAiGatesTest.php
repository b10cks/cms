<?php

namespace Tests\Feature\Mgmt;

use App\Enums\RoleScope;
use App\Models\Management\Role;
use App\Models\Management\Space;
use App\Models\User;
use App\Services\Ai\Dto\AiUsageDto;
use App\Services\Ai\SpaceAiUsageService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\SpaceTestingTrait;

class SpaceAiGatesTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SpaceTestingTrait;

    protected Space $space;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->space = Space::factory()->withLive()->create();
        $this->owner = User::factory()->create();
        $this->assignSpaceRole($this->space, $this->owner, 'owner');
        $this->setUpSpaceTesting($this->space);
    }

    #[Test]
    public function ai_usage_needs_the_ai_view_ability(): void
    {
        $this->mock(SpaceAiUsageService::class)
            ->shouldReceive('forSpace')
            ->andReturn(AiUsageDto::unavailable('openrouter', 'Not here.'));

        $billing = User::factory()->create();
        $this->assignSpaceRole($this->space, $billing, 'billing');

        $this->actingAs($billing)
            ->getJson(route('mgmt.spaces.ai-usage', $this->space))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->getJson(route('mgmt.spaces.ai-usage', $this->space))
            ->assertOk();
    }

    #[Test]
    public function a_forced_refresh_reaches_the_provider_once_per_cooldown(): void
    {
        $usage = AiUsageDto::unavailable('openrouter', 'Not here.');
        $service = $this->mock(SpaceAiUsageService::class);
        $service->shouldReceive('forSpace')->with(Mockery::type(Space::class), true)->once()->andReturn($usage);
        $service->shouldReceive('forSpace')->with(Mockery::type(Space::class), false)->once()->andReturn($usage);

        $this->actingAs($this->owner);
        $url = route('mgmt.spaces.ai-usage', $this->space).'?refresh=1';

        $this->getJson($url)->assertOk();
        $this->getJson($url)->assertOk();
    }

    #[Test]
    public function the_space_update_cannot_switch_on_paid_asset_classification(): void
    {
        Role::query()->create([
            'team_id' => $this->space->team_id,
            'scope' => RoleScope::SPACE,
            'key' => 'settings-only',
            'name' => 'Settings only',
            'level' => 100,
            'abilities' => ['space.view', 'space.update'],
        ]);
        $editor = User::factory()->create();
        $this->assignSpaceRole($this->space, $editor, 'settings-only');

        $this->actingAs($editor)->patchJson(route('mgmt.spaces.update', $this->space), [
            'settings' => ['ai' => ['asset_classification' => ['auto_on_upload' => true]]],
        ])->assertOk();

        $this->assertNotTrue($this->space->fresh()->settings->ai['asset_classification']['auto_on_upload'] ?? null);

        $this->actingAs($this->owner)->patchJson(route('mgmt.spaces.ai-settings.update', $this->space), [
            'asset_classification' => ['auto_on_upload' => true],
        ])->assertOk();

        $this->assertTrue($this->space->fresh()->settings->ai['asset_classification']['auto_on_upload']);
    }

    #[Test]
    public function imports_and_exports_have_their_own_tighter_limit(): void
    {
        $this->actingAs($this->owner);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('mgmt.redirects.data.import', $this->space))->assertUnprocessable();
        }

        $this->postJson(route('mgmt.redirects.data.import', $this->space))->assertTooManyRequests();
    }
}
