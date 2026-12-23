<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Services\AuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    use ApiResponse;

    public function profile(Request $request): JsonResponse
    {
        return $this->success($request->user(), 'User profile retrieved successfully');
    }

    public function applications(Request $request): JsonResponse
    {
        $apps = $request->user()
            ->applicationAccess()
            ->where('status', 'granted')
            ->with('application')
            ->get()
            ->pluck('application')
            ->filter()
            ->values();

        return $this->success($apps, 'Accessible applications retrieved successfully');
    }

    public function memberships(Request $request): JsonResponse
    {
        $memberships = $request->user()
            ->memberships()
            ->with('organization:id,name,slug,type')
            ->latest()
            ->get();

        return $this->success($memberships, 'Memberships retrieved successfully');
    }

    public function permissions(Request $request, AuthorizationService $authz): JsonResponse
    {
        $effective = $authz->effectivePermissions(
            user: $request->user(),
            applicationCode: $request->query('application_code'),
            organizationId: $request->query('organization_id'),
        );

        return $this->success($effective, 'Effective permissions retrieved successfully');
    }
}
