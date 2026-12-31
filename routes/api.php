<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthorizationController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Ecosystem SSO Register, Authenticate, & Password Reset (yota-hub <-> yota-core)
    Route::post('/sso/register', [UserController::class, 'ssoRegister']);
    Route::post('/sso/authenticate', [UserController::class, 'ssoAuthenticate']);
    Route::post('/sso/forgot-password', [UserController::class, 'ssoForgotPassword']);
    Route::post('/sso/reset-password', [UserController::class, 'ssoResetPassword']);
    Route::post('/sso/change-password', [UserController::class, 'ssoChangePassword']);
    Route::post('/sso/resend-verification', [UserController::class, 'ssoResendVerification']);

    // Service-to-service or authenticated user sync
    Route::middleware('keycloak.jwt:service_or_user')->group(function (): void {
        Route::post('/users', [UserController::class, 'sync']);
        Route::post('/authorization/check', [AuthorizationController::class, 'check']);
        Route::post('/notifications', [NotificationController::class, 'store']);
        Route::post('/notifications/bulk', [NotificationController::class, 'bulk']);
    });

    // Authenticated user endpoints
    Route::middleware('keycloak.jwt')->group(function (): void {
        // Me
        Route::get('/me', [MeController::class, 'profile']);
        Route::get('/me/applications', [MeController::class, 'applications']);
        Route::get('/me/memberships', [MeController::class, 'memberships']);
        Route::get('/me/permissions', [MeController::class, 'permissions']);

        // Users
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::get('/users/{user}/memberships', [UserController::class, 'memberships']);
        Route::get('/users/{user}/applications', [UserController::class, 'applications']);
        Route::get('/users/{user}/access', [UserController::class, 'applications']);
        Route::post('/users/{user}/access', [UserController::class, 'grantAccess']);
        Route::delete('/users/{user}/access/{app}', [UserController::class, 'revokeAccess']);

        // User Roles
        Route::get('/users/{user}/roles', [AuthorizationController::class, 'userRoles']);
        Route::post('/users/{user}/roles', [AuthorizationController::class, 'assignRole']);
        Route::delete('/users/{user}/roles/{assignment}', [AuthorizationController::class, 'revokeRole']);

        // Memberships
        Route::get('/memberships', [MembershipController::class, 'index']);
        Route::post('/memberships', [MembershipController::class, 'store']);
        Route::get('/memberships/{membership}', [MembershipController::class, 'show']);
        Route::patch('/memberships/{membership}', [MembershipController::class, 'update']);
        Route::post('/memberships/{membership}/approve', [MembershipController::class, 'approve']);
        Route::post('/memberships/{membership}/reject', [MembershipController::class, 'reject']);
        Route::post('/memberships/{membership}/suspend', [MembershipController::class, 'suspend']);

        // Organizations
        Route::get('/organizations', [OrganizationController::class, 'index']);
        Route::post('/organizations', [OrganizationController::class, 'store']);
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show']);
        Route::patch('/organizations/{organization}', [OrganizationController::class, 'update']);
        Route::get('/organizations/{organization}/members', [OrganizationController::class, 'members']);
        Route::get('/organizations/{organization}/roles', [OrganizationController::class, 'roles']);

        // Applications
        Route::get('/applications', [ApplicationController::class, 'index']);
        Route::post('/applications', [ApplicationController::class, 'store']);

        // Roles & Permissions
        Route::get('/roles', [AuthorizationController::class, 'roles']);
        Route::post('/roles', [AuthorizationController::class, 'createRole']);
        Route::get('/permissions', [AuthorizationController::class, 'permissions']);
        Route::post('/roles/{role}/permissions', [AuthorizationController::class, 'syncRolePermissions']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    });
});
