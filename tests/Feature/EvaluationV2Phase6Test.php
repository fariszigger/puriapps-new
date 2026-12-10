<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\AgunanStage;
use App\Models\CollateralV2;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\Evaluations\AgunanStageService;
use App\Services\Evaluations\CashFlowStageService;
use App\Services\Evaluations\DataStageService;
use App\Services\Evaluations\NeracaStageService;
use App\Services\Evaluations\ScoringStageService;
use App\Services\Evaluations\SlikStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EvaluationV2Phase6Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected User $otherAo;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view evaluations');
        Permission::findOrCreate('create evaluations');
        Permission::findOrCreate('update evaluations');
        Permission::findOrCreate('view all data');
        Permission::findOrCreate('approve evaluations');
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

        $this->ao = User::factory()->create(['name' => 'Budi AO']);
        $this->ao->givePermissionTo(['view evaluations', 'create evaluations', 'update evaluations']);

        $this->otherAo = User::factory()->create(['name' => 'Siti AO']);
        $this->otherAo->givePermissionTo(['view evaluations', 'update evaluations']);

        $this->customer = Customer::create([
            'name' => 'Ahmad Subroto',
            'identity_number' => '3516010101900002',
            'phone_number' => '081234567890',
            'address' => 'Jl. Pahlawan No. 10 Mojokerto',
        ]);
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261003/AGUNAN01',
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 100000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_type' => 'Baru',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
            ],
            'stage_warnings' => [],
        ], $overrides));
    }

    protected function createCollateral(array $overrides = []): CollateralV2
    {
        return CollateralV2::create(array_merge([
            'client_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'certificate',
            'owner_name' => 'Ahmad Subroto',
            'owner_phone' => '081234567890',
            'owner_address' => 'Jl. Pahlawan No. 10 Mojokerto',
            'proof_type' => 'SHM',
            'proof_number' => 'SHM-8899/MJK',
            'market_value' => 100000000,
            'bank_value' => 80000000,
            'property_address' => 'Jl. Mawar No. 5 Mojokerto',
            'property_surface_area' => 150,
            'survey_date' => now()->toDateString(),
            'surveyed_by' => $this->ao->id,
            'status' => 'surveyed',
        ], $overrides));
    }

    public function test_attach_surveyed_collateral_prefills_pivot_price_from_survey_estimate(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral([
            'market_value' => 125000000,
            'bank_value' => 100000000,
        ]);

        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('attach', $collateral->id)
            ->assertSet('pivotMarketValues.' . $collateral->id, 125000000)
            ->assertSee('SHM-8899/MJK')
            ->assertSee('100.000.000');

        $this->assertDatabaseHas('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
            'market_value' => 125000000,
            'bank_value' => 100000000,
        ]);
    }

    public function test_change_pivot_price_leaves_survey_record_unchanged(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral([
            'market_value' => 100000000,
            'bank_value' => 80000000,
        ]);

        $this->actingAs($this->ao);

        // Attach first
        $agunanService = app(AgunanStageService::class);
        $agunanService->attach($evaluation, $collateral, 100000000);

        // AO adjusts valuation in evaluation to 150.000.000
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('updateMarketValue', $collateral->id, 150000000)
            ->assertSet('pivotMarketValues.' . $collateral->id, 150000000);

        // Verify pivot is updated (80% for certificate: 150M * 0.8 = 120M)
        $this->assertDatabaseHas('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
            'market_value' => 150000000,
            'bank_value' => 120000000,
        ]);

        // CRITICAL: Verify survey record in collaterals_v2 is UNCHANGED!
        $freshCollateral = $collateral->fresh();
        $this->assertEquals(100000000, (float) $freshCollateral->market_value);
        $this->assertEquals(80000000, (float) $freshCollateral->bank_value);
    }

    public function test_detach_collateral_removes_pivot_record(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral();

        $this->actingAs($this->ao);

        $agunanService = app(AgunanStageService::class);
        $agunanService->attach($evaluation, $collateral);

        $this->assertDatabaseHas('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
        ]);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('detach', $collateral->id);

        $this->assertDatabaseMissing('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
        ]);

        // Collateral still exists in collaterals_v2
        $this->assertDatabaseHas('collaterals_v2', [
            'id' => $collateral->id,
        ]);
    }

    public function test_admin_can_detach_collateral(): void
    {
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $admin->givePermissionTo(['view evaluations', 'update evaluations']);

        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral();

        $agunanService = app(AgunanStageService::class);
        $agunanService->attach($evaluation, $collateral);

        $this->actingAs($admin);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('detach', $collateral->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
        ]);
    }

    public function test_changing_attached_collaterals_after_completion_warns_scoring_stage(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral(['market_value' => 100000000]);

        $agunanService = app(AgunanStageService::class);
        $agunanService->attach($evaluation, $collateral);

        // Complete agunan stage
        $agunanService->complete($evaluation);

        // Complete downstream scoring stage as well
        $completed = $evaluation->stage_completed_at ?? [];
        $completed['scoring'] = now()->toDateTimeString();
        $evaluation->stage_completed_at = $completed;
        $evaluation->save();

        $this->assertTrue($evaluation->fresh()->isStageCompleted('agunan'));
        $this->assertTrue($evaluation->fresh()->isStageCompleted('scoring'));
        $this->assertFalse($evaluation->fresh()->hasStageWarning('scoring'));

        $this->actingAs($this->ao);

        // Edit price after agunan was completed
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation->fresh()])
            ->call('updateMarketValue', $collateral->id, 120000000);

        // Downstream completed scoring stage must receive warning!
        $this->assertTrue($evaluation->fresh()->hasStageWarning('scoring'));
    }

    public function test_new_survey_from_inside_stage_attaches_automatically(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();

        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-AUTO-001')
            ->set('new_owner_name', 'Ahmad Subroto')
            ->set('new_owner_phone', '081234567890')
            ->set('new_owner_address', 'Jl. Pahlawan No. 10 Mojokerto')
            ->set('new_vehicle_type', 'Mobil Penumpang')
            ->set('new_vehicle_ownership_status', 'Milik Sendiri')
            ->set('new_vehicle_current_user', 'Pemohon')
            ->set('new_vehicle_brand', 'Toyota')
            ->set('new_vehicle_model', 'Innova')
            ->set('new_vehicle_plate_number', 'W 1234 XY')
            ->set('new_market_value', 200000000)
            ->set('new_photo_1', UploadedFile::fake()->image('innova_front.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('innova_side.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors()
            ->assertSee('BPKB-AUTO-001')
            ->assertSee('Toyota Innova');

        // Check new collateral in collaterals_v2 (vehicle bank value = 50% of 200M = 100M per v1 calculator)
        $collateral = CollateralV2::where('proof_number', 'BPKB-AUTO-001')->first();
        $this->assertNotNull($collateral);
        $this->assertEquals(200000000, (float) $collateral->market_value);
        $this->assertEquals(100000000, (float) $collateral->bank_value);

        // Verify it was automatically attached to the evaluation
        $this->assertDatabaseHas('collateral_evaluation_v2', [
            'evaluation_v2_id' => $evaluation->id,
            'collateral_v2_id' => $collateral->id,
            'market_value' => 200000000,
            'bank_value' => 100000000,
        ]);

        // Verify photos and thumbnails are saved on local disk
        $this->assertCount(2, $collateral->photos);
        foreach ($collateral->photos as $photo) {
            Storage::disk('local')->assertExists($photo->path);
            Storage::disk('local')->assertExists($photo->thumbnail_path);
        }
    }

    public function test_collateral_creation_requires_minimum_two_photos(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        // Attempt 1: 0 photos
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-FAIL-001')
            ->set('new_owner_name', 'Budi')
            ->set('new_owner_phone', '081234567890')
            ->set('new_owner_address', 'Jl. Merdeka No. 1')
            ->set('new_vehicle_type', 'Mobil')
            ->set('new_vehicle_ownership_status', 'Milik Sendiri')
            ->set('new_vehicle_current_user', 'Pemohon')
            ->set('new_market_value', 50000000)
            ->call('saveNewCollateral')
            ->assertHasErrors(['photos']);

        // Attempt 2: Only 1 photo
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-FAIL-002')
            ->set('new_owner_name', 'Budi')
            ->set('new_owner_phone', '081234567890')
            ->set('new_owner_address', 'Jl. Merdeka No. 1')
            ->set('new_vehicle_type', 'Mobil')
            ->set('new_vehicle_ownership_status', 'Milik Sendiri')
            ->set('new_vehicle_current_user', 'Pemohon')
            ->set('new_market_value', 50000000)
            ->set('new_photo_1', UploadedFile::fake()->image('photo1.jpg'))
            ->call('saveNewCollateral')
            ->assertHasErrors(['photos']);

        $this->assertDatabaseMissing('collaterals_v2', ['proof_number' => 'BPKB-FAIL-001']);
        $this->assertDatabaseMissing('collaterals_v2', ['proof_number' => 'BPKB-FAIL-002']);
    }

    public function test_collateral_creation_with_four_photos(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'SHM')
            ->set('new_proof_number', 'SHM-4PHOTOS-001')
            ->set('new_owner_name', 'Citra')
            ->set('new_market_value', 300000000)
            ->set('new_photo_1', UploadedFile::fake()->image('depan.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('dalam.jpg'))
            ->set('new_photo_3', UploadedFile::fake()->image('jalan.jpg'))
            ->set('new_photo_4', UploadedFile::fake()->image('patok.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'SHM-4PHOTOS-001')->first();
        $this->assertNotNull($collateral);
        $this->assertCount(4, $collateral->photos);
        $this->assertEquals([1, 2, 3, 4], $collateral->photos->pluck('sort_order')->all());
    }

    public function test_certificate_collateral_stores_geolocation_and_calculates_distance(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'SHM')
            ->set('new_proof_number', 'SHM-GEO-001')
            ->set('new_owner_name', 'Dedi Geo')
            ->set('new_market_value', 400000000)
            ->set('new_latitude', -7.472613)
            ->set('new_longitude', 112.438171)
            ->set('new_village', 'Magersari')
            ->set('new_district', 'Magersari')
            ->set('new_regency', 'Mojokerto')
            ->set('new_province', 'Jawa Timur')
            ->set('new_photo_1', UploadedFile::fake()->image('tanah1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('tanah2.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'SHM-GEO-001')->first();
        $this->assertNotNull($collateral);
        $this->assertEquals(-7.472613, (float) $collateral->latitude);
        $this->assertEquals(112.438171, (float) $collateral->longitude);
        $this->assertNotNull($collateral->path_distance);
        $this->assertGreaterThan(0, (float) $collateral->path_distance);
        $this->assertEquals('Magersari', $collateral->village);
    }

    public function test_vehicle_collateral_does_not_store_geolocation(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-NOGEO-001')
            ->set('new_owner_name', 'Eko Mobil')
            ->set('new_owner_phone', '081234567890')
            ->set('new_owner_address', 'Jl. Anggrek No. 12')
            ->set('new_vehicle_type', 'Minibus')
            ->set('new_vehicle_ownership_status', 'Milik Sendiri')
            ->set('new_vehicle_current_user', 'Pemohon')
            ->set('new_vehicle_brand', 'Daihatsu')
            ->set('new_vehicle_model', 'Xenia')
            ->set('new_market_value', 150000000)
            ->set('new_latitude', -7.472613)
            ->set('new_longitude', 112.438171)
            ->set('new_photo_1', UploadedFile::fake()->image('xenia1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('xenia2.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'BPKB-NOGEO-001')->first();
        $this->assertNotNull($collateral);
        // Vehicle should have null coordinates and path_distance
        $this->assertNull($collateral->latitude);
        $this->assertNull($collateral->longitude);
        $this->assertNull($collateral->path_distance);
    }

    public function test_full_evaluation_can_now_reach_ready_to_submit(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral(['market_value' => 150000000]);

        $this->actingAs($this->ao);

        // 1. Agunan Stage: Attach and Complete
        $agunanService = app(AgunanStageService::class);
        $agunanService->attach($evaluation, $collateral);
        $agunanService->complete($evaluation);

        $this->assertTrue($evaluation->fresh()->isStageCompleted('agunan'));

        // 2. Scoring Stage: Complete
        $scoringService = app(ScoringStageService::class);
        $scoringService->save($evaluation, [
            'char_credit_bureau' => 5,
            'char_info_consistency' => 4,
            'char_relationship' => 2,
            'char_stability' => 4,
            'char_reputation' => 5,
            'cap_rpc' => 5,
            'cap_lama_usaha' => 4,
            'cap_usia' => 4,
            'cap_pengelolaan' => 4,
            'capital_dar' => 4,
            'capital_der' => 4,
            'cond_lokasi' => 4,
            'cond_profit' => 4,
            'cond_dscr' => 4,
            'col_kepemilikan' => 5,
            'col_peruntukan' => 4,
            'col_lebar_jalan' => 4,
            'col_coverage' => 4,
            'col_marketable' => 4,
        ]);

        $freshEval = $evaluation->fresh();

        $this->assertTrue($freshEval->isStageCompleted('scoring'));
        $this->assertNull($freshEval->currentStage());
        $this->assertEmpty($freshEval->stage_warnings);
        $this->assertTrue($freshEval->canSubmit());
    }

    public function test_non_assigned_ao_gets_403_on_agunan_actions(): void
    {
        $evaluation = $this->createEvaluation();
        $collateral = $this->createCollateral();

        $this->actingAs($this->otherAo);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('attach', $collateral->id)
            ->assertForbidden();
    }

    public function test_inline_form_opens_and_closes_properly(): void
    {
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->assertSet('showCreateForm', false)
            ->assertSee('+ Tambah Agunan')
            ->assertDontSee('Tambah Agunan Baru')
            ->call('openCreateForm')
            ->assertSet('showCreateForm', true)
            ->assertSee('Tambah Agunan Baru')
            ->call('closeCreateForm')
            ->assertSet('showCreateForm', false)
            ->assertDontSee('Tambah Agunan Baru');
    }

    public function test_remove_photo_method_clears_photo_slot(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        $test = Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->set('new_photo_1', UploadedFile::fake()->image('p1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('p2.jpg'));

        $this->assertNotNull($test->get('new_photo_2'));

        $test->call('removePhoto', 2);
        $this->assertNull($test->get('new_photo_2'));
        $this->assertNotNull($test->get('new_photo_1'));
    }

    public function test_switching_to_vehicle_clears_geolocation_coordinates(): void
    {
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->set('new_type', 'certificate')
            ->set('new_latitude', -7.472613)
            ->set('new_longitude', 112.438171)
            ->assertSet('new_latitude', -7.472613)
            ->set('new_type', 'vehicle')
            ->assertSet('new_latitude', null)
            ->assertSet('new_longitude', null)
            ->assertSet('new_path_distance', null)
            ->assertSet('new_proof_type', 'BPKB');
    }

    public function test_edit_collateral_button_visible_when_officers_match(): void
    {
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->ao->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->assertSee('Edit Agunan')
            ->call('editCollateral', $collateral->id)
            ->assertSet('showCreateForm', true)
            ->assertSet('editing_collateral_id', $collateral->id)
            ->assertSet('new_proof_number', $collateral->proof_number)
            ->assertSee('Edit Data Agunan: ' . $collateral->proof_type . ' ' . $collateral->proof_number);
    }

    public function test_edit_collateral_forbidden_when_officer_mismatches(): void
    {
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->otherAo->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->assertDontSee('Edit Agunan')
            ->call('editCollateral', $collateral->id)
            ->assertSet('editing_collateral_id', null)
            ->assertSee('Hanya dapat diedit jika petugas pembuat evaluasi dan petugas survei agunan adalah orang yang sama.');
    }

    public function test_edit_collateral_populates_form_and_saves_updates(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->ao->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        // Add 2 photos to collateral initially
        \App\Models\CollateralV2Photo::create([
            'collateral_v2_id' => $collateral->id,
            'path' => 'collaterals/' . $collateral->id . '/photo1.jpg',
            'kind' => 'property',
            'sort_order' => 1,
        ]);
        \App\Models\CollateralV2Photo::create([
            'collateral_v2_id' => $collateral->id,
            'path' => 'collaterals/' . $collateral->id . '/photo2.jpg',
            'kind' => 'property',
            'sort_order' => 2,
        ]);

        $this->actingAs($this->ao);

        $test = Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('editCollateral', $collateral->id)
            ->assertSet('editing_collateral_id', $collateral->id)
            ->assertSee('Foto Tersimpan')
            ->assertDontSee('Foto Agunan Tersimpan Saat Ini')
            ->set('new_owner_name', 'Nama Pemilik Baru')
            ->set('new_market_value', 150000000)
            ->call('saveNewCollateral')
            ->assertHasNoErrors()
            ->assertSet('editing_collateral_id', null)
            ->assertSet('showCreateForm', false);

        $collateral->refresh();
        $this->assertEquals('Nama Pemilik Baru', $collateral->owner_name);
        $this->assertEquals(150000000, $collateral->market_value);
    }

    public function test_delete_existing_photo_from_slot(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->ao->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        $photo1 = \App\Models\CollateralV2Photo::create([
            'collateral_v2_id' => $collateral->id,
            'path' => 'collaterals/' . $collateral->id . '/photo1.jpg',
            'kind' => 'property',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('editCollateral', $collateral->id)
            ->assertSet('existing_photos.1.id', $photo1->id)
            ->call('deleteExistingPhoto', $photo1->id)
            ->assertSet('existing_photos.1', null);

        $this->assertDatabaseMissing('collateral_v2_photos', ['id' => $photo1->id]);
    }

    public function test_print_view_displays_collateral_photos(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->ao->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        Storage::disk('local')->put("collaterals/{$collateral->id}/depan.jpg", 'fake-image-content-1');
        Storage::disk('local')->put("collaterals/{$collateral->id}/interior.jpg", 'fake-image-content-2');

        \App\Models\CollateralV2Photo::create([
            'collateral_v2_id' => $collateral->id,
            'path' => "collaterals/{$collateral->id}/depan.jpg",
            'kind' => 'property',
            'sort_order' => 1,
        ]);
        \App\Models\CollateralV2Photo::create([
            'collateral_v2_id' => $collateral->id,
            'path' => "collaterals/{$collateral->id}/interior.jpg",
            'kind' => 'property',
            'sort_order' => 2,
        ]);

        $this->actingAs($this->ao);

        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        $response->assertSee(route('media.collaterals', [$collateral->id, 'depan.jpg']));
        $response->assertSee(route('media.collaterals', [$collateral->id, 'interior.jpg']));
        // When less than 4 photos, single row flex is used
        $response->assertSee('flex gap-3 justify-center');

        $mediaResponse = $this->get(route('media.collaterals', [$collateral->id, 'depan.jpg']));
        $mediaResponse->assertOk();
    }

    public function test_print_view_renders_2x2_grid_when_collateral_has_4_photos(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);
        $collateral = $this->createCollateral(['surveyed_by' => $this->ao->id]);
        $evaluation->collaterals()->attach($collateral->id, [
            'market_value' => $collateral->market_value,
            'bank_value' => $collateral->bank_value,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Storage::disk('local')->put("collaterals/{$collateral->id}/photo_{$i}.jpg", "fake-image-{$i}");
            \App\Models\CollateralV2Photo::create([
                'collateral_v2_id' => $collateral->id,
                'path' => "collaterals/{$collateral->id}/photo_{$i}.jpg",
                'kind' => 'property',
                'sort_order' => $i,
            ]);
        }

        $this->actingAs($this->ao);

        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        // When 4 photos, 2x2 grid is used
        $response->assertSee('grid grid-cols-2 gap-3 justify-items-center mx-auto w-fit');
    }

    public function test_print_view_business_photos_grid_layout_based_on_count(): void
    {
        Storage::fake('local');
        $this->actingAs($this->ao);

        // Case 1: 4 business photos -> 2x2 grid
        $eval4Photos = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261003/BIZ04',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'business_legality_path' => 'biz1.jpg',
            'business_detail_1_path' => 'biz2.jpg',
            'business_detail_2_path' => 'biz3.jpg',
            'business_detail_3_path' => 'biz4.jpg',
        ]);

        $res4 = $this->get(route('v2.evaluations.print', $eval4Photos));
        $res4->assertOk();
        $res4->assertSee('grid grid-cols-2 gap-3 justify-items-center mx-auto w-fit');
        $res4->assertSee('Foto Usaha 1');
        $res4->assertSee('Foto Usaha 2');
        $res4->assertSee('Foto Usaha 3');
        $res4->assertSee('Foto Usaha 4');

        // Case 2: 2 business photos -> single row
        $eval2Photos = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261003/BIZ02',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'business_legality_path' => 'biz1.jpg',
            'business_detail_1_path' => 'biz2.jpg',
            'business_detail_2_path' => null,
            'business_detail_3_path' => null,
        ]);

        $res2 = $this->get(route('v2.evaluations.print', $eval2Photos));
        $res2->assertOk();
        $res2->assertSee('flex gap-3 justify-center');
        $res2->assertSee('Foto Usaha 1');
        $res2->assertSee('Foto Usaha 2');
        $res2->assertDontSee('Foto Usaha 3');
        $res2->assertDontSee('Foto Usaha 4');
    }

    public function test_agunan_stage_has_sertifikat_elektronik_option_and_nib_placeholder(): void
    {
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->assertSee('Sertifikat Elektronik')
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'Sertifikat Elektronik')
            ->assertSeeHtml('placeholder="No. NIB"');
    }

    public function test_agunan_stage_saves_certificate_with_boundaries_condition_and_custom_ratio(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'Sertifikat Elektronik')
            ->set('new_proof_number', 'NIB-3516010001')
            ->set('new_owner_name', 'Ahmad Subroto')
            ->set('new_market_value', 200000000)
            ->set('new_liquidation_ratio', 75.0)
            ->set('new_batas_utara', 'Jalan Melati No. 1')
            ->set('new_batas_selatan', 'Tanah Bpk Sugeng')
            ->set('new_batas_timur', 'Saluran Irigasi')
            ->set('new_batas_barat', 'Rumah Ibu Siti')
            ->set('new_collateral_condition', 'Bangunan kokoh 1 lantai bebas banjir akses mobil luas')
            ->set('new_survey_date', now()->toDateString())
            ->set('new_photo_1', UploadedFile::fake()->image('cert_front.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('cert_back.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'NIB-3516010001')->first();
        $this->assertNotNull($collateral);
        $this->assertEquals('Sertifikat Elektronik', $collateral->proof_type);
        $this->assertEquals(75.0, (float) $collateral->liquidation_ratio);
        $this->assertEquals(150000000, (float) $collateral->bank_value);
        $this->assertEquals('Jalan Melati No. 1', $collateral->batas_utara);
        $this->assertEquals('Tanah Bpk Sugeng', $collateral->batas_selatan);
        $this->assertEquals('Saluran Irigasi', $collateral->batas_timur);
        $this->assertEquals('Rumah Ibu Siti', $collateral->batas_barat);
        $this->assertEquals('Bangunan kokoh 1 lantai bebas banjir akses mobil luas', $collateral->collateral_condition);

        // Check pivot bank value
        $pivot = $evaluation->collaterals()->where('collateral_v2_id', $collateral->id)->first()->pivot;
        $this->assertEquals(150000000, (float) $pivot->bank_value);
    }

    public function test_agunan_stage_saves_vehicle_with_condition_and_custom_ratio(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-L987654')
            ->set('new_owner_name', 'Ahmad Subroto')
            ->set('new_owner_phone', '081234567890')
            ->set('new_owner_address', 'Jl. Pahlawan No. 10 Mojokerto')
            ->set('new_vehicle_type', 'Sepeda Motor')
            ->set('new_vehicle_ownership_status', 'Milik Sendiri')
            ->set('new_vehicle_current_user', 'Pemohon')
            ->set('new_vehicle_brand', 'Honda')
            ->set('new_vehicle_model', 'Vario 160')
            ->set('new_vehicle_plate_number', 'S 5678 XX')
            ->set('new_market_value', 20000000)
            ->set('new_liquidation_ratio', 60.0)
            ->set('new_collateral_condition', 'Kondisi mulus orisinil, mesin halus kering, ban 90%')
            ->set('new_survey_date', now()->toDateString())
            ->set('new_photo_1', UploadedFile::fake()->image('vario_front.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('vario_side.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'BPKB-L987654')->first();
        $this->assertNotNull($collateral);
        $this->assertEquals(60.0, (float) $collateral->liquidation_ratio);
        $this->assertEquals(12000000, (float) $collateral->bank_value);
        $this->assertEquals('Sepeda Motor', $collateral->vehicle_type);
        $this->assertEquals('Milik Sendiri', $collateral->vehicle_ownership_status);
        $this->assertEquals('Pemohon', $collateral->vehicle_current_user);
        $this->assertEquals('081234567890', $collateral->owner_phone);
        $this->assertEquals('Jl. Pahlawan No. 10 Mojokerto', $collateral->owner_address);
        $this->assertEquals('Kondisi mulus orisinil, mesin halus kering, ban 90%', $collateral->collateral_condition);
    }

    public function test_print_view_displays_all_new_collateral_fields(): void
    {
        $evaluation = $this->createEvaluation(['user_id' => $this->ao->id]);

        $cert = $this->createCollateral([
            'surveyed_by' => $this->ao->id,
            'type' => 'certificate',
            'proof_type' => 'Sertifikat Elektronik',
            'proof_number' => 'NIB-99887766',
            'market_value' => 200000000,
            'liquidation_ratio' => 75.0,
            'bank_value' => 150000000,
            'batas_utara' => 'Jalan Melati Indah',
            'batas_selatan' => 'Tanah Kas Desa',
            'batas_timur' => 'Sungai Brantas',
            'batas_barat' => 'Pekarangan Bpk Joko',
            'collateral_condition' => 'Rumah tinggal permanen siap huni dekat fasilitas umum',
        ]);

        $veh = CollateralV2::create([
            'client_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'vehicle',
            'owner_name' => 'Ahmad Subroto',
            'owner_phone' => '081234567890',
            'owner_address' => 'Jl. Pahlawan No. 10 Mojokerto',
            'proof_type' => 'BPKB',
            'proof_number' => 'BPKB-V112233',
            'vehicle_type' => 'Minibus Keluarga',
            'vehicle_ownership_status' => 'Milik Sendiri',
            'vehicle_current_user' => 'Istri Pemohon',
            'vehicle_brand' => 'Toyota',
            'vehicle_model' => 'Avanza G',
            'vehicle_plate_number' => 'S 1111 AA',
            'market_value' => 100000000,
            'liquidation_ratio' => 60.0,
            'bank_value' => 60000000,
            'collateral_condition' => 'Mobil operasional prima servis berkala resmi',
            'survey_date' => now()->toDateString(),
            'surveyed_by' => $this->ao->id,
            'status' => 'surveyed',
        ]);

        $evaluation->collaterals()->attach($cert->id, [
            'market_value' => $cert->market_value,
            'bank_value' => $cert->bank_value,
        ]);
        $evaluation->collaterals()->attach($veh->id, [
            'market_value' => $veh->market_value,
            'bank_value' => $veh->bank_value,
        ]);

        $this->actingAs($this->ao);

        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();

        // 1. Proof type and NIB
        $response->assertSee('Sertifikat Elektronik');
        $response->assertSee('NIB');
        $response->assertSee('NIB-99887766');

        // 2. Custom liquidation ratios
        $response->assertSee('(75%)');
        $response->assertSee('(60%)');

        // 3. Boundaries
        $response->assertSee('Jalan Melati Indah');
        $response->assertSee('Tanah Kas Desa');
        $response->assertSee('Sungai Brantas');
        $response->assertSee('Pekarangan Bpk Joko');

        // 4. Conditions
        $response->assertSee('Rumah tinggal permanen siap huni dekat fasilitas umum');
        $response->assertSee('Mobil operasional prima servis berkala resmi');

        // 5. Tanggal Survei
        $response->assertSee('Tanggal Survei');
        $response->assertSee(now()->format('d/m/Y'));
    }

    public function test_agunan_stage_copy_location_from_house_and_business(): void
    {
        $this->customer->update([
            'address' => 'Jl. Kartini No. 8, Mojokerto',
            'village' => 'Kauman',
            'district' => 'Prajurit Kulon',
            'regency' => 'Kota Mojokerto',
            'province' => 'Jawa Timur',
            'latitude' => '-7.471000',
            'longitude' => '112.435000',
        ]);

        $evaluation = $this->createEvaluation([
            'business_latitude' => '-7.480000',
            'business_longitude' => '112.445000',
            'business_village' => 'Kranggan',
            'business_district' => 'Magersari',
            'business_regency' => 'Kota Mojokerto',
            'business_province' => 'Jawa Timur',
        ]);

        $this->actingAs($this->ao);

        $test = Livewire::test(AgunanStage::class, ['evaluation' => $evaluation]);

        // Copy from house
        $test->call('copyLocationFromHouse')
            ->assertSet('new_latitude', -7.471000)
            ->assertSet('new_longitude', 112.435000)
            ->assertSet('new_property_address', 'Jl. Kartini No. 8, Mojokerto')
            ->assertSet('new_village', 'Kauman')
            ->assertSet('new_district', 'Prajurit Kulon')
            ->assertDispatched('collateral-location-updated', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['lat'] ?? null) == -7.471000 && ($payload['lng'] ?? null) == 112.435000;
            })
            ->assertDispatched('swal:toast');

        // Copy from business
        $test->call('copyLocationFromBusiness')
            ->assertSet('new_latitude', -7.480000)
            ->assertSet('new_longitude', 112.445000)
            ->assertSet('new_village', 'Kranggan')
            ->assertSet('new_district', 'Magersari')
            ->assertDispatched('collateral-location-updated', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['lat'] ?? null) == -7.480000 && ($payload['lng'] ?? null) == 112.445000;
            })
            ->assertDispatched('swal:toast');
    }

    public function test_agunan_stage_requires_mandatory_owner_phone_and_address(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        // Missing owner_phone and owner_address
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'SHM')
            ->set('new_proof_number', 'SHM-TEST-001')
            ->set('new_owner_name', 'Budi Santoso')
            ->set('new_owner_phone', '')
            ->set('new_owner_address', '')
            ->set('new_market_value', 100000000)
            ->set('new_photo_1', UploadedFile::fake()->image('cert1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('cert2.jpg'))
            ->call('saveNewCollateral')
            ->assertHasErrors([
                'new_owner_phone' => 'required',
                'new_owner_address' => 'required',
            ]);
    }

    public function test_agunan_stage_requires_vehicle_specifics_when_type_is_vehicle(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        // Type is vehicle, but vehicle fields are empty
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'vehicle')
            ->set('new_proof_type', 'BPKB')
            ->set('new_proof_number', 'BPKB-TEST-001')
            ->set('new_owner_name', 'Siti Rahma')
            ->set('new_owner_phone', '081987654321')
            ->set('new_owner_address', 'Jl. Hayam Wuruk No. 55')
            ->set('new_vehicle_type', '')
            ->set('new_vehicle_ownership_status', '')
            ->set('new_vehicle_current_user', '')
            ->set('new_market_value', 50000000)
            ->set('new_photo_1', UploadedFile::fake()->image('veh1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('veh2.jpg'))
            ->call('saveNewCollateral')
            ->assertHasErrors([
                'new_vehicle_type' => 'required',
                'new_vehicle_ownership_status' => 'required',
                'new_vehicle_current_user' => 'required',
            ]);
    }

    public function test_agunan_stage_does_not_require_vehicle_specifics_when_certificate(): void
    {
        Storage::fake('local');
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        // Type is certificate, vehicle fields are empty, should pass without errors
        Livewire::test(AgunanStage::class, ['evaluation' => $evaluation])
            ->set('new_type', 'certificate')
            ->set('new_proof_type', 'SHM')
            ->set('new_proof_number', 'SHM-TEST-002')
            ->set('new_owner_name', 'Siti Rahma')
            ->set('new_owner_phone', '081987654321')
            ->set('new_owner_address', 'Jl. Hayam Wuruk No. 55')
            ->set('new_vehicle_type', '')
            ->set('new_vehicle_ownership_status', '')
            ->set('new_vehicle_current_user', '')
            ->set('new_market_value', 150000000)
            ->set('new_photo_1', UploadedFile::fake()->image('cert1.jpg'))
            ->set('new_photo_2', UploadedFile::fake()->image('cert2.jpg'))
            ->call('saveNewCollateral')
            ->assertHasNoErrors();

        $collateral = CollateralV2::where('proof_number', 'SHM-TEST-002')->first();
        $this->assertNotNull($collateral);
        $this->assertNull($collateral->vehicle_type);
        $this->assertNull($collateral->vehicle_ownership_status);
        $this->assertNull($collateral->vehicle_current_user);
        $this->assertEquals('081987654321', $collateral->owner_phone);
        $this->assertEquals('Jl. Hayam Wuruk No. 55', $collateral->owner_address);
    }
}


