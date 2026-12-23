<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        return $this->success(Application::orderBy('code')->get(), 'Applications retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:applications,code'],
            'name' => ['required', 'string', 'max:100'],
            'base_url' => ['required', 'url', 'max:255'],
            'keycloak_client_id' => ['required', 'string', 'max:100', 'unique:applications,keycloak_client_id'],
        ]);

        $application = Application::create($validated + ['status' => 'active']);

        return $this->success($application, 'Application registered successfully', 201);
    }
}
