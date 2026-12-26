<?php

namespace App\Http\Resources\Management;

use App\Models\Management\AutomationExecution;
use App\Models\Management\Space;
use App\Services\Auth\AuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * @mixin AutomationExecution
 */
class AutomationExecutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // `automations.trigger` is enough to list executions. The action
        // config and what the action returned need `automations.view`.
        $space = $request->route('space');
        $full = $space instanceof Space
            && $request->user() !== null
            && app(AuthorizationService::class)->canInSpace($request->user(), $space, 'automations.view');

        $context = $this->context;
        if (! $full && is_array($context)) {
            Arr::forget($context, 'execution_snapshot.action.config');
        }

        $automationSnapshot = $this->automationSnapshot($context);

        return [
            'id' => $this->id,
            'automation_id' => $this->automation_id,
            'automation' => $automationSnapshot
                ?? $this->whenLoaded('automation', fn () => new AutomationResource($this->automation)),
            'status' => $this->status,
            'context' => $context,
            'result' => $this->when($full, $this->result),
            'error' => $this->error,
            'duration' => $this->duration,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $context
     * @return array<string, mixed>|null
     */
    protected function automationSnapshot(?array $context): ?array
    {
        $automation = data_get($context, 'execution_snapshot.automation');

        if (! is_array($automation)) {
            return null;
        }

        $action = data_get($context, 'execution_snapshot.action');

        return [
            ...$automation,
            'action' => is_array($action) ? $action : null,
        ];
    }
}
