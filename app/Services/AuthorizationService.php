<?php

namespace App\Services;

use App\Models\Application;
use App\Models\User;

class AuthorizationService
{
    /**
     * Evaluate 3-layer RBAC (Global -> Organization -> Contextual).
     *
     * @return array{allowed: bool, matched_scope: string, matched_role: ?string}
     */
    public function check(
        User $user,
        string $permissionCode,
        ?string $applicationCode = null,
        ?string $organizationId = null,
        ?string $contextType = null,
        ?string $contextId = null,
    ): array {
        if (! $user->isActive()) {
            return ['allowed' => false, 'matched_scope' => 'none', 'matched_role' => null];
        }

        $applicationId = $applicationCode
            ? Application::where('code', $applicationCode)->value('id')
            : null;

        $assignments = $user->roleAssignments()
            ->active()
            ->with(['role.permissions'])
            ->get();

        // Layer 1: Global scope
        foreach ($assignments as $assignment) {
            $isGlobal = $assignment->organization_id === null
                && $assignment->application_id === null
                && $assignment->context_type === null
                && $assignment->context_id === null;

            if ($isGlobal && $this->roleHasPermission($assignment->role, $permissionCode)) {
                return [
                    'allowed' => true,
                    'matched_scope' => 'global',
                    'matched_role' => $assignment->role->code,
                ];
            }
        }

        // Layer 2: Organization scope
        if ($organizationId !== null) {
            foreach ($assignments as $assignment) {
                $isOrgScoped = $assignment->organization_id === $organizationId
                    && $assignment->context_type === null
                    && $assignment->context_id === null
                    && ($assignment->application_id === null || $assignment->application_id === $applicationId);

                if ($isOrgScoped && $this->roleHasPermission($assignment->role, $permissionCode)) {
                    return [
                        'allowed' => true,
                        'matched_scope' => 'organization',
                        'matched_role' => $assignment->role->code,
                    ];
                }
            }
        }

        // Layer 3: Contextual scope (project, course, program, area)
        if ($contextType !== null && $contextId !== null) {
            foreach ($assignments as $assignment) {
                $matchesContext = $assignment->context_type === $contextType
                    && $assignment->context_id === $contextId
                    && ($applicationId === null || $assignment->application_id === null || $assignment->application_id === $applicationId);

                if ($matchesContext && $this->roleHasPermission($assignment->role, $permissionCode)) {
                    return [
                        'allowed' => true,
                        'matched_scope' => 'contextual',
                        'matched_role' => $assignment->role->code,
                    ];
                }
            }
        }

        return ['allowed' => false, 'matched_scope' => 'none', 'matched_role' => null];
    }

    /**
     * Build effective permissions grouped by scope for /me/permissions.
     */
    public function effectivePermissions(User $user, ?string $applicationCode = null, ?string $organizationId = null): array
    {
        if (! $user->isActive()) {
            return ['global' => [], 'organizations' => (object) [], 'contexts' => []];
        }

        $applicationId = $applicationCode
            ? Application::where('code', $applicationCode)->value('id')
            : null;

        $assignments = $user->roleAssignments()
            ->active()
            ->with(['role.permissions', 'application'])
            ->get();

        $global = [];
        $organizations = [];
        $contexts = [];

        foreach ($assignments as $assignment) {
            $permCodes = $assignment->role->permissions->pluck('code')->all();

            if ($assignment->organization_id === null && $assignment->context_type === null) {
                $global = array_values(array_unique(array_merge($global, $permCodes)));

                continue;
            }

            if ($assignment->organization_id !== null && $assignment->context_type === null) {
                if ($organizationId !== null && $assignment->organization_id !== $organizationId) {
                    continue;
                }
                $orgKey = $assignment->organization_id;
                $organizations[$orgKey] = array_values(array_unique(array_merge($organizations[$orgKey] ?? [], $permCodes)));

                continue;
            }

            if ($assignment->context_type !== null && $assignment->context_id !== null) {
                if ($applicationId !== null && $assignment->application_id !== $applicationId) {
                    continue;
                }
                $contexts[] = [
                    'application_code' => $assignment->application?->code,
                    'context_type' => $assignment->context_type,
                    'context_id' => $assignment->context_id,
                    'permissions' => $permCodes,
                ];
            }
        }

        return [
            'global' => $global,
            'organizations' => empty($organizations) ? (object) [] : $organizations,
            'contexts' => $contexts,
        ];
    }

    private function roleHasPermission($role, string $permissionCode): bool
    {
        if (! $role) {
            return false;
        }

        return $role->permissions->contains('code', $permissionCode);
    }
}
