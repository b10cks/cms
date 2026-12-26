<?php

namespace App\Http\Controllers;

use App\Http\Resources\Management\SpaceAiUsageResource;
use App\Models\Management\Space;
use App\Services\Ai\SpaceAiUsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class SpaceAiUsageController extends Controller
{
    /** Seconds between two provider round trips forced by `?refresh=1` for one space. */
    public const REFRESH_COOLDOWN = 10;

    public function __invoke(Request $request, Space $space, SpaceAiUsageService $usage): SpaceAiUsageResource
    {
        $this->authorizeSpace($space, 'ai.view');

        return new SpaceAiUsageResource(
            $usage->forSpace($space, $request->boolean('refresh') && $this->mayRefresh($space))
        );
    }

    /**
     * A refresh skips the usage cache and calls the provider. Inside the
     * cooldown the cached snapshot is served instead of an error, so the
     * refresh button keeps working; it just cannot be used to hammer the API.
     */
    private function mayRefresh(Space $space): bool
    {
        return RateLimiter::attempt(
            "ai-usage-refresh:{$space->id}",
            1,
            static fn (): bool => true,
            self::REFRESH_COOLDOWN,
        );
    }
}
