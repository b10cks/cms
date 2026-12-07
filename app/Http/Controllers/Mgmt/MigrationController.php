<?php

namespace App\Http\Controllers\Mgmt;

use App\Actions\Migration\CreateMigration as CreateMigrationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Migration\CreateMigrationRequest;
use App\Http\Resources\Management\MigrationDetailResource;
use App\Http\Resources\Management\MigrationListResource;
use App\Models\Management\Space;
use App\Models\Management\SpaceMigration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Log;

class MigrationController extends Controller
{
    public function index(Request $request, Space $space): ResourceCollection
    {
        $this->authorize('viewAny', [SpaceMigration::class, $space]);

        $migrations = SpaceMigration::where(function ($q) use ($space) {
                $q->where('source_space_id', $space->id)
                  ->orWhere('target_space_id', $space->id);
            })
            ->with(['sourceSpace', 'targetSpace', 'creator'])
            ->latest()
            ->paginate();

        return MigrationListResource::collection($migrations);
    }

    public function store(CreateMigrationRequest $request, Space $space, CreateMigrationAction $action): MigrationDetailResource|JsonResponse
    {
        $this->authorize('create', [SpaceMigration::class, $space]);

        $validated = $request->validated();

        // The caller must also be authorized to write to the *target* space —
        // otherwise an admin of space A could overwrite the contents of space B
        // simply by pointing a migration at it.
        $targetSpace = Space::findOrFail($validated['target_space_id']);
        $this->authorize('create', [SpaceMigration::class, $targetSpace]);

        // The migration job has no transactions or resume support — a second
        // migration into the same target while one is in flight would
        // interleave writes and corrupt the target space.
        $inFlight = SpaceMigration::where('target_space_id', $targetSpace->id)
            ->whereIn('state', ['pending', 'processing'])
            ->exists();

        if ($inFlight) {
            return response()->json([
                'message' => 'A migration into this target space is already pending or running. Wait for it to finish before starting another.',
            ], 409);
        }

        $migration = $action->execute(
            $validated,
            $space,
            auth()->user()
        );

        $migration->load(['sourceSpace', 'targetSpace', 'creator']);

        return new MigrationDetailResource($migration);
    }

    public function show(Space $space, SpaceMigration $migration): MigrationDetailResource
    {
        $this->ensureInvolves($space, $migration);
        $this->authorize('view', $migration);

        $migration->load(['sourceSpace', 'targetSpace', 'creator']);

        return new MigrationDetailResource($migration);
    }

    public function destroy(Space $space, SpaceMigration $migration): JsonResponse
    {
        $this->ensureInvolves($space, $migration);
        $this->authorize('delete', $migration);

        try {
            $migration->delete();

            return response()->json(null, 204);
        } catch (\Exception $e) {
            Log::error('Failed to delete migration', [
                'migration_id' => $migration->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to delete migration'], 500);
        }
    }

    /** A migration lives under its source and its target space, nowhere else. */
    private function ensureInvolves(Space $space, SpaceMigration $migration): void
    {
        abort_unless(\in_array($space->id, [$migration->source_space_id, $migration->target_space_id], true), 404);
    }
}
