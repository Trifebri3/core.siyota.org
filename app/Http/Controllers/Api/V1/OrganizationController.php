<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return $this->paginated(
            Organization::query()->with('parent:id,name,slug')->latest()->paginate($perPage),
            'Organizations retrieved successfully'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'unique:organizations,slug'],
            'type' => ['required', 'in:foundation,center,unit,division,partner,community'],
            'description' => ['nullable', 'string'],
        ]);

        $organization = Organization::create($validated + ['status' => 'active']);

        return $this->success($organization, 'Organization created successfully', 201);
    }

    public function show(Organization $organization): JsonResponse
    {
        return $this->success($organization->load(['parent:id,name,slug', 'children:id,parent_id,name,slug,type']), 'Organization retrieved successfully');
    }

    public function update(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'uuid', 'exists:organizations,id'],
            'name' => ['sometimes', 'string', 'max:150'],
            'type' => ['sometimes', 'in:foundation,center,unit,division,partner,community'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:active,inactive,archived'],
        ]);

        $organization->update($validated);

        return $this->success($organization->fresh(), 'Organization updated successfully');
    }

    public function members(Organization $organization): JsonResponse
    {
        return $this->success(
            $organization->memberships()->with('user:id,yota_id,full_name,email')->get(),
            'Organization members retrieved successfully'
        );
    }

    public function roles(Organization $organization): JsonResponse
    {
        return $this->success(
            $organization->roleAssignments()->active()->with(['user:id,yota_id,full_name', 'role:id,code,name'])->get(),
            'Organization roles retrieved successfully'
        );
    }
}
