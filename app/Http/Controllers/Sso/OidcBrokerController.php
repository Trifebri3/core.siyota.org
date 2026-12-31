<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Models\UserApplicationAccess;
use App\Services\AuditLogService;
use App\Services\KeycloakJwtVerifier;
use App\Services\OutboxEventService;
use App\Services\YotaIdGenerator;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class OidcBrokerController extends Controller
{
    public function authorize(Request $request): RedirectResponse
    {
        $clientId = (string) $request->query('client_id', '');
        $redirectUri = (string) $request->query('redirect_uri', '');
        $state = (string) $request->query('state', '');
        $nonce = (string) $request->query('nonce', '');
        $codeChallenge = (string) $request->query('code_challenge', '');
        $codeChallengeMethod = (string) $request->query('code_challenge_method', 'S256');

        $client = config("sso.clients.{$clientId}");
        abort_unless(is_array($client), 400, 'Unknown OIDC client_id.');
        abort_unless(in_array($redirectUri, $client['redirect_uris'] ?? [], true), 400, 'Unregistered redirect_uri.');
        abort_unless($codeChallenge !== '' && $codeChallengeMethod === 'S256', 400, 'PKCE S256 is required.');

        $pending = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        // If user already has an active central SSO session on core.siyota.or.id
        if (Auth::check()) {
            $user = Auth::user();
            if (! $user->hasVerifiedEmail()) {
                $request->session()->put('sso_pending_auth', $pending);

                return redirect()->route('verification.notice');
            }

            if (! $user->hasUploadedProfilePhoto()) {
                $request->session()->put('sso_pending_auth', $pending);

                return redirect()->route('account.photo.show');
            }

            return $this->issueCodeAndRedirect($user, $pending, $request);
        }

        // Otherwise store pending OIDC auth and go straight to Google when kc_idp_hint=google
        $request->session()->put('sso_pending_auth', $pending);

        if ($request->query('kc_idp_hint') === 'google') {
            return $this->googleRedirect();
        }

        return redirect()->route('login');
    }

    public function googleRedirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function googleCallback(
        Request $request,
        YotaIdGenerator $yotaIdGenerator,
        OutboxEventService $outbox,
        AuditLogService $audit,
    ): RedirectResponse {
        $googleUser = Socialite::driver('google')->user();
        $googleSub = 'google:'.(string) $googleUser->getId();
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $fullName = (string) ($googleUser->getName() ?: $email);

        [$user, $wasCreated] = DB::transaction(function () use ($googleSub, $email, $fullName, $googleUser, $yotaIdGenerator, $outbox) {
            $existing = User::where('keycloak_sub', $googleSub)->first()
                ?? User::where('email', $email)->first();

            if ($existing) {
                $existing->update([
                    'keycloak_sub' => $googleSub,
                    'full_name' => $fullName,
                    'avatar_url' => $googleUser->getAvatar() ?: $existing->avatar_url,
                    'email_verified_at' => $existing->email_verified_at ?? now(),
                    'account_status' => $existing->account_status === 'pending_verification'
                        ? 'active'
                        : $existing->account_status,
                ]);

                return [$existing, false];
            }

            $user = User::create([
                'yota_id' => $yotaIdGenerator->next(),
                'keycloak_sub' => $googleSub,
                'full_name' => $fullName,
                'email' => $email,
                'avatar_url' => $googleUser->getAvatar(),
                'account_status' => 'active',
                'email_verified_at' => now(),
            ]);

            if ($hub = Application::where('code', 'hub')->first()) {
                UserApplicationAccess::firstOrCreate(
                    ['user_id' => $user->id, 'application_id' => $hub->id],
                    ['status' => 'granted', 'granted_at' => now()]
                );
            }

            $outbox->record(
                eventName: 'user.registered',
                aggregateId: $user->id,
                payload: [
                    'user_id' => $user->id,
                    'yota_id' => $user->yota_id,
                    'provider' => 'google',
                ],
                sourceApplication: 'core',
            );

            return [$user, true];
        });

        abort_if(in_array($user->account_status, ['suspended', 'deactivated'], true), 403, 'Akun YOTA Anda tidak aktif.');

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put('sso_sid', (string) Str::uuid());

        $audit->record(
            action: $wasCreated ? 'sso.google.registered' : 'sso.google.login',
            resourceType: 'user',
            resourceId: $user->id,
            metadata: ['yota_id' => $user->yota_id],
            request: $request,
            actorUserId: $user->id,
        );

        if (! $user->hasUploadedProfilePhoto()) {
            return redirect()->route('account.photo.show');
        }

        $pending = $request->session()->pull('sso_pending_auth');

        if (is_array($pending)) {
            return $this->issueCodeAndRedirect($user, $pending, $request);
        }

        return redirect()->away(env('YOTA_HUB_URL', 'https://hub.siyota.or.id'));
    }

    public function completePendingAuthorization(User $user, array $pending, Request $request): RedirectResponse
    {
        return $this->issueCodeAndRedirect($user, $pending, $request);
    }

    public function token(Request $request): JsonResponse
    {
        $grantType = (string) $request->input('grant_type', '');
        abort_unless($grantType === 'authorization_code', 400, 'Unsupported grant_type.');

        $clientId = (string) $request->input('client_id', '');
        $clientSecret = (string) $request->input('client_secret', '');
        $code = (string) $request->input('code', '');
        $redirectUri = (string) $request->input('redirect_uri', '');
        $codeVerifier = (string) $request->input('code_verifier', '');

        $client = config("sso.clients.{$clientId}");
        abort_unless(is_array($client) && $client['secret'] !== '' && hash_equals((string) $client['secret'], $clientSecret), 401, 'Invalid client credentials.');

        $codeHash = hash('sha256', $code);
        $record = DB::table('sso_auth_codes')
            ->where('code_hash', $codeHash)
            ->where('client_id', $clientId)
            ->where('redirect_uri', $redirectUri)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        abort_unless($record !== null, 400, 'Invalid or expired authorization code.');

        // Verify PKCE S256
        $expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
        abort_unless(hash_equals((string) $record->code_challenge, $expectedChallenge), 400, 'PKCE verification failed.');

        // Mark code single-use immediately
        DB::table('sso_auth_codes')->where('id', $record->id)->update(['used_at' => now()]);

        $user = User::findOrFail($record->user_id);
        $now = time();
        $ttl = (int) config('sso.access_token_ttl', 300);
        $issuer = (string) config('sso.issuer');
        $secret = (string) config('sso.signing_secret');

        $accessToken = JWT::encode([
            'iss' => $issuer,
            'sub' => $user->keycloak_sub,
            'aud' => ['yota-core'],
            'azp' => $clientId,
            'sid' => $record->sid,
            'yota_id' => $user->yota_id,
            'iat' => $now,
            'exp' => $now + $ttl,
        ], $secret, 'HS256');

        $idPayload = [
            'iss' => $issuer,
            'sub' => $user->keycloak_sub,
            'aud' => $clientId,
            'sid' => $record->sid,
            'name' => $user->full_name,
            'email' => $user->email,
            'email_verified' => true,
            'yota_id' => $user->yota_id,
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        if (! empty($record->nonce)) {
            $idPayload['nonce'] = $record->nonce;
        }

        $idToken = JWT::encode($idPayload, $secret, 'HS256');

        return response()->json([
            'access_token' => $accessToken,
            'id_token' => $idToken,
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
        ]);
    }

    public function userinfo(Request $request, KeycloakJwtVerifier $verifier): JsonResponse
    {
        $token = $request->bearerToken();
        abort_unless($token !== null, 401, 'Missing Bearer token.');

        $claims = $verifier->verify($token);
        $user = User::where('keycloak_sub', (string) $claims['sub'])->firstOrFail();

        return response()->json([
            'sub' => $user->keycloak_sub,
            'name' => $user->full_name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'yota_id' => $user->yota_id,
            'picture' => $user->avatar_url,
            'photo_uploaded' => $user->hasUploadedProfilePhoto(),
            'core_user_id' => $user->id,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $sid = (string) $request->session()->get('sso_sid', '');
        $sub = $user?->keycloak_sub;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Fan out OIDC Back-Channel Logout to all ecosystem apps
        if ($sub || $sid) {
            $logoutToken = JWT::encode([
                'iss' => (string) config('sso.issuer'),
                'sub' => $sub,
                'sid' => $sid,
                'iat' => time(),
                'jti' => (string) Str::uuid(),
                'events' => [
                    'http://schemas.openid.net/event/backchannel-logout' => (object) [],
                ],
            ], (string) config('sso.signing_secret'), 'HS256');

            foreach (config('sso.clients', []) as $client) {
                if (! empty($client['backchannel_logout_url'])) {
                    try {
                        Http::asForm()->timeout(2)->post($client['backchannel_logout_url'], [
                            'logout_token' => $logoutToken,
                        ]);
                    } catch (Throwable) {
                        // Best-effort fan-out; never block user logout redirect
                    }
                }
            }
        }

        $redirect = (string) $request->query('post_logout_redirect_uri', env('YOTA_HUB_URL', 'https://hub.siyota.or.id'));

        return redirect()->away($redirect);
    }

    private function issueCodeAndRedirect(User $user, array $pending, Request $request): RedirectResponse
    {
        $rawCode = Str::random(64);
        $sid = (string) ($request->session()->get('sso_sid') ?: Str::uuid());
        $request->session()->put('sso_sid', $sid);

        DB::table('sso_auth_codes')->insert([
            'id' => (string) Str::uuid(),
            'code_hash' => hash('sha256', $rawCode),
            'user_id' => $user->id,
            'client_id' => $pending['client_id'],
            'redirect_uri' => $pending['redirect_uri'],
            'code_challenge' => $pending['code_challenge'],
            'code_challenge_method' => 'S256',
            'nonce' => $pending['nonce'] ?: null,
            'sid' => $sid,
            'expires_at' => now()->addSeconds((int) config('sso.auth_code_ttl', 60)),
            'created_at' => now(),
        ]);

        $separator = str_contains($pending['redirect_uri'], '?') ? '&' : '?';

        return redirect()->away($pending['redirect_uri'].$separator.http_build_query([
            'code' => $rawCode,
            'state' => $pending['state'],
        ]));
    }
}
