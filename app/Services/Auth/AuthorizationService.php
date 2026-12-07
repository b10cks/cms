<?php

namespace App\Services\Auth;

use App\Models\Management\Role;
use App\Models\Management\Space;
use App\Models\Management\Subscription;
use App\Models\Management\Team;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthorizationService
{
    /** @var array<string, array> Graphs resolved during this request, by user id. */
    private array $graphs = [];

    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    /**
     * Root reads are unconditional: a root user sees every team and space and
     * gets every read ability ({@see isReadAbility()}) on top of their own
     * memberships. Write abilities beyond their memberships need a running
     * elevation ({@see User::isElevatedRoot()}).
     */
    public function abilitiesForTeam(User $user, Team $team): array
    {
        if ($user->isElevatedRoot()) {
            return config('authorization.team_abilities', []);
        }

        $abilities = $this->graphForUser($user)['teams'][$team->id]['abilities'] ?? [];

        return $user->is_root
            ? $this->mergeAbilities($abilities, $this->readAbilities('authorization.team_abilities'))
            : $abilities;
    }

    public function teamRoleKeysForTeam(User $user, Team $team): array
    {
        if ($user->isElevatedRoot()) {
            return array_keys(config('authorization.roles.team', []));
        }

        return $this->graphForUser($user)['teams'][$team->id]['role_keys'] ?? [];
    }

    public function abilitiesForSpace(User $user, Space $space): array
    {
        if ($user->isElevatedRoot()) {
            return config('authorization.space_abilities', []);
        }

        $abilities = $this->graphForUser($user)['spaces'][$space->id]['abilities'] ?? [];

        return $user->is_root
            ? $this->mergeAbilities($abilities, $this->readAbilities('authorization.space_abilities'))
            : $abilities;
    }

    public function teamRoleKeysForSpace(User $user, Space $space): array
    {
        if ($user->isElevatedRoot()) {
            return array_keys(config('authorization.roles.team', []));
        }

        return $this->graphForUser($user)['spaces'][$space->id]['team_role_keys'] ?? [];
    }

    public function spaceRoleKeyForSpace(User $user, Space $space): ?string
    {
        if ($user->isElevatedRoot()) {
            return null;
        }

        return $this->graphForUser($user)['spaces'][$space->id]['space_role_key'] ?? null;
    }

    public function canInTeam(User $user, Team $team, string $ability): bool
    {
        return in_array($ability, $this->abilitiesForTeam($user, $team), true);
    }

    public function canInSpace(User $user, Space $space, string $ability): bool
    {
        return in_array($ability, $this->abilitiesForSpace($user, $space), true);
    }

    /**
     * A read ability only lets its holder look: every `*.view` ability
     * (including `content.history.view` and `audit_logs.view`). Everything
     * else, `comments.react` included, changes state.
     */
    public static function isReadAbility(string $ability): bool
    {
        return str_ends_with($ability, '.view');
    }

    /**
     * The graph holds the user's own memberships only. Root status and
     * elevation are applied on top at lookup time and never cached, so an
     * elevation takes effect and lapses on the spot. The graph is cached no
     * longer than its first membership lasts, so an access date ends access
     * on time rather than when `memberships:expire` next runs.
     */
    public function graphForUser(User $user): array
    {
        if (isset($this->graphs[$user->id])) {
            return $this->graphs[$user->id];
        }

        $key = $this->cacheKey($user->id);
        $graph = Cache::get($key);
        $now = now()->getTimestamp();

        if (! \is_array($graph) || (($graph['expires_at'] ?? null) !== null && $graph['expires_at'] <= $now)) {
            $graph = $this->buildGraph($user);
            $ttl = (int) config('authorization.cache_ttl_seconds', 3600);
            if ($graph['expires_at'] !== null) {
                $ttl = max(1, min($ttl, $graph['expires_at'] - $now));
            }

            Cache::put($key, $graph, $ttl);
        }

        return $this->graphs[$user->id] = $graph;
    }

    public function accessibleTeamIds(User $user): array
    {
        if ($user->is_root) {
            return DB::table('teams')
                ->whereNull('deleted_at')
                ->pluck('id')
                ->all();
        }

        return array_keys($this->graphForUser($user)['teams'] ?? []);
    }

    public function selectorAccessibleTeamIds(User $user): array
    {
        if ($user->is_root) {
            return DB::table('teams')
                ->whereNull('deleted_at')
                ->pluck('id')
                ->all();
        }

        $teamIds = $this->accessibleTeamIds($user);
        $spaceTeamIds = DB::table('spaces')
            ->whereIn('id', $this->accessibleSpaceIds($user))
            ->whereNotNull('team_id')
            ->pluck('team_id')
            ->all();

        return array_values(array_unique([
            ...$teamIds,
            ...$spaceTeamIds,
        ]));
    }

    public function accessibleSpaceIds(User $user): array
    {
        if ($user->is_root) {
            return DB::table('spaces')
                ->whereNull('deleted_at')
                ->pluck('id')
                ->all();
        }

        return array_keys($this->graphForUser($user)['spaces'] ?? []);
    }

    public function invalidateUser(User|string $user): void
    {
        $userId = $user instanceof User ? $user->id : $user;

        unset($this->graphs[$userId]);
        Cache::forget($this->cacheKey($userId));
    }

    public function invalidateUsers(iterable $userIds): void
    {
        foreach ($userIds as $userId) {
            $this->invalidateUser((string) $userId);
        }
    }

    public function invalidateRole(Role $role): void
    {
        $userIds = DB::table('team_user')
            ->where('role_id', $role->id)
            ->pluck('user_id')
            ->merge(DB::table('space_user')->where('role_id', $role->id)->pluck('user_id'))
            ->unique()
            ->values();

        $this->invalidateUsers($userIds);
    }

    /**
     * Team roles inherit downward, so the members of the ancestor teams hold
     * access to this tree too and are invalidated along with it.
     */
    public function invalidateTeamTree(Team $team): void
    {
        $teamIds = array_values(array_unique([
            ...$this->descendantTeamIds($team->id),
            ...$this->ancestorTeamIds($team->parent_id),
        ]));
        $spaceIds = DB::table('spaces')->whereIn('team_id', $teamIds)->pluck('id');
        $userIds = DB::table('team_user')->whereIn('team_id', $teamIds)->pluck('user_id')
            ->merge(DB::table('space_user')->whereIn('space_id', $spaceIds)->pluck('user_id'))
            ->unique()
            ->values();

        $this->invalidateUsers($userIds);
    }

    /**
     * Invalidate the authorization cache for everyone affected by creating or
     * re-parenting a team. Team roles inherit *downward*, so the members whose
     * resolved access changes are those of the source/destination ancestor
     * chains (they gain/lose the moved subtree), plus the subtree's own members.
     */
    public function invalidateTeamReparent(Team $team, ?string $oldParentId, ?string $newParentId): void
    {
        $teamIds = array_values(array_unique([
            ...$this->descendantTeamIds($team->id),
            ...$this->ancestorTeamIds($oldParentId),
            ...$this->ancestorTeamIds($newParentId),
        ]));

        $spaceIds = DB::table('spaces')->whereIn('team_id', $teamIds)->pluck('id');
        $userIds = DB::table('team_user')->whereIn('team_id', $teamIds)->pluck('user_id')
            ->merge(DB::table('space_user')->whereIn('space_id', $spaceIds)->pluck('user_id'))
            ->unique()
            ->values();

        $this->invalidateUsers($userIds);
    }

    public function invalidateSpace(Space $space): void
    {
        $userIds = DB::table('space_user')
            ->where('space_id', $space->id)
            ->pluck('user_id')
            ->unique()
            ->values();

        $this->invalidateUsers($userIds);

        if ($space->team_id) {
            $this->invalidateTeamTree($space->team()->firstOrFail());
        }
    }

    private function cacheKey(string $userId): string
    {
        // v2: graphs carry `expires_at` and leave out expired memberships.
        return config('authorization.cache_key_prefix', 'authz:user:').$userId.':v2';
    }

    /** @return array<int, string> */
    private function readAbilities(string $configKey): array
    {
        return array_values(array_filter(
            config($configKey, []),
            fn (string $ability) => self::isReadAbility($ability),
        ));
    }

    private function buildGraph(User $user): array
    {
        $now = now();
        $active = fn (string $table) => fn ($query) => $query
            ->whereNull("{$table}.expires_at")
            ->orWhere("{$table}.expires_at", '>', $now);

        $teamMemberships = DB::table('team_user')
            ->join('roles', 'roles.id', '=', 'team_user.role_id')
            ->where('team_user.user_id', $user->id)
            ->where($active('team_user'))
            ->select('team_user.team_id', 'team_user.expires_at', 'roles.key', 'roles.abilities')
            ->get();

        $spaceMemberships = DB::table('space_user')
            ->join('roles', 'roles.id', '=', 'space_user.role_id')
            ->where('space_user.user_id', $user->id)
            ->where($active('space_user'))
            ->select('space_user.space_id', 'space_user.expires_at', 'roles.key', 'roles.abilities')
            ->get();

        $expiries = $teamMemberships->pluck('expires_at')
            ->merge($spaceMemberships->pluck('expires_at'))
            ->filter()
            ->map(fn (mixed $at): int => \Illuminate\Support\Carbon::parse($at)->getTimestamp());

        $teams = DB::table('teams')
            ->select('id', 'parent_id')
            ->whereNull('deleted_at')
            ->get();

        $childrenByParent = $teams->groupBy('parent_id');

        $graph = [
            'user_id' => $user->id,
            'is_root' => (bool) $user->is_root,
            // When the first membership in this graph runs out; null for none.
            'expires_at' => $expiries->min(),
            'teams' => [],
            'spaces' => [],
        ];

        $spaceAbilitiesByTeam = [];
        $accessibleTeamIds = [];

        foreach ($teamMemberships as $membership) {
            $descendants = $this->collectDescendantTeamIds($membership->team_id, $childrenByParent);
            $teamAbilities = $this->decodeAbilities($membership->abilities);
            $inheritedSpaceAbilities = config('authorization.team_space_abilities.'.$membership->key, []);

            foreach ($descendants as $teamId) {
                $teamNode = &$graph['teams'][$teamId];
                $teamNode['role_keys'] = array_values(array_unique([
                    ...($teamNode['role_keys'] ?? []),
                    $membership->key,
                ]));
                $teamNode['abilities'] = $this->mergeAbilities($teamNode['abilities'] ?? [], $teamAbilities);

                $spaceAbilitiesByTeam[$teamId] = $this->mergeAbilities(
                    $spaceAbilitiesByTeam[$teamId] ?? [],
                    $inheritedSpaceAbilities,
                );
            }

            $accessibleTeamIds = [...$accessibleTeamIds, ...$descendants];
        }

        $accessibleTeamIds = array_values(array_unique($accessibleTeamIds));

        if ($accessibleTeamIds !== []) {
            $teamSpaces = DB::table('spaces')
                ->select('id', 'team_id')
                ->whereIn('team_id', $accessibleTeamIds)
                ->whereNull('deleted_at')
                ->get();

            foreach ($teamSpaces as $space) {
                $teamRoleKeys = $graph['teams'][$space->team_id]['role_keys'] ?? [];
                $graph['spaces'][$space->id] = [
                    'team_role_keys' => $teamRoleKeys,
                    'space_role_key' => $graph['spaces'][$space->id]['space_role_key'] ?? null,
                    'abilities' => $this->mergeAbilities(
                        $graph['spaces'][$space->id]['abilities'] ?? [],
                        $spaceAbilitiesByTeam[$space->team_id] ?? [],
                    ),
                ];
            }
        }

        foreach ($spaceMemberships as $membership) {
            $spaceNode = &$graph['spaces'][$membership->space_id];
            $spaceNode['team_role_keys'] = $spaceNode['team_role_keys'] ?? [];
            $spaceNode['space_role_key'] = $membership->key;
            $spaceNode['abilities'] = $this->mergeAbilities(
                $spaceNode['abilities'] ?? [],
                $this->decodeAbilities($membership->abilities),
            );
        }

        $spaceIds = array_keys($graph['spaces']);
        if ($spaceIds !== []) {
            $subscriptions = Subscription::query()
                ->with('plan')
                ->whereIn('space_id', $spaceIds)
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('space_id');

            foreach ($spaceIds as $spaceId) {
                $subscription = Space::pickCurrentSubscription($subscriptions->get($spaceId, collect()));
                $graph['spaces'][$spaceId]['plan'] = $subscription ? [
                    'id' => $subscription->plan?->id,
                    'name' => $subscription->plan?->getTranslatedName() ?? $subscription->name,
                    'status' => $subscription->status,
                ] : null;
                $graph['spaces'][$spaceId]['abilities'] = $this->mergeAbilities(
                    [],
                    $graph['spaces'][$spaceId]['abilities'] ?? [],
                );
            }
        }

        foreach ($graph['teams'] as &$teamNode) {
            $teamNode['abilities'] = $this->mergeAbilities([], $teamNode['abilities'] ?? []);
        }

        ksort($graph['teams']);
        ksort($graph['spaces']);

        return $graph;
    }

    private function descendantTeamIds(string $teamId): array
    {
        $teams = DB::table('teams')
            ->select('id', 'parent_id')
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('parent_id');

        return $this->collectDescendantTeamIds($teamId, $teams);
    }

    /**
     * Returns the given team plus all of its ancestors (walking parent_id up to
     * the root). Returns an empty array when $teamId is null.
     *
     * @return array<int, string>
     */
    private function ancestorTeamIds(?string $teamId): array
    {
        if ($teamId === null) {
            return [];
        }

        $teamsById = DB::table('teams')
            ->select('id', 'parent_id')
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('id');

        $ids = [];
        $visited = [];
        $current = $teamId;

        while ($current !== null && ! isset($visited[$current]) && $teamsById->has($current)) {
            $visited[$current] = true;
            $ids[] = $current;
            $current = $teamsById->get($current)->parent_id;
        }

        return $ids;
    }

    private function collectDescendantTeamIds(string $teamId, Collection $childrenByParent): array
    {
        $ids = [$teamId];
        $stack = [$teamId];

        while ($stack !== []) {
            $current = array_pop($stack);
            foreach ($childrenByParent->get($current, collect()) as $child) {
                $ids[] = $child->id;
                $stack[] = $child->id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function decodeAbilities(string $abilities): array
    {
        /** @var array<int, string> $decoded */
        $decoded = json_decode($abilities, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    private function mergeAbilities(array $base, array $incoming): array
    {
        $merged = array_values(array_unique([...$base, ...$incoming]));
        sort($merged);

        return $merged;
    }
}
