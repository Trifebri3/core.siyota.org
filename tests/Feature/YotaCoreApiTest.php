<?php

namespace Tests\Feature;

use App\Models\IntegrationEvent;
use App\Models\Organization;
use App\Models\User;
use App\Services\KeycloakJwtVerifier;
use Database\Seeders\YotaCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class YotaCoreApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(YotaCoreSeeder::class);
    }

    private function fakeKeycloakSub(string $sub): void
    {
        $this->app->instance(KeycloakJwtVerifier::class, new class($sub) extends KeycloakJwtVerifier
        {
            public function __construct(private readonly string $sub) {}

            public function verify(string $token): array
            {
                return [
                    'iss' => 'https://id.siyota.or.id/realms/yota',
                    'sub' => $this->sub,
                    'aud' => ['yota-core'],
                    'azp' => 'yota-hub',
                ];
            }
        });
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }

    public function test_user_sync_generates_yota_id_grants_hub_access_and_records_outbox_event(): void
    {
        $this->fakeKeycloakSub('svc-hub-account');

        $response = $this->withToken('fake-service-jwt')->postJson('/api/v1/users', [
            'keycloak_sub' => 'kc-sub-001',
            'full_name' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
            'email_verified' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.yota_id', 'YT-000001')
            ->assertJsonPath('data.email', 'budi@example.com')
            ->assertJsonPath('data.account_status', 'active');

        $this->assertDatabaseHas('integration_events', [
            'event_name' => 'user.registered',
            'status' => 'pending',
        ]);

        // Re-syncing same keycloak_sub is idempotent and keeps YT-000001
        $this->withToken('fake-service-jwt')->postJson('/api/v1/users', [
            'keycloak_sub' => 'kc-sub-001',
            'full_name' => 'Budi Santoso Updated',
            'email' => 'budi@example.com',
            'email_verified' => true,
        ])->assertStatus(200)
            ->assertJsonPath('data.yota_id', 'YT-000001')
            ->assertJsonPath('data.full_name', 'Budi Santoso Updated');

        // Authenticated user can fetch /me and default hub access
        $this->fakeKeycloakSub('kc-sub-001');

        $this->withToken('fake-user-jwt')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.yota_id', 'YT-000001');

        $this->withToken('fake-user-jwt')
            ->getJson('/api/v1/me/applications')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'hub');
    }

    public function test_contextual_rbac_enforces_project_isolation(): void
    {
        $this->fakeKeycloakSub('svc-os-account');

        $userId = $this->withToken('svc-jwt')->postJson('/api/v1/users', [
            'keycloak_sub' => 'kc-pm-001',
            'full_name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'email_verified' => true,
        ])->json('data.id');

        $this->fakeKeycloakSub('kc-pm-001');

        $projectA = (string) Str::uuid();
        $projectB = (string) Str::uuid();

        $this->withToken('user-jwt')->postJson("/api/v1/users/{$userId}/roles", [
            'role_code' => 'project_manager',
            'application_code' => 'os',
            'context_type' => 'project',
            'context_id' => $projectA,
        ])->assertStatus(201);

        // Allowed on Project A
        $this->withToken('user-jwt')->postJson('/api/v1/authorization/check', [
            'user_id' => $userId,
            'permission' => 'projects.manage',
            'application_code' => 'os',
            'context_type' => 'project',
            'context_id' => $projectA,
        ])->assertOk()
            ->assertJsonPath('data.allowed', true)
            ->assertJsonPath('data.matched_scope', 'contextual')
            ->assertJsonPath('data.matched_role', 'project_manager');

        // Denied on Project B
        $this->withToken('user-jwt')->postJson('/api/v1/authorization/check', [
            'user_id' => $userId,
            'permission' => 'projects.manage',
            'application_code' => 'os',
            'context_type' => 'project',
            'context_id' => $projectB,
        ])->assertOk()
            ->assertJsonPath('data.allowed', false)
            ->assertJsonPath('data.matched_scope', 'none');

        // Denied globally
        $this->withToken('user-jwt')->postJson('/api/v1/authorization/check', [
            'user_id' => $userId,
            'permission' => 'projects.manage',
        ])->assertOk()
            ->assertJsonPath('data.allowed', false);
    }

    public function test_membership_approval_emits_outbox_event(): void
    {
        $this->fakeKeycloakSub('svc-hub');
        $userId = $this->withToken('svc-jwt')->postJson('/api/v1/users', [
            'keycloak_sub' => 'kc-vol-001',
            'full_name' => 'Andi Volunteer',
            'email' => 'andi@example.com',
            'email_verified' => true,
        ])->json('data.id');

        $this->fakeKeycloakSub('kc-vol-001');
        $org = Organization::where('slug', 'yayasan-yota')->firstOrFail();

        $membershipId = $this->withToken('user-jwt')->postJson('/api/v1/memberships', [
            'user_id' => $userId,
            'organization_id' => $org->id,
            'membership_type' => 'volunteer',
        ])->assertStatus(201)->json('data.id');

        $this->withToken('user-jwt')
            ->postJson("/api/v1/memberships/{$membershipId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertTrue(
            IntegrationEvent::where('event_name', 'membership.approved')
                ->where('aggregate_id', $membershipId)
                ->exists()
        );
    }

    public function test_suspended_user_is_blocked_with_403(): void
    {
        User::create([
            'yota_id' => 'YT-999999',
            'keycloak_sub' => 'kc-suspended',
            'full_name' => 'Suspended User',
            'email' => 'suspended@example.com',
            'account_status' => 'suspended',
        ]);

        $this->fakeKeycloakSub('kc-suspended');

        $this->withToken('user-jwt')
            ->getJson('/api/v1/me')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'ACCOUNT_INACTIVE');
    }
}
