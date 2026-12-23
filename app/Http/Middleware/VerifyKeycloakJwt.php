<?php

namespace App\Http\Middleware;

use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\KeycloakJwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerifyKeycloakJwt
{
    use ApiResponse;

    public function __construct(private readonly KeycloakJwtVerifier $verifier) {}

    public function handle(Request $request, Closure $next, string $mode = 'user'): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->error('Authentication token is required.', 'UNAUTHENTICATED', 401);
        }

        try {
            $claims = $this->verifier->verify($token);
        } catch (Throwable $e) {
            return $this->error('Invalid or expired authentication token.', 'UNAUTHENTICATED', 401);
        }

        $request->attributes->set('jwt_claims', $claims);

        $sub = (string) $claims['sub'];
        $user = User::where('keycloak_sub', $sub)->first();

        if ($mode === 'service_or_user' && ! $user) {
            // Allow trusted service-account M2M calls (e.g. POST /users sync from Hub)
            return $next($request);
        }

        if (! $user) {
            return $this->error('User identity is not synchronized with YOTA Core.', 'USER_NOT_PROVISIONED', 401);
        }

        if (in_array($user->account_status, ['suspended', 'deactivated'], true)) {
            return $this->error('Your YOTA account is not active.', 'ACCOUNT_INACTIVE', 403);
        }

        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}
