<?php

return [
    'signing_secret' => env('YOTA_SSO_SIGNING_SECRET', env('APP_KEY')),
    'issuer' => rtrim((string) env('APP_URL', 'https://core.siyota.org'), '/').'/realms/yota',
    'access_token_ttl' => (int) env('YOTA_SSO_ACCESS_TOKEN_TTL', 300),
    'auth_code_ttl' => 60,

    'clients' => [
        'yota-hub' => [
            'secret' => env('SSO_CLIENT_HUB_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_HUB_REDIRECTS', 'https://hub.siyota.org/auth/callback,http://localhost:8002/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_HUB_LOGOUT_URL', 'https://hub.siyota.org/auth/backchannel-logout'),
        ],
        'yota-edu' => [
            'secret' => env('SSO_CLIENT_EDU_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_EDU_REDIRECTS', 'https://edu.siyota.org/auth/callback,http://localhost:8003/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_EDU_LOGOUT_URL', 'https://edu.siyota.org/auth/backchannel-logout'),
        ],
        'yota-os' => [
            'secret' => env('SSO_CLIENT_OS_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_OS_REDIRECTS', 'https://os.siyota.org/auth/yota/callback,http://localhost:8004/auth/yota/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_OS_LOGOUT_URL', 'https://os.siyota.org/auth/backchannel-logout'),
        ],
        'yota-ruma' => [
            'secret' => env('SSO_CLIENT_RUMA_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_RUMA_REDIRECTS', 'https://ruma.siyota.org/auth/callback,http://localhost:8005/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_RUMA_LOGOUT_URL', 'https://ruma.siyota.org/auth/backchannel-logout'),
        ],
    ],
];
