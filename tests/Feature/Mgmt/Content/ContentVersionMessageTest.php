<?php

namespace Tests\Feature\Mgmt\Content;

use App\Enums\RoleScope;
use App\Models\Management\Role;
use App\Models\Management\Space;
use App\Models\Space\Block;
use App\Models\Space\Content;
use App\Models\Space\ContentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\SpaceTestingTrait;

class ContentVersionMessageTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SpaceTestingTrait;

    private Space $space;

    protected function setUp(): void
    {
        parent::setUp();

        $this->space = Space::factory()->withLive()->create();
        $this->setUpSpaceTesting($this->space);
        app()->instance('currentSpace', $this->space);
    }

    private function versionBy(User $author): ContentVersion
    {
        $block = Block::query()->create(['external_id' => (string) Str::uuid(), 'name' => 'Page', 'slug' => 'page', 'type' => 'root']);
        $content = new Content;
        $content->forceFill(['block_id' => $block->id, 'name' => 'Home', 'slug' => 'home', 'full_slug' => '/home', 'language_iso' => 'en', 'position' => 0, 'settings' => []]);
        $content->id = strtolower((string) Str::ulid());

        $version = ContentVersion::createWithContentContext(
            ['content_id' => $content->id, 'content' => [], 'created_by_id' => $author->id],
            $content->setRelation('block', $block),
        );
        $content->current_version_id = $version->id;
        $content->save();

        return $version;
    }

    private function route(ContentVersion $version): string
    {
        return route('mgmt.contents.versions.update', [$this->space, $version->content_id, $version]);
    }

    #[Test]
    public function only_someone_who_may_edit_the_content_renames_their_version(): void
    {
        Role::query()->create([
            'team_id' => $this->space->team_id,
            'scope' => RoleScope::SPACE,
            'key' => 'history-reader',
            'name' => 'History reader',
            'level' => 100,
            'abilities' => ['space.view', 'content.view', 'content.history.view'],
        ]);
        $reader = User::factory()->create();
        $this->assignSpaceRole($this->space, $reader, 'history-reader');
        $version = $this->versionBy($reader);

        $this->actingAs($reader)->patchJson($this->route($version), ['message' => 'Mine'])->assertForbidden();
    }

    #[Test]
    public function the_message_is_a_bounded_string(): void
    {
        $owner = User::factory()->create();
        $this->assignSpaceRole($this->space, $owner, 'owner');
        $version = $this->versionBy($owner);
        $this->actingAs($owner);

        $this->patchJson($this->route($version), ['message' => str_repeat('a', 256)])->assertUnprocessable();
        $this->patchJson($this->route($version), ['message' => ['x']])->assertUnprocessable();
        $this->patchJson($this->route($version), ['message' => 'Spring copy'])->assertOk();

        $this->assertSame('Spring copy', $version->fresh()->message);
    }
}
