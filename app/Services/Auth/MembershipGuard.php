<?php

namespace App\Services\Auth;

use App\Enums\RoleScope;
use App\Models\Management\Role;
use App\Models\Management\Space;
use App\Models\Management\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Guards membership mutations against privilege escalation and orphaned
 * resources. Levels come from the role catalog (100–300 for system roles);
 * an actor may never grant a role above their own effective level or with
 * abilities beyond their own, nor modify a member who outranks them. Root outranks everyone only while
 * elevated; otherwise their own memberships count like anyone else's.
 */
class MembershipGuard
{
    public function __construct(
        private readonly AuthorizationService $authorizationService,
        private readonly RoleService $roleService,
    ) {}

    public function effectiveTeamLevel(User $actor, Team $team): int
    {
        if ($actor->isElevatedRoot()) {
            return PHP_INT_MAX;
        }

        $levels = array_map(
            fn (string $key) => (int) config("authorization.roles.team.{$key}.level", 0),
            $this->authorizationService->teamRoleKeysForTeam($actor, $team),
        );

        return $levels === [] ? 0 : max($levels);
    }

    public function effectiveSpaceLevel(User $actor, Space $space): int
    {
        if ($actor->isElevatedRoot()) {
            return PHP_INT_MAX;
        }

        $levels = array_map(
            fn (string $key) => (int) config("authorization.roles.team.{$key}.level", 0),
            $this->authorizationService->teamRoleKeysForSpace($actor, $space),
        );

        $spaceRoleKey = $this->authorizationService->spaceRoleKeyForSpace($actor, $space);
        if ($spaceRoleKey !== null) {
            try {
                $levels[] = $this->roleService->resolveSpaceRole($spaceRoleKey, $space->team)->level;
            } catch (ValidationException) {
                // Stale role key in the cached graph — ignore.
            }
        }

        return $levels === [] ? 0 : max($levels);
    }

    public function ensureCanAssignTeamRole(User $actor, Team $team, Role|string $role): void
    {
        $role = $role instanceof Role ? $role : $this->roleService->resolveTeamRole($role);

        if ($role->level > $this->effectiveTeamLevel($actor, $team)) {
            $this->denyRole();
        }

        if ($actor->isElevatedRoot()) {
            return;
        }

        if (array_diff($role->abilities ?? [], $this->authorizationService->abilitiesForTeam($actor, $team)) !== []) {
            $this->denyAbilities();
        }
    }

    /**
     * The level alone says nothing about a custom role: one at level 120 can
     * carry `space.delete`. So every ability of the role must also be one the
     * actor holds in the space, or — when the actor's own rank comes from a
     * system space role or an inherited team role (not a restricted custom
     * role) — one a system role at or below that non-custom rank holds. That
     * keeps a team owner able to assign Editor without letting a restricted
     * custom-role holder mint a full system Admin via invite/add, and never
     * applies to self-assignment.
     */
    public function ensureCanAssignSpaceRole(User $actor, Space $space, Role|string $role, ?User $subject = null): void
    {
        $role = $role instanceof Role ? $role : $this->roleService->resolveSpaceRole($role, $space->team);
        $level = $this->effectiveSpaceLevel($actor, $space);

        if ($role->level > $level) {
            $this->denyRole();
        }

        if ($actor->isElevatedRoot()) {
            return;
        }

        $ceiling = $this->authorizationService->abilitiesForSpace($actor, $space);
        $selfAssignment = $subject !== null && $subject->is($actor);

        if (! $selfAssignment) {
            $systemLevel = $this->nonCustomSpaceLevel($actor, $space);
            foreach (config('authorization.roles.space', []) as $systemRole) {
                if ($systemRole['level'] <= $systemLevel) {
                    $ceiling = [...$ceiling, ...$systemRole['abilities']];
                }
            }
        }

        if (array_diff($role->abilities ?? [], $ceiling) !== []) {
            $this->denyAbilities();
        }
    }

    /**
     * Highest space-equivalent level the actor holds from inherited team roles
     * or a built-in system space role (excluding custom space roles).
     */
    private function nonCustomSpaceLevel(User $actor, Space $space): int
    {
        $levels = array_map(
            fn (string $key) => (int) config("authorization.roles.team.{$key}.level", 0),
            $this->authorizationService->teamRoleKeysForSpace($actor, $space),
        );

        $spaceRoleKey = $this->authorizationService->spaceRoleKeyForSpace($actor, $space);
        $systemSpaceRoles = config('authorization.roles.space', []);
        if ($spaceRoleKey !== null && array_key_exists($spaceRoleKey, $systemSpaceRoles)) {
            $levels[] = (int) ($systemSpaceRoles[$spaceRoleKey]['level'] ?? 0);
        }

        return $levels === [] ? 0 : max($levels);
    }

    public function ensureCanManageTeamMember(User $actor, Team $team, User|string $subject): void
    {
        $subjectLevel = $this->memberTeamRole($team, $subject)?->level ?? 0;

        if ($subjectLevel > $this->effectiveTeamLevel($actor, $team)) {
            $this->denyMember();
        }
    }

    public function ensureCanManageSpaceMember(User $actor, Space $space, User|string $subject): void
    {
        $subjectLevel = $this->memberSpaceRole($space, $subject)?->level ?? 0;

        if ($subjectLevel > $this->effectiveSpaceLevel($actor, $space)) {
            $this->denyMember();
        }
    }

    /**
     * A team must always keep at least one direct owner; otherwise nobody
     * short of root could administer it again. Spaces are exempt — their
     * owning team's owners retain full space management via inheritance.
     */
    public function ensureTeamRetainsOwner(Team $team, User|string $subject): void
    {
        $subjectId = $subject instanceof User ? $subject->id : $subject;

        $currentRole = $this->memberTeamRole($team, $subjectId);
        if (! $currentRole || $currentRole->key !== 'owner') {
            return;
        }

        $otherOwners = $team->users()
            ->wherePivotNotIn('user_id', [$subjectId])
            ->join('roles', 'roles.id', '=', 'team_user.role_id')
            ->where('roles.scope', RoleScope::TEAM->value)
            ->where('roles.key', 'owner')
            ->exists();

        if (! $otherOwners) {
            throw ValidationException::withMessages([
                'role' => [__('This is the team\'s only owner. Assign another owner before removing or demoting them.')],
            ]);
        }
    }

    public function memberTeamRole(Team $team, User|string $subject): ?Role
    {
        $subjectId = $subject instanceof User ? $subject->id : $subject;
        $roleId = $team->users()->where('users.id', $subjectId)->first()?->pivot?->role_id;

        return $roleId ? Role::query()->find($roleId) : null;
    }

    public function memberSpaceRole(Space $space, User|string $subject): ?Role
    {
        $subjectId = $subject instanceof User ? $subject->id : $subject;
        $roleId = $space->users()->where('users.id', $subjectId)->first()?->pivot?->role_id;

        return $roleId ? Role::query()->find($roleId) : null;
    }

    private function denyRole(): never
    {
        throw ValidationException::withMessages([
            'role' => [__('You cannot assign a role above your own.')],
        ]);
    }

    private function denyAbilities(): never
    {
        throw ValidationException::withMessages([
            'role' => [__('You cannot assign a role with rights you do not have yourself.')],
        ]);
    }

    private function denyMember(): never
    {
        throw ValidationException::withMessages([
            'user' => [__('You cannot modify a member with a higher role than your own.')],
        ]);
    }
}
