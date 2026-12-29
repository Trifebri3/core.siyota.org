<?php

namespace Tests\Feature;

use Database\Seeders\YotaCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class CoreSsoBrokerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(YotaCoreSeeder::class);

        config()->set('sso.signing_secret', 'test-super-secret-signing-key-64-chars-long-0123456789abcdef');
        config()->set('sso.clients.yota-hub.secret', 'hub-secret-123');
        config()->set('sso.clients.yota-hub.redirect_uris', ['https://hub.siyota.or.id/auth/callback']);
        config()->set('sso.clients.yota-edu.secret', 'edu-secret-456');
        config()->set('sso.clients.yota-edu.redirect_uris', ['https://edu.siyota.or.id/auth/callback']);
        config()->set('keycloak.driver', 'core_sso');
    }

    public function test_full_hostinger_google_sso_pkce_flow_and_single_use_code(): void
    {
        $codeVerifier = 'verifier_super_secure_random_string_for_pkce_s256_testing_12345';
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        // 1. Hub initiates OIDC auth -> redirects to Google OAuth
        $authResponse = $this->get('/realms/yota/protocol/openid-connect/auth?'.http_build_query([
            'client_id' => 'yota-hub',
            'redirect_uri' => 'https://hub.siyota.or.id/auth/callback',
            'response_type' => 'code',
            'state' => 'state-hub-1',
            'nonce' => 'nonce-hub-1',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]));

        $authResponse->assertRedirect(route('sso.google.redirect'));

        // 2. Google returns user -> Core provisions YT-000001 and redirects to Hub with auth code
        $fakeGoogleUser = Mockery::mock(SocialiteUser::class);
        $fakeGoogleUser->shouldReceive('getId')->andReturn('10987654321');
        $fakeGoogleUser->shouldReceive('getEmail')->andReturn('nisa@gmail.com');
        $fakeGoogleUser->shouldReceive('getName')->andReturn('Nisa Rahmawati');
        $fakeGoogleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($fakeGoogleUser);

        $callbackResponse = $this->get('/oauth/google/callback');
        $callbackResponse->assertRedirect(route('account.photo.show'));

        // 2b. User wajib upload foto profil di Pusat Akun -> setelah upload baru diarahkan ke Hub dengan auth code
        $photoUploadResponse = $this->post(route('account.photo.store'), [
            'photo' => UploadedFile::fake()->image('nisa-profile.jpg', 300, 300),
        ]);
        $photoUploadResponse->assertRedirect();

        $redirectUrl = (string) $photoUploadResponse->headers->get('Location');
        $this->assertStringStartsWith('https://hub.siyota.or.id/auth/callback?', $redirectUrl);

        parse_str((string) parse_url($redirectUrl, PHP_URL_QUERY), $query);
        $this->assertSame('state-hub-1', $query['state']);
        $this->assertNotEmpty($query['code']);

        // 3. Hub exchanges code + PKCE code_verifier for tokens
        $tokenResponse = $this->post('/realms/yota/protocol/openid-connect/token', [
            'grant_type' => 'authorization_code',
            'client_id' => 'yota-hub',
            'client_secret' => 'hub-secret-123',
            'redirect_uri' => 'https://hub.siyota.or.id/auth/callback',
            'code' => $query['code'],
            'code_verifier' => $codeVerifier,
        ]);

        $tokenResponse->assertOk()
            ->assertJsonStructure(['access_token', 'id_token', 'token_type', 'expires_in']);

        $accessToken = (string) $tokenResponse->json('access_token');

        // 4. Reusing the same code must fail (single-use)
        $this->post('/realms/yota/protocol/openid-connect/token', [
            'grant_type' => 'authorization_code',
            'client_id' => 'yota-hub',
            'client_secret' => 'hub-secret-123',
            'redirect_uri' => 'https://hub.siyota.or.id/auth/callback',
            'code' => $query['code'],
            'code_verifier' => $codeVerifier,
        ])->assertStatus(400);

        // 5. Access token works on OIDC userinfo AND /api/v1/me
        $this->withToken($accessToken)
            ->getJson('/realms/yota/protocol/openid-connect/userinfo')
            ->assertOk()
            ->assertJsonPath('yota_id', 'YT-000001')
            ->assertJsonPath('email', 'nisa@gmail.com')
            ->assertJsonPath('photo_uploaded', true);

        $this->withToken($accessToken)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.yota_id', 'YT-000001');

        // 6. Opening YOTA EDU reuses central SSO session directly without Google login again!
        $eduAuth = $this->get('/realms/yota/protocol/openid-connect/auth?'.http_build_query([
            'client_id' => 'yota-edu',
            'redirect_uri' => 'https://edu.siyota.or.id/auth/callback',
            'response_type' => 'code',
            'state' => 'state-edu-2',
            'nonce' => 'nonce-edu-2',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]));

        $eduAuth->assertRedirect();
        $this->assertStringStartsWith('https://edu.siyota.or.id/auth/callback?', (string) $eduAuth->headers->get('Location'));
    }
}
