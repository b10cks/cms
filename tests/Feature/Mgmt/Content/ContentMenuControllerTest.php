<?php

namespace Tests\Feature\Mgmt\Content;

use App\Actions\Content\CreateContent;
use App\Models\Management\Space;
use App\Models\Space\Block;
use App\Models\Space\Content;
use App\Models\User;
use App\Services\Content\ContentMenuCache;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\SpaceTestingTrait;

class ContentMenuControllerTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SpaceTestingTrait;

    protected User $owner;

    protected Space $space;

    protected Block $pageBlock;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->owner = User::factory()->create();
        $this->space = Space::withoutEvents(fn () => Space::factory()->withLive()->create([
            'settings' => [
                'default_language' => 'en',
                'content_sorting' => true,
            ],
        ]));

        $this->assignSpaceRole($this->space, $this->owner, 'owner');
        $this->setUpSpaceTesting($this->space);
        app()->instance('currentSpace', $this->space);

        $this->pageBlock = $this->createBlock('page', 'Page', 'root');
    }

    #[Test]
    public function it_only_returns_non_default_content_settings_in_the_menu_payload(): void
    {
        $this->actingAs($this->owner);

        $defaultContent = $this->createContent('home', $this->pageBlock, settings: [
            'disablePreview' => false,
            'i18n_mode_override' => 'inherit',
            'restrict_child_blocks' => false,
            'child_block_whitelist' => [],
            'child_tag_whitelist' => [],
            'default_child_block' => null,
        ]);
        $customContent = $this->createContent('landing', $this->pageBlock, settings: [
            'disablePreview' => true,
        ]);

        $response = $this->getJson($this->contentMenuUrl());

        $response->assertOk();
        $this->assertSame([], $response->json("data.{$defaultContent->id}.settings"));
        $this->assertSame([
            'disablePreview' => true,
        ], $response->json("data.{$customContent->id}.settings"));
    }

    #[Test]
    public function it_invalidates_the_cached_menu_when_content_changes(): void
    {
        $this->actingAs($this->owner);

        $content = $this->createContent('home', $this->pageBlock);
        $cache = app(ContentMenuCache::class);

        $this->getJson($this->contentMenuUrl())->assertOk();
        $initialVersion = Cache::get($cache->versionKey($this->space));

        $this->patchJson(route('mgmt.contents.update', [
            'space' => $this->space->id,
            'content' => $content->id,
        ]), [
            'settings' => [
                'disablePreview' => true,
            ],
        ])->assertOk();

        $updatedVersion = Cache::get($cache->versionKey($this->space));

        $this->assertNotSame($initialVersion, $updatedVersion);
        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$content->id}.settings.disablePreview", true);
    }

    #[Test]
    public function it_invalidates_the_cached_menu_when_blocks_change(): void
    {
        $this->actingAs($this->owner);

        $content = $this->createContent('home', $this->pageBlock);
        $cache = app(ContentMenuCache::class);

        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$content->id}.color", null);
        $initialVersion = Cache::get($cache->versionKey($this->space));

        $this->patchJson(route('mgmt.blocks.update', [
            'space' => $this->space->id,
            'block' => $this->pageBlock->id,
        ]), [
            'color' => '#112233',
        ])->assertOk();

        $updatedVersion = Cache::get($cache->versionKey($this->space));

        $this->assertNotSame($initialVersion, $updatedVersion);
        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$content->id}.color", '#112233');
    }

    #[Test]
    public function it_invalidates_the_cached_menu_when_the_default_language_changes(): void
    {
        $this->actingAs($this->owner);

        $this->updateSpaceSettings([
            'default_language' => 'en',
            'i18n_mode' => 'overlay',
            'languages' => [
                ['code' => 'tr', 'name' => 'Turkish', 'fallback_language' => null],
            ],
        ])->assertOk();

        $home = $this->createContent('home', $this->pageBlock);
        $translation = $this->createContent(
            'anasayfa',
            $this->pageBlock,
            languageIso: 'tr',
            i18nParent: $home,
        );
        $cache = app(ContentMenuCache::class);

        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$home->id}.lang", 'en')
            ->assertJsonMissingPath("data.{$translation->id}");
        $initialVersion = Cache::get($cache->versionKey($this->space));

        $this->updateSpaceSettings([
            'default_language' => 'tr',
            'i18n_mode' => 'overlay',
            'languages' => [
                ['code' => 'en', 'name' => 'English', 'fallback_language' => null],
            ],
        ])->assertOk();

        $updatedVersion = Cache::get($cache->versionKey($this->space));

        $this->assertNotSame($initialVersion, $updatedVersion);
        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$translation->id}.lang", 'tr')
            ->assertJsonMissingPath("data.{$home->id}");
    }

    #[Test]
    public function it_keeps_pages_from_the_previous_default_language_in_the_tree_after_changing_it(): void
    {
        $this->actingAs($this->owner);

        $this->updateSpaceSettings([
            'default_language' => 'en',
            'i18n_mode' => 'overlay',
            'languages' => [
                ['code' => 'tr', 'name' => 'Turkish', 'fallback_language' => null],
            ],
            'content_sorting' => true,
        ])->assertOk();

        $guides = $this->createContent('guides', $this->pageBlock);
        $install = $this->createContent('install', $this->pageBlock, parent: $guides);
        $pricing = $this->createContent('pricing', $this->pageBlock);
        $changelog = $this->createContent('changelog', $this->pageBlock);
        $about = $this->createContent('about', $this->pageBlock);

        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonCount(5, 'data');

        $this->updateSpaceSettings([
            'default_language' => 'tr',
            'i18n_mode' => 'overlay',
            'languages' => [
                ['code' => 'en', 'name' => 'English', 'fallback_language' => null],
            ],
            'content_sorting' => true,
        ])->assertOk();

        $rows = $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->json('data');

        $this->assertEqualsCanonicalizing(
            [$guides->id, $install->id, $pricing->id, $changelog->id, $about->id],
            array_keys($rows),
        );
        $this->assertSame('en', $rows[$guides->id]['lang']);
        $this->assertSame($guides->id, $rows[$install->id]['pid']);
        $this->assertSame('en', $rows[$install->id]['lang']);
    }

    #[Test]
    public function it_keeps_the_cached_menu_when_space_changes_leave_the_default_language_alone(): void
    {
        $this->actingAs($this->owner);

        $home = $this->createContent('home', $this->pageBlock);
        $cache = app(ContentMenuCache::class);

        $this->getJson($this->contentMenuUrl())
            ->assertOk()
            ->assertJsonPath("data.{$home->id}.lang", 'en');
        $initialVersion = Cache::get($cache->versionKey($this->space));

        $this->patchJson(route('mgmt.spaces.update', $this->space), [
            'name' => 'Renamed space',
        ])->assertOk();

        $this->assertSame($initialVersion, Cache::get($cache->versionKey($this->space)));

        $this->updateSpaceSettings([
            'default_language' => 'en',
            'i18n_mode' => 'overlay',
            'languages' => [],
            'content_sorting' => false,
        ])->assertOk();

        $this->assertSame($initialVersion, Cache::get($cache->versionKey($this->space)));
    }

    #[Test]
    public function tree_moves_return_the_changed_menu_rows(): void
    {
        $this->actingAs($this->owner);

        $folder = $this->createContent('folder', $this->pageBlock);
        $other = $this->createContent('other', $this->pageBlock);
        $moved = $this->createContent('moved', $this->pageBlock, parent: $folder);
        $staying = $this->createContent('staying', $this->pageBlock, parent: $folder);
        $untouched = $this->createContent('untouched', $this->pageBlock, parent: $other);

        $response = $this->postJson("/mgmt/v1/spaces/{$this->space->id}/contents/tree-operations", [
            'operations' => [[
                'type' => 'move',
                'ids' => [$moved->id],
                'parent_id' => null,
                'after_id' => $folder->id,
            ]],
        ]);

        $response->assertOk();
        $rows = $response->json('data.menu');
        $this->assertEqualsCanonicalizing(
            [$folder->id, $other->id, $moved->id, $staying->id],
            array_keys($rows),
        );
        $this->assertNull($rows[$moved->id]['pid']);
        $this->assertSame(1, $rows[$moved->id]['position']);
        $this->assertSame(2, $rows[$other->id]['position']);
        $this->assertTrue($rows[$folder->id]['children']);

        $menu = $this->getJson($this->contentMenuUrl())->assertOk()->json('data');
        $this->assertArrayHasKey($untouched->id, $menu);
        $this->assertEquals(array_intersect_key($menu, $rows), $rows);
    }

    private function contentMenuUrl(): string
    {
        return "/mgmt/v1/spaces/{$this->space->id}/content-menu";
    }

    private function updateSpaceSettings(array $settings)
    {
        $response = $this->patchJson(route('mgmt.spaces.update', $this->space), [
            'settings' => $settings,
        ]);

        $this->space->refresh();

        return $response;
    }

    private function createBlock(string $slug, string $name, string $type): Block
    {
        return Block::query()->create([
            'external_id' => (string) Str::uuid(),
            'name' => $name,
            'slug' => $slug,
            'type' => $type,
        ]);
    }

    private function createContent(
        string $slug,
        Block $block,
        array $settings = [],
        ?Content $parent = null,
        string $languageIso = 'en',
        ?Content $i18nParent = null,
    ): Content {
        $content = new Content;

        app(CreateContent::class)->execute([
            'block_id' => $block->id,
            'parent_id' => $parent?->id,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'language_iso' => $languageIso,
            'i18n_parent_id' => $i18nParent?->id,
            'content' => ['title' => ucfirst($slug)],
            'settings' => $settings,
        ], $content, $this->space, $this->owner);

        return $content->fresh();
    }
}
