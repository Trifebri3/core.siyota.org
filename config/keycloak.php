<?php

return [
    // 'core_sso' for Hostinger Shared Hosting (built-in OIDC + Google)
    // 'keycloak' for VPS/Docker with dedicated Keycloak server
    'driver' => env('OIDC_DRIVER', 'core_sso'),
    'base_url' => env('KEYCLOAK_BASE_URL', env('APP_URL', 'https://core.siyota.or.id')),
    'realm' => env('KEYCLOAK_REALM', 'yota'),
    'issuer' => env('KEYCLOAK_ISSUER', rtrim((string) env('KEYCLOAK_BASE_URL', env('APP_URL', 'https://core.siyota.or.id')), '/').'/realms/'.env('KEYCLOAK_REALM', 'yota')),
    'jwks_uri' => env('KEYCLOAK_JWKS_URI', rtrim((string) env('KEYCLOAK_BASE_URL', 'https://id.siyota.or.id'), '/').'/realms/'.env('KEYCLOAK_REALM', 'yota').'/protocol/openid-connect/certs'),
    'audience' => env('KEYCLOAK_AUDIENCE', 'yota-core'),
    'leeway' => (int) env('KEYCLOAK_JWT_LEEWAY', 30),
    'jwks_cache_ttl' => (int) env('KEYCLOAK_JWKS_CACHE_TTL', 900),
];
