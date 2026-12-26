<?php

namespace Tests\Feature\Mgmt;

use App\Models\Management\Space;
use App\Models\Management\SpaceBackup;
use App\Models\Management\SpaceMigration;
use App\Models\System\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BackupAndMigrationScopeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $owner;

    private Space $space;

    private Space $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->space = Space::factory()->withLive()->create();
        $this->other = Space::factory()->withLive()->create();
        $this->assignSpaceRole($this->space, $this->owner, 'owner');
        $this->assignSpaceRole($this->other, $this->owner, 'owner');
        $this->actingAs($this->owner);
    }

    private function backup(Space $space, array $attributes = []): SpaceBackup
    {
        return SpaceBackup::query()->create([
            'space_id' => $space->id,
            'state' => 'completed',
            'name' => 'Nightly',
            'recipients' => [],
            'expires_at' => now()->addWeek(),
            ...$attributes,
        ]);
    }

    #[Test]
    public function records_of_another_space_are_not_found_under_this_one(): void
    {
        $backup = $this->backup($this->other);
        $migration = SpaceMigration::query()->create([
            'source_space_id' => $this->other->id,
            'target_space_id' => Space::factory()->create()->id,
            'created_by' => $this->owner->id,
            'state' => 'completed',
            'scope' => ['content'],
            'conflict_strategy' => 'skip',
        ]);

        $this->getJson(route('mgmt.backups.show', [$this->space, $backup]))->assertNotFound();
        $this->deleteJson(route('mgmt.backups.destroy', [$this->space, $backup]))->assertNotFound();
        $this->getJson(route('mgmt.migrations.show', [$this->space, $migration]))->assertNotFound();

        $this->getJson(route('mgmt.backups.show', [$this->other, $backup]))->assertOk();
        $this->getJson(route('mgmt.migrations.show', [$this->other, $migration]))->assertOk();
    }

    #[Test]
    public function the_archive_password_never_reaches_the_audit_log(): void
    {
        $backup = $this->backup($this->space, ['password' => 'first-secret']);
        $backup->update(['password' => 'second-secret']);

        $logged = AuditLog::query()->where('entity_id', $backup->id)->get()
            ->map(fn (AuditLog $log) => json_encode([$log->old_values, $log->new_values]))
            ->implode(' ');

        $this->assertNotSame('', $logged);
        $this->assertStringNotContainsString('first-secret', $logged);
        $this->assertStringNotContainsString('second-secret', $logged);
        $this->assertStringNotContainsString($backup->getRawOriginal('password'), $logged);
    }
}
