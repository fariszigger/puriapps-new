<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\PrintView;
use App\Livewire\EvaluationsV2\Stages\NeracaStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\Evaluations\NeracaStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Stage4NeracaTest extends TestCase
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
            'name' => 'Budi Santoso',
            'identity_number' => '3515089876543211',
            'phone_number' => '081298765433',
            'address' => 'Jl. Pahlawan No. 12, Sidoarjo',
            'user_id' => $this->ao->id,
        ]);

        $this->evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/NERACA01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_scheme' => 'Modal Kerja',
        ]);
    }

    public function test_neraca_stage_mounts_with_default_other_assets_row(): void
    {
        $this->actingAs($this->ao);

        $component = Livewire::test(NeracaStage::class, ['evaluation' => $this->evaluation]);
        $otherAssets = $component->get('other_assets');

        $this->assertIsArray($otherAssets);
        $this->assertCount(1, $otherAssets);
        $this->assertSame('', $otherAssets[0]['name']);
        $this->assertSame('Logam Mulia', $otherAssets[0]['type']);
    }

    public function test_neraca_stage_can_add_and_remove_other_assets(): void
    {
        $this->actingAs($this->ao);

        $component = Livewire::test(NeracaStage::class, ['evaluation' => $this->evaluation])
            ->set('other_assets.0.name', 'Emas Antam 10gr')
            ->set('other_assets.0.type', 'Logam Mulia')
            ->set('other_assets.0.estimated_price', 15000000)
            ->call('addOtherAsset')
            ->set('other_assets.1.name', 'Piutang Supplier B')
            ->set('other_assets.1.type', 'Piutang')
            ->set('other_assets.1.estimated_price', 5000000);

        $otherAssets = $component->get('other_assets');
        $this->assertCount(2, $otherAssets);
        $this->assertSame('Emas Antam 10gr', $otherAssets[0]['name']);
        $this->assertSame('Piutang Supplier B', $otherAssets[1]['name']);

        // Remove first asset
        $component->call('removeOtherAsset', 0);
        $remaining = $component->get('other_assets');
        $this->assertCount(1, $remaining);
        $this->assertSame('Piutang Supplier B', $remaining[0]['name']);
        $this->assertEquals(5000000, $remaining[0]['estimated_price']);
    }

    public function test_neraca_stage_saves_other_assets_array_and_computes_totals(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(NeracaStage::class, ['evaluation' => $this->evaluation])
            ->set('kas_usaha', 10000000)
            ->set('piutang_usaha', 5000000)
            ->set('persediaan', 15000000)
            ->set('custom_assets', [
                ['name' => 'Gudang Toko', 'type' => 'Properti', 'estimated_price' => 100000000],
            ])
            ->set('other_assets', [
                ['name' => 'Emas Batangan', 'type' => 'Logam Mulia', 'estimated_price' => 20000000],
                ['name' => 'Deposito Mandiri', 'type' => 'Simpanan', 'estimated_price' => 10000000],
            ])
            ->call('save')
            ->assertDispatched('stage-saved', stage: 'neraca');

        $this->evaluation->refresh();
        $this->assertNotNull($this->evaluation->balanceSheet);

        // Total Aktiva Lancar: 10 + 5 + 15 = 30M
        // Total Custom Assets: 100M
        // Total Other Assets: 20 + 10 = 30M
        // Total Assets: 30 + 100 + 30 = 160M
        $this->assertEquals(160000000.0, (float) $this->evaluation->balanceSheet->total_assets);
        $this->assertEquals(30000000.0, (float) $this->evaluation->balanceSheet->other_assets_before);

        $details = $this->evaluation->balanceSheet->other_assets_details;
        $this->assertIsArray($details);
        $this->assertCount(2, $details);
        $this->assertSame('Emas Batangan', $details[0]['name']);
        $this->assertEquals(20000000, $details[0]['estimated_price']);
        $this->assertSame('Deposito Mandiri', $details[1]['name']);
        $this->assertEquals(10000000, $details[1]['estimated_price']);
    }

    public function test_neraca_stage_mounts_with_existing_other_assets_details(): void
    {
        $this->evaluation->balanceSheet()->create([
            'kas_usaha' => 5000000,
            'other_assets_before' => 25000000,
            'other_assets_details' => [
                ['name' => 'Tabungan Emas Pegadaian', 'type' => 'Logam Mulia', 'estimated_price' => 25000000],
            ],
            'total_assets' => 30000000,
        ]);

        $this->actingAs($this->ao);

        $component = Livewire::test(NeracaStage::class, ['evaluation' => $this->evaluation]);
        $otherAssets = $component->get('other_assets');

        $this->assertCount(1, $otherAssets);
        $this->assertSame('Tabungan Emas Pegadaian', $otherAssets[0]['name']);
        $this->assertEquals(25000000.0, $otherAssets[0]['estimated_price']);
    }

    public function test_print_view_displays_other_assets(): void
    {
        $this->evaluation->customAssets()->create([
            'name' => 'Ruko Usaha',
            'type' => 'Properti',
            'estimated_price' => 150000000,
        ]);

        $this->evaluation->balanceSheet()->create([
            'kas_usaha' => 10000000,
            'piutang_usaha' => 5000000,
            'persediaan' => 15000000,
            'other_assets_before' => 25000000,
            'other_assets_details' => [
                ['name' => 'Emas Antam', 'type' => 'Logam Mulia', 'estimated_price' => 25000000],
            ],
            'total_assets' => 205000000,
            'kewajiban_lancar' => 0,
            'modal_usaha' => 205000000,
        ]);

        $this->actingAs($this->ao);

        Livewire::test(PrintView::class, ['evaluation' => $this->evaluation])
            ->assertSee('Ruko Usaha')
            ->assertSee('Emas Antam (Logam Mulia)')
            ->assertSee('25.000.000');
    }

    public function test_show_page_renders_lihat_mpk_button_and_iframe_modal(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $this->evaluation])
            ->assertSee('Lihat Memorandum Analisa Kredit')
            ->assertSee('Pratinjau Memorandum Analisa Kredit')
            ->assertSee('Memorandum Analisa Kredit')
            ->assertSee('x-teleport="body"', false)
            ->assertSee('z-[99999]')
            ->assertSee('w-screen h-screen')
            ->assertSee('Layar Penuh')
            ->assertDontSee('🖨️ Cetak MPK');

        // Test standalone print view has top bar
        $responseStandalone = $this->get(route('v2.evaluations.print', $this->evaluation));
        $responseStandalone->assertStatus(200);
        $responseStandalone->assertSee('Cetak Dokumen');

        // Test embedded print view omits standalone top bar
        $responseEmbedded = $this->get(route('v2.evaluations.print', ['evaluation' => $this->evaluation, 'embedded' => 1]));
        $responseEmbedded->assertStatus(200);
        $responseEmbedded->assertDontSee('Cetak Dokumen');
    }

    public function test_evaluation_uses_hash_in_route_urls_and_redirects_numeric_id(): void
    {
        $this->actingAs($this->ao);

        $this->assertNotEmpty($this->evaluation->hash);
        $this->assertEquals(12, strlen($this->evaluation->hash));

        // URL generation must use the hash, not the integer ID
        $showUrl = route('v2.evaluations.show', $this->evaluation);
        $this->assertStringContainsString('/v2/evaluations/' . $this->evaluation->hash, $showUrl);
        $this->assertDoesNotMatchRegularExpression('#/v2/evaluations/' . $this->evaluation->id . '(/|\?|$)#', $showUrl);

        $stageUrl = route('v2.evaluations.show', [$this->evaluation, 'stage' => 'agunan']);
        $this->assertStringContainsString('/v2/evaluations/' . $this->evaluation->hash . '?stage=agunan', $stageUrl);

        // Accessing with hash succeeds
        $responseHash = $this->get($stageUrl);
        $responseHash->assertStatus(200);

        // Accessing with numeric ID redirects to the tamper-proof hash URL
        $responseNumeric = $this->get('/v2/evaluations/' . $this->evaluation->id . '?stage=agunan');
        $responseNumeric->assertRedirect($stageUrl);

        // Accessing with a tampered / invalid hash fails with 404
        $responseTampered = $this->get('/v2/evaluations/tampered9999?stage=agunan');
        $responseTampered->assertStatus(404);
    }

    public function test_neraca_hidden_and_ignored_when_not_wirausaha(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'PNS / BUMN',
        ]);

        $this->evaluation->collaterals()->create([
            'type' => 'vehicle',
            'owner_name' => 'Budi Santoso',
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'market_value' => 75000000,
            'bank_value' => 60000000,
        ]);
        $this->evaluation->refresh();

        // 1. Show component excludes Neraca from stage stepper
        $showTest = Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $this->evaluation]);
        $stages = $showTest->get('stages');
        $this->assertNotContains('neraca', $stages);
        $this->assertCount(5, $stages);
        $this->assertSame(['data', 'slik', 'cashflow', 'agunan', 'scoring'], $stages);

        // Attempting to set activeStage to 'neraca' is blocked
        $showTest->call('setActiveStage', 'neraca');
        $this->assertNotSame('neraca', $showTest->get('activeStage'));

        // Saving cashflow advances directly to agunan
        $showTest->call('onStageSaved', 'cashflow');
        $this->assertSame('agunan', $showTest->get('activeStage'));

        // 2. Cashflow stage button points to Agunan, not Neraca
        $cashflowTest = Livewire::test(\App\Livewire\EvaluationsV2\Stages\CashflowStage::class, ['evaluation' => $this->evaluation]);
        $cashflowTest->assertSee('Simpan & Lanjut ke Agunan →')
            ->assertDontSee('Simpan & Lanjut ke Neraca →');

        // 3. Print view hides both Laba Rugi and Neraca when employee without business, renumbering Agunan to D and Realisasi to E
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertDontSee('D. LAPORAN LABA / RUGI')
            ->assertDontSee('. NERACA')
            ->assertSee('D. DATA AGUNAN')
            ->assertSee('E. REALISASI KREDIT / PEMBIAYAAN');

        // 4. Scoring stage does not load DAR/DER from balanceSheet even if one existed
        $this->evaluation->balanceSheet()->create([
            'dar' => 85.0, // normally score 1
            'der' => 350.0, // normally score 1
        ]);
        $this->evaluation->refresh();

        $scoringTest = Livewire::test(\App\Livewire\EvaluationsV2\Stages\ScoringStage::class, ['evaluation' => $this->evaluation]);
        // Ignored, so defaults remain 5 and 5 instead of 1
        $this->assertEquals(5, $scoringTest->get('capital_dar'));
        $this->assertEquals(5, $scoringTest->get('capital_der'));
    }

    public function test_neraca_shown_and_calculated_when_wirausaha(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $this->evaluation->collaterals()->create([
            'type' => 'vehicle',
            'owner_name' => 'Budi Santoso',
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'market_value' => 75000000,
            'bank_value' => 60000000,
        ]);
        $this->evaluation->refresh();

        // 1. Show component includes Neraca in stage stepper
        $showTest = Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $this->evaluation]);
        $stages = $showTest->get('stages');
        $this->assertContains('neraca', $stages);
        $this->assertCount(6, $stages);

        // Saving cashflow advances to neraca
        $showTest->call('onStageSaved', 'cashflow');
        $this->assertSame('neraca', $showTest->get('activeStage'));

        // 2. Cashflow stage button points to Neraca
        $cashflowTest = Livewire::test(\App\Livewire\EvaluationsV2\Stages\CashflowStage::class, ['evaluation' => $this->evaluation]);
        $cashflowTest->assertSee('Simpan & Lanjut ke Neraca →')
            ->assertDontSee('Simpan & Lanjut ke Agunan →');

        // 3. Print view displays E. NERACA, F. DATA AGUNAN, and G. REALISASI
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('E. NERACA')
            ->assertSee('F. DATA AGUNAN')
            ->assertSee('G. REALISASI KREDIT / PEMBIAYAAN');
    }

    public function test_aktiva_lancar_does_not_sync_from_cashflow(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->cashflow()->create([
            'cash_bank_total_before' => 9348333,
            'cash_in_business_before' => 5833333,
            'cash_out_total_before' => 4325000,
        ]);

        // When mounting without an existing balanceSheet, kas_usaha must not sync from cashflow (stays 0)
        Livewire::test(NeracaStage::class, ['evaluation' => $this->evaluation])
            ->assertSet('kas_usaha', 0)
            ->assertSet('piutang_usaha', 0)
            ->assertSet('persediaan', 0)
            ->assertDontSee('Dapat disinkronkan dari saldo kas operasional Cash Flow')
            ->assertDontSee('Hutang Pihak Ketiga (Supplier / Rekan Usaha)')
            ->assertDontSee('Hutang BPR / Lembaga Keuangan Lain')
            ->assertDontSee('Hutang Lain-lain');
    }
}
