<?php

namespace Tests\Feature;

use App\Models\CollateralV2Photo;
use App\Models\CollateralV2;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CollateralV2Test extends TestCase
{
    use RefreshDatabase;

    protected User $aoUser;
    protected User $otherAo;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $permissions = [
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'delete evaluations',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions(['view evaluations', 'create evaluations']);

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        $this->aoUser = User::factory()->create();
        $this->aoUser->assignRole($aoRole);

        $this->otherAo = User::factory()->create();
        $this->otherAo->assignRole($aoRole);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);
    }

    public function test_api_auth_login_me_logout()
    {
        $response = $this->postJson('/api/v2/auth/login', [
            'username' => $this->aoUser->username,
            'password' => 'password',
            'device_name' => 'TestDevice',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email'],
            ]);

        $token = $response->json('token');

        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v2/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('user.id', $this->aoUser->id);

        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v2/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Berhasil logout.']);
    }

    public function test_api_store_collateral_is_idempotent_on_client_uuid()
    {
        $clientUuid = '550e8400-e29b-41d4-a716-446655440000';
        $payload = [
            'client_uuid' => $clientUuid,
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'property_address' => 'Jl. Merdeka No. 10',
            'market_value' => 500000000,
            'bank_value' => 350000000,
            'proof_number' => '12345/SHM/2020',
            'property_surface_area' => 200,
            'property_building_area' => 120,
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'survey_date' => now()->format('Y-m-d'),
        ];

        // 1st request
        $response1 = $this->actingAs($this->aoUser, 'sanctum')
            ->postJson('/api/v2/collaterals', $payload);

        $response1->assertStatus(201)
            ->assertJsonPath('data.client_uuid', $clientUuid)
            ->assertJsonPath('data.owner_name', 'Budi Santoso');

        $this->assertEquals(1, CollateralV2::where('client_uuid', $clientUuid)->count());

        // 2nd request with exact same client_uuid
        $response2 = $this->actingAs($this->aoUser, 'sanctum')
            ->postJson('/api/v2/collaterals', $payload);

        $response2->assertStatus(200)
            ->assertJsonPath('data.client_uuid', $clientUuid);

        $this->assertEquals(1, CollateralV2::where('client_uuid', $clientUuid)->count());
    }

    public function test_api_photo_upload_is_idempotent_on_client_uuid()
    {
        $collateral = CollateralV2::create([
            'surveyed_by' => $this->aoUser->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Ahmad',
            'property_address' => 'Surabaya',
            'market_value' => 200000000,
            'bank_value' => 140000000,
            'status' => 'surveyed',
        ]);

        $photoClientUuid = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
        // Create dummy binary jpeg header to satisfy mime validation without GD extension
        $fakeJpegContent = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00`\x00`\x00\x00\xFF\xDB\x00C\x00\xFF\xD9";
        $file = UploadedFile::fake()->createWithContent('depan.jpg', $fakeJpegContent);

        // First upload
        $response1 = $this->actingAs($this->aoUser, 'sanctum')
            ->postJson("/api/v2/collaterals/{$collateral->id}/photos", [
                'client_uuid' => $photoClientUuid,
                'photo' => $file,
                'kind' => 'property',
            ]);

        $response1->assertStatus(201)
            ->assertJsonPath('data.client_uuid', $photoClientUuid)
            ->assertJsonPath('data.kind', 'property');

        $this->assertEquals(1, CollateralV2Photo::where('client_uuid', $photoClientUuid)->count());
        $savedPhoto = CollateralV2Photo::where('client_uuid', $photoClientUuid)->first();
        Storage::disk('local')->assertExists($savedPhoto->path);

        // Second upload retry with same client_uuid
        $file2 = UploadedFile::fake()->createWithContent('depan2.jpg', $fakeJpegContent);
        $response2 = $this->actingAs($this->aoUser, 'sanctum')
            ->postJson("/api/v2/collaterals/{$collateral->id}/photos", [
                'client_uuid' => $photoClientUuid,
                'photo' => $file2,
                'kind' => 'property',
            ]);

        $response2->assertStatus(200)
            ->assertJsonPath('data.client_uuid', $photoClientUuid);

        $this->assertEquals(1, CollateralV2Photo::where('client_uuid', $photoClientUuid)->count());
    }

    public function test_collateral_edit_authorization_for_surveyor_and_others()
    {
        $collateral = CollateralV2::create([
            'surveyed_by' => $this->aoUser->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Ahmad',
            'property_address' => 'Surabaya',
            'market_value' => 200000000,
            'bank_value' => 140000000,
            'status' => 'surveyed',
        ]);

        // 1. Surveyor itself CAN update
        $resSurveyor = $this->actingAs($this->aoUser, 'sanctum')
            ->patchJson("/api/v2/collaterals/{$collateral->id}", [
                'owner_name' => 'Ahmad Updated By Surveyor',
                'market_value' => 220000000,
                'bank_value' => 154000000,
            ]);
        $resSurveyor->assertStatus(200)
            ->assertJsonPath('data.owner_name', 'Ahmad Updated By Surveyor');

        // 2. Another AO without `update evaluations` permission CANNOT update (403)
        $resOtherAo = $this->actingAs($this->otherAo, 'sanctum')
            ->patchJson("/api/v2/collaterals/{$collateral->id}", [
                'owner_name' => 'Hacked by other AO',
            ]);
        $resOtherAo->assertStatus(403);

        // 3. User with `update evaluations` (admin/kabag) CAN update
        $resAdmin = $this->actingAs($this->adminUser, 'sanctum')
            ->patchJson("/api/v2/collaterals/{$collateral->id}", [
                'owner_name' => 'Ahmad Updated By Admin',
            ]);
        $resAdmin->assertStatus(200)
            ->assertJsonPath('data.owner_name', 'Ahmad Updated By Admin');
    }

    public function test_livewire_collateral_creation_and_search_index()
    {
        $this->actingAs($this->aoUser);

        $fakeJpegContent = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00`\x00`\x00\x00\xFF\xDB\x00C\x00\xFF\xD9";
        $photo1 = UploadedFile::fake()->createWithContent('depan.jpg', $fakeJpegContent);
        $photo2 = UploadedFile::fake()->createWithContent('ruang_tamu.jpg', $fakeJpegContent);
        $photo3 = UploadedFile::fake()->createWithContent('dapur.jpg', $fakeJpegContent);

        // Create collateral via Livewire Form
        Livewire::test(\App\Livewire\CollateralsV2\Form::class)
            ->set('type', 'certificate')
            ->set('owner_name', 'Dewi Lestari')
            ->set('owner_phone', '081234567890')
            ->set('owner_address', 'Jl. Mawar No. 10, Jakarta')
            ->set('property_address', 'Komp. Melati Indah C-12')
            ->set('proof_number', 'SHM-9988')
            ->set('property_surface_area', 150)
            ->set('property_building_area', 100)
            ->set('market_value', 400000000)
            ->set('survey_date', now()->format('Y-m-d'))
            ->set('photos', [$photo1, $photo2, $photo3])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('v2.collaterals.index'));

        $collateral = CollateralV2::where('owner_name', 'Dewi Lestari')->first();
        $this->assertNotNull($collateral);
        $this->assertEquals(3, $collateral->photos()->count());
        $this->assertEquals(320000000, $collateral->bank_value); // 80% of 400M

        // Verify it appears in Livewire Index search
        Livewire::test(\App\Livewire\CollateralsV2\Index::class)
            ->assertSee('Dewi Lestari')
            ->assertSee('Komp. Melati Indah C-12')
            ->assertSee('Disurvei oleh:')
            ->set('search', 'NonExistentOwner')
            ->assertDontSee('Dewi Lestari')
            ->set('search', 'Dewi')
            ->assertSee('Dewi Lestari');
    }
}
