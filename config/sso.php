<?php

return [
    'signing_secret' => env('YOTA_SSO_SIGNING_SECRET', env('APP_KEY')),
    'issuer' => rtrim((string) env('APP_URL', 'https://core.siyota.or.id'), '/').'/realms/yota',
    'access_token_ttl' => (int) env('YOTA_SSO_ACCESS_TOKEN_TTL', 300),
    'auth_code_ttl' => 60,

    'clients' => [
        'yota-hub' => [
            'secret' => env('SSO_CLIENT_HUB_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_HUB_REDIRECTS', 'https://hub.siyota.or.id/auth/callback,http://localhost:8002/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_HUB_LOGOUT_URL', 'https://hub.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-edu' => [
            'secret' => env('SSO_CLIENT_EDU_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_EDU_REDIRECTS', 'https://edu.siyota.or.id/auth/callback,http://localhost:8003/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_EDU_LOGOUT_URL', 'https://edu.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-os' => [
            'secret' => env('SSO_CLIENT_OS_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_OS_REDIRECTS', 'https://os.siyota.or.id/auth/yota/callback,http://localhost:8004/auth/yota/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_OS_LOGOUT_URL', 'https://os.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-ruma' => [
            'secret' => env('SSO_CLIENT_RUMA_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_RUMA_REDIRECTS', 'https://ruma.siyota.or.id/auth/callback,http://localhost:8005/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_RUMA_LOGOUT_URL', 'https://ruma.siyota.or.id/auth/backchannel-logout'),
        ],
        // SIYOTA Internal Digital Workspace Clients
        'yota-access' => [
            'secret' => env('SSO_CLIENT_ACCESS_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_ACCESS_REDIRECTS', 'https://access.siyota.or.id/auth/callback,http://localhost:8010/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_ACCESS_LOGOUT_URL', 'https://access.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-adm' => [
            'secret' => env('SSO_CLIENT_ADM_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_ADM_REDIRECTS', 'https://adm.siyota.or.id/auth/yota/callback,http://localhost:8011/auth/yota/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_ADM_LOGOUT_URL', 'https://adm.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-p' => [
            'secret' => env('SSO_CLIENT_P_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_P_REDIRECTS', 'https://p.siyota.or.id/auth/callback,http://localhost:8012/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_P_LOGOUT_URL', 'https://p.siyota.or.id/auth/backchannel-logout'),
        ],
        'yota-form' => [
            'secret' => env('SSO_CLIENT_FORM_SECRET', ''),
            'redirect_uris' => array_filter(explode(',', (string) env('SSO_CLIENT_FORM_REDIRECTS', 'https://form.siyota.or.id/auth/callback,http://localhost:8013/auth/callback'))),
            'backchannel_logout_url' => env('SSO_CLIENT_FORM_LOGOUT_URL', 'https://form.siyota.or.id/auth/backchannel-logout'),
        ],
    ],
];
