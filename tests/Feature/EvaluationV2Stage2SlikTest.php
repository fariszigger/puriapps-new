<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\SlikStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Stage2SlikTest extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected Customer $customer;
    protected EvaluationV2 $evaluation;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = ['view evaluations', 'create evaluations', 'update evaluations'];
        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions($permissions);

        $this->ao = User::factory()->create([
            'office_branch' => 'Kantor Pusat',
        ]);
        $this->ao->assignRole('AO');

        $this->customer = Customer::create([
            'name' => 'Siti Aminah',
            'identity_number' => '3515089876543210',
            'phone_number' => '081298765432',
            'address' => 'Jl. Majapahit No. 45, Mojokerto',
            'user_id' => $this->ao->id,
        ]);

        $this->evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/SLIK01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_scheme' => 'Modal Kerja',
        ]);
    }

    public function test_default_term_months_is_zero(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('openCreateForm')
            ->assertSet('term_months', 0)
            ->assertSet('installment_amount', 0);
    }

    public function test_differentiate_maturity_and_realization_date_to_term_months(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('openCreateForm')
            ->assertSet('term_months', 0)
            ->set('realization_date', '2024-01-15')
            ->set('maturity_date', '2026-01-15')
            ->assertSet('term_months', 24);
    }

    public function test_installment_amount_auto_calculates_if_not_provided(): void
    {
        $this->actingAs($this->ao);

        // 24,000,000 for 12 months @ 12% Flat:
        // Principal: 2,000,000 + Interest: (24,000,000 * 0.12 / 12) = 240,000 -> 2,240,000
        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('openCreateForm')
            ->set('bank_name', 'Bank BCA')
            ->set('original_amount', 24000000)
            ->set('outstanding_balance', 20000000)
            ->set('interest_rate', 12.0)
            ->set('interest_method', 'Flat')
            ->set('realization_date', '2024-01-10')
            ->set('maturity_date', '2025-01-10')
            // term_months automatically becomes 12
            ->assertSet('term_months', 12)
            // installment_amount automatically becomes 2,240,000
            ->assertSet('installment_amount', 2240000)
            ->set('collectibility', 'Lancar')
            ->set('is_verified', true)
            ->call('saveLoan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('evaluation_v2_loans', [
            'evaluation_v2_id' => $this->evaluation->id,
            'bank_name' => 'Bank BCA',
            'term_months' => 12,
            'installment_amount' => 2240000,
        ]);
    }

    public function test_installment_amount_retains_manual_input_when_provided(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('openCreateForm')
            ->set('bank_name', 'Bank Mandiri')
            ->set('original_amount', 24000000)
            ->set('outstanding_balance', 18000000)
            ->set('interest_rate', 12.0)
            ->set('term_months', 12)
            ->set('installment_amount', 2500000) // custom manual override
            ->set('collectibility', 'Lancar')
            ->set('is_verified', true)
            ->call('saveLoan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('evaluation_v2_loans', [
            'evaluation_v2_id' => $this->evaluation->id,
            'bank_name' => 'Bank Mandiri',
            'term_months' => 12,
            'installment_amount' => 2500000,
        ]);
    }

    public function test_slik_stage_can_delete_loan(): void
    {
        $this->actingAs($this->ao);

        $loan = $this->evaluation->loans()->create([
            'bank_name' => 'Bank BNI',
            'original_amount' => 30000000,
            'outstanding_balance' => 15000000,
            'collectibility' => 'Lancar',
            'interest_rate' => 12.0,
            'interest_method' => 'Flat',
            'term_months' => 24,
            'installment_amount' => 1550000,
            'is_verified' => true,
        ]);

        $this->assertDatabaseHas('evaluation_v2_loans', ['id' => $loan->id]);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->assertSeeHtml('slik-loan-' . $loan->id)
            ->call('deleteLoan', $loan->id)
            ->assertDispatched('swal:modal');

        $this->assertDatabaseMissing('evaluation_v2_loans', ['id' => $loan->id]);
    }

    public function test_import_slik_ignores_loans_with_zero_baki_debet(): void
    {
        $this->actingAs($this->ao);

        // User's exact example JSON where both facilities have bakiDebet 0
        $json = json_encode([
            'header' => ['kodeReferensiPengguna' => '11111111'],
            'individual' => [
                'fasilitas' => [
                    'kreditPembiayan' => [
                        [
                            'ljk' => '620050',
                            'ljkKet' => 'PT. BPRS Amanah 1',
                            'bakiDebet' => '0',
                            'tanggalMulai' => '20220708',
                            'tanggalJatuhTempo' => '20250708',
                            'sukuBungaImbalan' => '21',
                            'jenisSukuBungaImbalanKet' => 'Margin',
                            'kualitas' => '1',
                            'plafonAwal' => '29045017',
                        ],
                        [
                            'ljk' => '620050',
                            'ljkKet' => 'PT. BPRS Amanah 2',
                            'bakiDebet' => '0',
                            'tanggalMulai' => '20230105',
                            'tanggalJatuhTempo' => '20250105',
                            'sukuBungaImbalan' => '28',
                            'jenisSukuBungaImbalanKet' => 'Margin',
                            'kualitas' => '1',
                            'plafonAwal' => '15000000',
                        ],
                    ],
                ],
            ],
        ]);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('importSlikContent', $json)
            ->assertDispatched('swal:modal');

        $this->assertEquals(0, $this->evaluation->loans()->count());
    }

    public function test_import_slik_inserts_active_loans_and_maps_fields_correctly(): void
    {
        $this->actingAs($this->ao);

        $json = json_encode([
            'header' => ['kodeReferensiPengguna' => '11111111'],
            'individual' => [
                'fasilitas' => [
                    'kreditPembiayan' => [
                        // Zero baki debet: MUST be ignored
                        [
                            'ljkKet' => 'PT. Bank Lunas',
                            'bakiDebet' => '0',
                            'plafonAwal' => '10000000',
                            'kualitas' => '1',
                        ],
                        // Active loan: MUST be inserted
                        [
                            'ljk' => '620050',
                            'ljkKet' => 'PT. Bank Perekonomian Rakyat Syariah Amanah Sejahtera',
                            'bakiDebet' => '18000000',
                            'tanggalMulai' => '20220708',
                            'tanggalJatuhTempo' => '20250708',
                            'sukuBungaImbalan' => '21',
                            'jenisSukuBungaImbalanKet' => 'Margin',
                            'kualitas' => '1',
                            'plafonAwal' => '29045017',
                        ],
                    ],
                ],
            ],
        ]);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('importSlikContent', $json)
            ->assertDispatched('swal:modal');

        $this->assertEquals(1, $this->evaluation->loans()->count());

        $loan = $this->evaluation->loans()->first();
        $this->assertEquals('PT. Bank Perekonomian Rakyat Syariah Amanah Sejahtera', $loan->bank_name);
        $this->assertEquals(29045017.0, (float) $loan->original_amount);
        $this->assertEquals(18000000.0, (float) $loan->outstanding_balance);
        $this->assertEquals('Lancar', $loan->collectibility);
        $this->assertEquals(21.0, (float) $loan->interest_rate);
        $this->assertEquals('Flat', $loan->interest_method); // Mapped from "Margin"
        $this->assertEquals('2022-07-08', $loan->realization_date->format('Y-m-d'));
        $this->assertEquals('2025-07-08', $loan->maturity_date->format('Y-m-d'));
        $this->assertEquals(36, $loan->term_months);
        $this->assertGreaterThan(0, $loan->installment_amount);
        $this->assertTrue((bool) $loan->is_verified);
    }

    public function test_import_slik_maps_interest_method_options_and_defaults_to_flat(): void
    {
        $this->actingAs($this->ao);

        $json = json_encode([
            'individual' => [
                'fasilitas' => [
                    'kreditPembiayan' => [
                        [
                            'ljkKet' => 'Bank Fixed',
                            'bakiDebet' => '5000000',
                            'plafonAwal' => '10000000',
                            'sukuBungaImbalan' => '12',
                            'jenisSukuBungaImbalanKet' => 'Suku Bunga Fixed',
                            'kualitas' => '1',
                            'tanggalMulai' => '20230101',
                            'tanggalJatuhTempo' => '20240101',
                        ],
                        [
                            'ljkKet' => 'Bank Unknown',
                            'bakiDebet' => '3000000',
                            'plafonAwal' => '5000000',
                            'sukuBungaImbalan' => '10',
                            'jenisSukuBungaImbalanKet' => 'Lainnya Tidak Cocok',
                            'kualitas' => '2',
                            'tanggalMulai' => '20230101',
                            'tanggalJatuhTempo' => '20230701',
                        ],
                    ],
                ],
            ],
        ]);

        Livewire::test(SlikStage::class, ['evaluation' => $this->evaluation])
            ->call('importSlikContent', $json);

        $fixedLoan = $this->evaluation->loans()->where('bank_name', 'Bank Fixed')->first();
        $this->assertEquals('Flat', $fixedLoan->interest_method);

        $unknownLoan = $this->evaluation->loans()->where('bank_name', 'Bank Unknown')->first();
        $this->assertEquals('Flat', $unknownLoan->interest_method); // Defaulted to Flat
        $this->assertEquals('DPK', $unknownLoan->collectibility);

        // Verify stage_summaries['slik'] is automatically refreshed upon import
        $this->evaluation->refresh();
        $this->assertEquals(2, $this->evaluation->stage_summaries['slik']['loan_count']);
        $this->assertEquals(8000000.0, (float) $this->evaluation->stage_summaries['slik']['total_outstanding']);
        $this->assertEquals('DPK', $this->evaluation->stage_summaries['slik']['worst_collectibility']);
    }
}
