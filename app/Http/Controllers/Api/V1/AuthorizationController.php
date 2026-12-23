<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Application;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditLogService;
use App\Services\AuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthorizationController extends Controller
{
    use ApiResponse;

    public function roles(): JsonResponse
    {
        return $this->success(Role::with('permissions:id,code,module')->get(), 'Roles retrieved successfully');
    }

    public function createRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80', 'unique:roles,code'],
            'name' => ['required', 'string', 'max:100'],
            'scope_level' => ['required', 'in:global,organization,contextual'],
            'description' => ['nullable', 'string'],
        ]);

        $role = Role::create($validated + ['is_system' => false]);

        return $this->success($role, 'Role created successfully', 201);
    }

    public function permissions(): JsonResponse
    {
        return $this->success(Permission::orderBy('module')->orderBy('code')->get(), 'Permissions retrieved successfully');
    }

    public function syncRolePermissions(Request $request, Role $role, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'permission_codes' => ['required', 'array'],
            'permission_codes.*' => ['string', 'exists:permissions,code'],
        ]);

        $permissionIds = Permission::whereIn('code', $validated['permission_codes'])->pluck('id')->all();
        $role->permissions()->sync($permissionIds);

        $audit->record('role.permissions.synced', 'role', $role->id, $validated, $request);

        return $this->success($role->load('permissions:id,code,module'), 'Role permissions updated');
    }

    public function userRoles(User $user): JsonResponse
    {
        return $this->success(
            $user->roleAssignments()->active()->with(['role:id,code,name,scope_level', 'application:id,code,name', 'organization:id,name,slug'])->get(),
            'User roles retrieved successfully'
        );
    }

    public function assignRole(Request $request, User $user, AuditLogService $audit): JsonResponse
    {
        $validated = $request->validate([
            'role_code' => ['required', 'string', 'exists:roles,code'],
            'application_code' => ['nullable', 'string', 'exists:applications,code'],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'context_type' => ['nullable', 'string', 'max:50'],
            'context_id' => ['nullable', 'uuid'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $role = Role::where('code', $validated['role_code'])->firstOrFail();
        $applicationId = ! empty($validated['application_code'])
            ? Application::where('code', $validated['application_code'])->value('id')
            : null;

        $assignment = UserRoleAssignment::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'application_id' => $applicationId,
            'organization_id' => $validated['organization_id'] ?? null,
            'context_type' => $validated['context_type'] ?? null,
            'context_id' => $validated['context_id'] ?? null,
            'granted_by' => $request->user()?->id,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        $audit->record('user.role.assigned', 'user_role_assignment', $assignment->id, $validated, $request);

        return $this->success($assignment->load('role:id,code,name'), 'Role assigned successfully', 201);
    }

    public function revokeRole(Request $request, User $user, UserRoleAssignment $assignment, AuditLogService $audit): Response
    {
        abort_unless($assignment->user_id === $user->id, 404);

        $assignmentId = $assignment->id;
        $assignment->delete();

        $audit->record('user.role.revoked', 'user_role_assignment', $assignmentId, ['user_id' => $user->id], $request);

        return response()->noContent();
    }

    public function check(Request $request, AuthorizationService $authz): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'permission' => ['required', 'string', 'max:120'],
            'application_code' => ['nullable', 'string', 'max:50'],
            'organization_id' => ['nullable', 'uuid'],
            'context_type' => ['nullable', 'string', 'max:50'],
            'context_id' => ['nullable', 'uuid'],
        ]);

        $user = User::findOrFail($validated['user_id']);

        $result = $authz->check(
            user: $user,
            permissionCode: $validated['permission'],
            applicationCode: $validated['application_code'] ?? null,
            organizationId: $validated['organization_id'] ?? null,
            contextType: $validated['context_type'] ?? null,
            contextId: $validated['context_id'] ?? null,
        );

        return $this->success($result, 'Authorization evaluated');
    }
}
