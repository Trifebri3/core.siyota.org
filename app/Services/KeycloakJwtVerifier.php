<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class KeycloakJwtVerifier
{
    /**
     * Verify either a built-in YOTA Core SSO JWT (Hostinger mode)
     * or a Keycloak RS256 JWKS JWT (VPS mode).
     *
     * @return array<string, mixed>
     */
    public function verify(string $token): array
    {
        JWT::$leeway = (int) config('keycloak.leeway', 30);

        $driver = (string) config('keycloak.driver', 'core_sso');

        if ($driver === 'core_sso') {
            $secret = (string) config('sso.signing_secret');
            if ($secret === '') {
                throw new RuntimeException('SSO signing secret is not configured.');
            }
            $decoded = (array) JWT::decode($token, new Key($secret, 'HS256'));
            $expectedIssuer = (string) config('sso.issuer');
        } else {
            $keys = $this->getKeys(forceRefresh: false);
            try {
                $decoded = (array) JWT::decode($token, $keys);
            } catch (Throwable $e) {
                $keys = $this->getKeys(forceRefresh: true);
                $decoded = (array) JWT::decode($token, $keys);
            }
            $expectedIssuer = (string) config('keycloak.issuer');
        }

        if (($decoded['iss'] ?? null) !== $expectedIssuer) {
            throw new RuntimeException('Invalid token issuer.');
        }

        $expectedAudience = (string) config('keycloak.audience');
        $aud = $decoded['aud'] ?? [];
        $audiences = is_array($aud) ? $aud : [$aud];

        if ($expectedAudience !== '' && ! in_array($expectedAudience, $audiences, true)) {
            throw new RuntimeException('Invalid token audience.');
        }

        if (empty($decoded['sub'])) {
            throw new RuntimeException('Token missing subject (sub) claim.');
        }

        return $decoded;
    }

    /**
     * @return array<string, Key>
     */
    protected function getKeys(bool $forceRefresh): array
    {
        $cacheKey = 'yota_core.keycloak_jwks';

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $jwks = Cache::remember($cacheKey, (int) config('keycloak.jwks_cache_ttl', 900), function () {
            $response = Http::timeout(5)->get((string) config('keycloak.jwks_uri'));

            if (! $response->successful()) {
                throw new RuntimeException('Unable to fetch Keycloak JWKS.');
            }

            return $response->json();
        });

        if (! is_array($jwks) || empty($jwks['keys'])) {
            throw new RuntimeException('Invalid JWKS payload from Keycloak.');
        }

        return JWK::parseKeySet($jwks);
    }
}
