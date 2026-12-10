<?php

namespace Tests\Feature;

use App\Models\CollateralV2;
use App\Models\Customer;
use App\Models\DeviceToken;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Phase8Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected User $kabag;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'view evaluations',
            'view all data',
            'create evaluations',
            'update evaluations',
            'approve evaluations',
            'delete evaluations',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO']);
        $aoRole->syncPermissions(['view evaluations', 'create evaluations', 'update evaluations']);

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag']);
        $kabagRole->syncPermissions(['view evaluations', 'view all data', 'approve evaluations']);

        $this->ao = User::factory()->create(['name' => 'Budi AO', 'username' => 'budiao']);
        $this->ao->assignRole('AO');

        $this->kabag = User::factory()->create(['name' => 'Pak Kabag', 'username' => 'kabag']);
        $this->kabag->assignRole('Kabag');
    }

    public function test_device_token_registration_and_update(): void
    {
        $token = 'test-fcm-device-token-12345';

        // 1. Register device token
        $response = $this->actingAs($this->ao, 'sanctum')->postJson('/api/v2/device-tokens', [
            'token' => $token,
            'device_type' => 'android',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.device_type', 'android');

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $this->ao->id,
            'token' => $token,
            'device_type' => 'android',
        ]);

        // 2. Register again updates last_used_at without creating duplicate
        $response2 = $this->actingAs($this->ao, 'sanctum')->postJson('/api/v2/device-tokens', [
            'token' => $token,
            'device_type' => 'android',
        ]);

        $response2->assertOk();
        $this->assertEquals(1, DeviceToken::where('user_id', $this->ao->id)->where('token', $token)->count());
    }

    public function test_evaluations_list_is_paginated_and_uses_slim_resource(): void
    {
        $customer = Customer::create([
            'name' => 'Nasabah Satu',
            'ktp' => '3512345678901234',
            'phone' => '08123456789',
        ]);

        EvaluationV2::create([
            'application_id' => 'EV-2026-0001',
            'evaluation_date' => now(),
            'user_id' => $this->ao->id,
            'customer_id' => $customer->id,
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_type' => 'angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
        ]);

        $response = $this->actingAs($this->ao, 'sanctum')->getJson('/api/v2/evaluations?per_page=10');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'customer' => ['id', 'name', 'ktp', 'phone'],
                        'user' => ['id', 'name'],
                        'loan_amount',
                        'loan_term_months',
                        'loan_interest_rate',
                        'approval_status',
                        'current_stage',
                        'stage_completed_at',
                        'stage_warnings',
                        'stage_summaries',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_approvals_queue_is_paginated_and_uses_slim_resource(): void
    {
        $customer = Customer::create([
            'name' => 'Nasabah Pending',
            'ktp' => '3512345678901235',
            'phone' => '08123456780',
        ]);

        EvaluationV2::create([
            'application_id' => 'EV-2026-0002',
            'evaluation_date' => now(),
            'user_id' => $this->ao->id,
            'customer_id' => $customer->id,
            'loan_amount' => 75000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 11.5,
            'loan_type' => 'angsuran',
            'approval_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->kabag, 'sanctum')->getJson('/api/v2/approvals/queue?per_page=10');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'customer',
                        'user',
                        'loan_amount',
                        'approval_status',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_collaterals_list_is_paginated_and_uses_slim_resource(): void
    {
        CollateralV2::create([
            'surveyed_by' => $this->ao->id,
            'survey_date' => now(),
            'type' => 'SHM',
            'owner_name' => 'Pemilik Tanah',
            'proof_number' => '1234/SHM/2020',
            'market_value' => 200000000,
            'bank_value' => 160000000,
        ]);

        $response = $this->actingAs($this->ao, 'sanctum')->getJson('/api/v2/collaterals?per_page=10');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'type',
                        'owner_name',
                        'proof_number',
                        'market_value',
                        'bank_value',
                        'surveyor' => ['id', 'name'],
                    ],
                ],
                'links',
                'meta',
            ]);
    }

    public function test_supervisor_decision_dispatches_fcm_notification_to_assigned_ao(): void
    {
        // Register token for AO
        DeviceToken::create([
            'user_id' => $this->ao->id,
            'token' => 'fcm-ao-token-xyz',
            'device_type' => 'android',
        ]);

        $customer = Customer::create([
            'name' => 'Nasabah Push Test',
            'ktp' => '3512345678901236',
        ]);

        $eval = EvaluationV2::create([
            'application_id' => 'EV-2026-0003',
            'evaluation_date' => now(),
            'user_id' => $this->ao->id,
            'customer_id' => $customer->id,
            'loan_amount' => 100000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'approval_status' => 'pending',
            'submitted_at' => now(),
        ]);

        // Mock FcmService to verify it is called with correct parameters
        $mockFcm = Mockery::mock(FcmService::class);
        $mockFcm->shouldReceive('sendToUser')
            ->once()
            ->withArgs(function ($user, $title, $body, $data) use ($eval) {
                return $user->id === $this->ao->id
                    && str_contains($title, 'Disetujui')
                    && str_contains($body, 'Nasabah Push Test')
                    && $data['evaluation_id'] === (string) $eval->id
                    && $data['status'] === 'approved';
            })
            ->andReturn(true);

        $this->app->instance(FcmService::class, $mockFcm);

        $response = $this->actingAs($this->kabag, 'sanctum')->postJson("/api/v2/evaluations/{$eval->id}/approve", [
            'approval_note' => 'Disetujui sesuai permohonan',
        ]);

        $response->assertOk();
    }
}
