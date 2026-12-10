<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\ScoringStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EvaluationV2Stage6ScoringProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = ['view evaluations', 'create evaluations', 'update evaluations'];
        foreach ($permissions as $p) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $aoRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions($permissions);

        $this->ao = User::factory()->create(['office_branch' => 'Kantor Pusat']);
        $this->ao->assignRole('AO');

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'identity_number' => '3515123456780001',
            'path_distance' => 8.5, // 8.5 km -> Ring 1
        ]);
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'user_id' => $this->ao->id,
            'customer_id' => $this->customer->id,
            'application_id' => 'APP-TEST-' . uniqid(),
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Lama',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_entreprenuership_year' => 2018,
            'path_distance' => 15.0, // 15 km -> Ring 2
        ], $overrides));
    }

    public function test_profile_detection_for_three_categories(): void
    {
        // 1. Wirausaha Murni
        $bizEval = $this->createEvaluation([
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Bukan Karyawan',
        ]);
        $this->assertTrue($bizEval->isWirausaha());
        $this->assertFalse($bizEval->isKaryawan());
        $this->assertEquals('wirausaha', $bizEval->getScoringProfileType());
        $this->assertEquals('Wirausaha Murni', $bizEval->getScoringProfileLabel());

        // 2. Karyawan Murni
        $empEval = $this->createEvaluation([
            'customer_entrepreneurship_status' => null,
            'customer_status' => 'Karyawan',
            'customer_employment_status' => 'Karyawan Swasta',
            'customer_employee_status' => 'Karyawan Swasta',
        ]);
        $this->assertFalse($empEval->isWirausaha());
        $this->assertTrue($empEval->isKaryawan());
        $this->assertEquals('karyawan', $empEval->getScoringProfileType());
        $this->assertEquals('Karyawan Murni', $empEval->getScoringProfileLabel());

        // 3. Campuran (Dual Income)
        $dualEval = $this->createEvaluation([
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Karyawan Swasta',
            'customer_employee_status' => 'PNS',
        ]);
        $this->assertTrue($dualEval->isWirausaha());
        $this->assertTrue($dualEval->isKaryawan());
        $this->assertTrue($dualEval->isDualIncome());
        $this->assertEquals('campuran', $dualEval->getScoringProfileType());
        $this->assertEquals('Karyawan & Wirausaha (Dual Income)', $dualEval->getScoringProfileLabel());
    }

    public function test_gps_distance_monitoring_calculates_ring_zones_correctly(): void
    {
        // Ring 1 (<= 12 km) -> score 5
        $evalRing1 = $this->createEvaluation(['path_distance' => 8.4]);
        $info1 = $evalRing1->getMonitoringDistanceInfo();
        $this->assertTrue($info1['has_gps']);
        $this->assertEquals(1, $info1['ring']);
        $this->assertEquals(5, $info1['score']);
        $this->assertEquals(8.4, $info1['distance']);

        // Ring 2 (12.1 - 25 km) -> score 4
        $evalRing2 = $this->createEvaluation(['path_distance' => 18.0]);
        $info2 = $evalRing2->getMonitoringDistanceInfo();
        $this->assertEquals(2, $info2['ring']);
        $this->assertEquals(4, $info2['score']);

        // Ring 3 (25.1 - 40 km) -> score 3
        $evalRing3 = $this->createEvaluation(['path_distance' => 32.5]);
        $info3 = $evalRing3->getMonitoringDistanceInfo();
        $this->assertEquals(3, $info3['ring']);
        $this->assertEquals(3, $info3['score']);

        // Ring 4 (40.1 - 60 km) -> score 2
        $evalRing4 = $this->createEvaluation(['path_distance' => 45.0]);
        $info4 = $evalRing4->getMonitoringDistanceInfo();
        $this->assertEquals(4, $info4['ring']);
        $this->assertEquals(2, $info4['score']);

        // Ring 5 (> 60 km) -> score 1
        $evalRing5 = $this->createEvaluation(['path_distance' => 72.0]);
        $info5 = $evalRing5->getMonitoringDistanceInfo();
        $this->assertEquals(5, $info5['ring']);
        $this->assertEquals(1, $info5['score']);

        // Unmeasured / null -> default ring 0, score 0
        $this->customer->update(['path_distance' => null]);
        $evalNoGps = $this->createEvaluation(['path_distance' => null]);
        $infoNoGps = $evalNoGps->getMonitoringDistanceInfo();
        $this->assertFalse($infoNoGps['has_gps']);
        $this->assertEquals(0, $infoNoGps['score']);
        $this->assertEquals(0, $infoNoGps['ring']);
    }

    public function test_dual_income_monitoring_takes_furthest_distance(): void
    {
        $this->customer->update(['path_distance' => 28.0]); // Domisili: 28 km (Ring 3)
        $dualEval = $this->createEvaluation([
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Karyawan Tetap',
            'path_distance' => 10.0, // Usaha: 10 km (Ring 1)
        ]);

        $info = $dualEval->getMonitoringDistanceInfo();
        $this->assertEquals(28.0, $info['distance']);
        $this->assertEquals(3, $info['ring']);
        $this->assertEquals(3, $info['score']);
    }

    public function test_scoring_stage_renders_profile_badges_and_gps_metrics(): void
    {
        $this->actingAs($this->ao);

        $eval = $this->createEvaluation([
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Karyawan Swasta',
            'path_distance' => 14.5,
        ]);

        Livewire::test(ScoringStage::class, ['evaluation' => $eval])
            ->assertSee('Karyawan & Wirausaha (Dual Income)')
            ->assertSee('GPS: 14.5 km (Ring 2)')
            ->assertSee('Repayment Capacity (DSR Arus Kas Gabungan)')
            ->assertSee('Tata Kelola Usaha Ganda & Dukungan Keluarga')
            ->assertSee('Rasio DAR Neraca & Backing Aset Pribadi')
            ->assertSee('Rasio DER Neraca dengan Buffer Gaji Karyawan')
            ->assertSee('Akses Monitoring Usaha & Domisili (GPS)')
            ->assertSee('🔒 Terhubung Otomatis');
    }

    public function test_unready_upstream_defaults_to_zero_and_linked_fields_are_uneditable(): void
    {
        $this->actingAs($this->ao);

        // Evaluation without any upstream loans, cashflow, neraca, collaterals, gps, dob
        $this->customer->update(['path_distance' => null, 'dob' => null]);
        $bareEval = EvaluationV2::create([
            'user_id' => $this->ao->id,
            'customer_id' => $this->customer->id,
            'application_id' => 'APP-BARE-' . uniqid(),
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'customer_status' => '',
            'customer_type' => 'Perorangan',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_entreprenuership_year' => null,
            'path_distance' => null,
        ]);

        $test = Livewire::test(ScoringStage::class, ['evaluation' => $bareEval]);

        // 1. Linked fields must default to 0 when upstream is unready
        $this->assertEquals(0, $test->get('char_credit_bureau'));
        $this->assertEquals(0, $test->get('char_relationship'));
        $this->assertEquals(0, $test->get('cap_rpc'));
        $this->assertEquals(0, $test->get('cap_lama_usaha'));
        $this->assertEquals(0, $test->get('cap_usia'));
        $this->assertEquals(0, $test->get('capital_dar'));
        $this->assertEquals(0, $test->get('capital_der'));
        $this->assertEquals(0, $test->get('cond_lokasi'));
        $this->assertEquals(0, $test->get('cond_profit'));
        $this->assertEquals(0, $test->get('cond_dscr'));
        $this->assertEquals(0, $test->get('col_kepemilikan'));
        $this->assertEquals(0, $test->get('col_peruntukan'));
        $this->assertEquals(0, $test->get('col_lebar_jalan'));
        $this->assertEquals(0, $test->get('col_coverage'));

        // 2. Manual fields must default to 0 when unfilled
        $this->assertEquals(0, $test->get('char_info_consistency'));
        $this->assertEquals(0, $test->get('char_stability'));
        $this->assertEquals(0, $test->get('char_reputation'));
        $this->assertEquals(0, $test->get('cap_pengelolaan'));
        $this->assertEquals(0, $test->get('col_marketable'));

        // 3. UI renders disabled selects and locked badges for linked fields
        $test->assertSee('🔒 Terhubung Otomatis')
            ->assertSee('0 — Belum Terdata / Belum Diisi')
            ->assertSee('0 — Belum Dinilai / Belum Diisi')
            ->assertSee('0 — Belum Terdata GPS (Skor 0)');

        // 4. Save works with 0 scores permitted by SaveScoringRequest
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'scoring');

        $bareEval->refresh();
        $this->assertTrue($bareEval->isStageCompleted('scoring'));
        $this->assertEquals(0, $bareEval->char_credit_bureau);
        $this->assertEquals(0, $bareEval->cap_rpc);
    }
}
