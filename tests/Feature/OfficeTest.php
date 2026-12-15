<?php

namespace Tests\Feature;

use App\Models\Office;
use App\Models\OfficeAoReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OfficeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->assignRole($adminRole);
    }

    public function test_dashboard_displays_monitoring_kantor_menu(): void
    {
        $response = $this->actingAs($this->user)->get(route('home'));

        $response->assertOk();
        $response->assertSee('Monitoring Kantor');
        $response->assertSee(route('offices.index'));
    }

    public function test_monitoring_kantor_is_restricted_to_allowed_roles(): void
    {
        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $direksiRole = Role::firstOrCreate(['name' => 'Direksi', 'guard_name' => 'web']);
        $kepalaRole = Role::firstOrCreate(['name' => 'Kepala Kantor Kas', 'guard_name' => 'web']);

        $aoUser = User::factory()->create();
        $aoUser->assignRole($aoRole);

        $this->actingAs($aoUser)->get(route('home'))->assertOk()->assertDontSee('Monitoring Kantor');
        $this->actingAs($aoUser)->get(route('offices.index'))->assertForbidden();

        foreach ([$direksiRole, $kepalaRole] as $role) {
            $u = User::factory()->create();
            $u->assignRole($role);
            $this->actingAs($u)->get(route('home'))->assertOk()->assertSee('Monitoring Kantor');
            $this->actingAs($u)->get(route('offices.index'))->assertOk();
        }
    }

    public function test_can_create_kantor_cabang_and_kantor_kas_with_address(): void
    {
        $this->actingAs($this->user);

        $resCabang = $this->post(route('offices.store'), [
            'name' => 'Kantor Cabang Mojokerto',
            'type' => 'Kantor Cabang',
            'address' => 'Jl. Majapahit No. 10, Mojokerto',
        ]);
        $resCabang->assertRedirect(route('offices.index'));

        $resKas = $this->post(route('offices.store'), [
            'name' => 'Kantor Kas Sooko',
            'type' => 'Kantor Kas',
            'address' => 'Jl. Raya Sooko No. 45, Mojokerto',
        ]);
        $resKas->assertRedirect(route('offices.index'));

        $this->assertDatabaseHas('offices', [
            'name' => 'Kantor Cabang Mojokerto',
            'type' => 'Kantor Cabang',
            'address' => 'Jl. Majapahit No. 10, Mojokerto',
        ]);
        $this->assertDatabaseHas('offices', [
            'name' => 'Kantor Kas Sooko',
            'type' => 'Kantor Kas',
            'address' => 'Jl. Raya Sooko No. 45, Mojokerto',
        ]);

        $indexRes = $this->get(route('offices.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Kantor Cabang Mojokerto');
        $indexRes->assertSee('Kantor Kas Sooko');
    }

    public function test_office_type_validation_rejects_invalid_type(): void
    {
        $response = $this->actingAs($this->user)->post(route('offices.store'), [
            'name' => 'Kantor Pusat',
            'type' => 'Invalid Type',
            'address' => 'Jl. Test No. 1',
        ]);

        $response->assertSessionHasErrors('type');
    }

    public function test_can_update_and_delete_office(): void
    {
        $this->actingAs($this->user);

        $office = Office::create([
            'name' => 'Kantor Kas Lama',
            'type' => 'Kantor Kas',
            'address' => 'Jl. Lama No. 1',
        ]);

        $updateRes = $this->put(route('offices.update', $office), [
            'name' => 'Kantor Cabang Baru',
            'type' => 'Kantor Cabang',
            'address' => 'Jl. Baru No. 99',
        ]);
        $updateRes->assertRedirect(route('offices.index'));

        $this->assertDatabaseHas('offices', [
            'id' => $office->id,
            'name' => 'Kantor Cabang Baru',
            'type' => 'Kantor Cabang',
            'address' => 'Jl. Baru No. 99',
        ]);

        $deleteRes = $this->delete(route('offices.destroy', $office));
        $deleteRes->assertRedirect(route('offices.index'));

        $this->assertDatabaseMissing('offices', ['id' => $office->id]);
    }

    public function test_unified_monthly_input_and_readonly_monitoring_views(): void
    {
        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);

        $office = Office::create([
            'name' => 'Kantor Kas Mojosari',
            'type' => 'Kantor Kas',
            'address' => 'Jln. Airlangga No. 55',
        ]);

        $ao1 = User::factory()->create([
            'name' => 'Anggradia P',
            'office_branch' => 'Kantor Kas Mojosari',
        ]);
        $ao1->assignRole($aoRole);

        $aoOtherBranch = User::factory()->create([
            'name' => 'Other Branch AO',
            'office_branch' => 'Kantor Cabang Lain',
        ]);
        $aoOtherBranch->assignRole($aoRole);

        $this->actingAs($this->user);

        // 1. Office hub shows Add Data button and 4 Indonesian result menus
        $hubResponse = $this->get(route('offices.show', $office));
        $hubResponse->assertOk();
        $hubResponse->assertSee('Add Data');
        $hubResponse->assertSee(route('offices.input.index', $office));
        $hubResponse->assertSee('Kredit');
        $hubResponse->assertSee('Simpanan');
        $hubResponse->assertSee('Pendapatan dan Pengeluaran');
        $hubResponse->assertSee('Rincian');

        // 2. Input index lists 12 months with Belum Diisi status initially
        $inputIndexRes = $this->get(route('offices.input.index', ['office' => $office, 'year' => 2026]));
        $inputIndexRes->assertOk();
        $inputIndexRes->assertSee('Januari 2026');
        $inputIndexRes->assertSee('Desember 2026');
        $inputIndexRes->assertSee('Belum Diisi');

        // Add a custom saving product and custom expense type from input index
        $this->post(route('offices.saving.products.store', $office), [
            'name' => 'TabunganKu',
        ])->assertRedirect();

        $this->post(route('offices.expense.types.store', $office), [
            'name' => 'Biaya Internet',
        ])->assertRedirect();

        // 3. Unified monthly input form shows matching AO, saving products & expense types
        $formRes = $this->get(route('offices.input.form', ['office' => $office, 'year' => 2026, 'month' => 1]));
        $formRes->assertOk();
        $formRes->assertSee('Anggradia P');
        $formRes->assertDontSee('Other Branch AO');
        $formRes->assertSee('Simade');
        $formRes->assertSee('TabunganKu');
        $formRes->assertSee('Pendapatan Bunga');
        $formRes->assertSee('Beban Bunga Tabungan');
        $formRes->assertSee('Biaya Sewa Gedung');
        $formRes->assertSee('Biaya Internet');

        // Save December 2025 baseline via unified monthly input
        $this->post(route('offices.input.store', ['office' => $office, 'year' => 2025, 'month' => 12]), [
            'credit' => [
                $ao1->id => [
                    'customer_count' => 108,
                    'bakidebet' => 6223224385,
                    'npl_amount' => 811843191,
                ],
            ],
        ])->assertRedirect(route('offices.input.index', ['office' => $office, 'year' => 2025]));

        // Save January 2026 complete monthly data (Credit, Saving, Pendapatan, Beban)
        $this->post(route('offices.input.store', ['office' => $office, 'year' => 2026, 'month' => 1]), [
            'credit' => [
                $ao1->id => [
                    'customer_count' => 107,
                    'bakidebet' => 5831949702,
                    'npl_amount' => 896562729,
                ],
            ],
            'saving' => [
                ['product_name' => 'Simade', 'account_count' => 50, 'amount' => 150000000],
                ['product_name' => 'Deposito', 'account_count' => 5, 'amount' => 250000000],
            ],
            'pendapatan_bunga' => 50000000,
            'beban_bunga_tabungan' => 3000000,
            'beban_bunga_deposito' => 7000000,
            'gaji_karyawan' => 8000000,
            'expenses' => [
                ['item_name' => 'Biaya Sewa Gedung', 'amount' => 1500000],
                ['item_name' => 'Biaya Internet', 'amount' => 500000],
            ],
        ])->assertRedirect(route('offices.input.index', ['office' => $office, 'year' => 2026]));

        // Input index now shows Sudah Diisi for January 2026
        $this->get(route('offices.input.index', ['office' => $office, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Sudah Diisi');

        // 4. Verify read-only views display results and do NOT render input forms
        $creditRes = $this->get(route('offices.credit', ['office' => $office, 'from_month' => '2025-12', 'to_month' => '2026-12']));
        $creditRes->assertOk();
        $creditRes->assertSee('Anggradia P');
        $creditRes->assertDontSee('Other Branch AO');
        $creditRes->assertSee('DES 2025');
        $creditRes->assertSee('JANUARI 2026');
        $creditRes->assertSee('Grafik Jumlah Debitur');
        $creditRes->assertSee('Grafik Baki Debet (Rp)');
        $creditRes->assertSee('Grafik Nominal NPL (Rp)');
        $creditRes->assertSee('Sumbu Y: Jumlah Debitur (Nasabah)');
        $creditRes->assertSee('Sumbu X: Periode Bulan');
        $creditRes->assertDontSee('Input / Update Laporan Bulanan AO');
        $creditRes->assertDontSee('PERKEMBANGAN DARI BULAN SEBELUMNYA');

        $savingRes = $this->get(route('offices.saving', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-12']));
        $savingRes->assertOk();
        $savingRes->assertSee('Grafik Total Saldo Simpanan (Rp)');
        $savingRes->assertSee('Grafik Jumlah Rekening Saving (Per Produk)');
        $savingRes->assertSee('Grafik Nominal Saldo Saving (Per Produk)');
        $savingRes->assertSee('Sumbu Y: Jumlah Rekening');
        $savingRes->assertSee('Sumbu X: Periode Bulan');
        $savingRes->assertSee('150000000');
        $savingRes->assertDontSee('Input / Update Data Saving');
        $savingRes->assertDontSee('PERKEMBANGAN DARI BULAN SEBELUMNYA');

        $finRes = $this->get(route('offices.financial', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-12']));
        $finRes->assertOk();
        $finRes->assertSee('PENDAPATAN DAN BEBAN AKUMULATIF');
        $finRes->assertSee('PENDAPATAN BUNGA DAN BEBAN RIIL PER BULAN');
        $finRes->assertSee('BEBAN DILUAR BEBAN DANA PIHAK KETIGA (DPK)');
        $finRes->assertSee('Biaya Sewa Gedung');
        $finRes->assertSee('Biaya Internet');
        $finRes->assertSee('2.000.000'); // Biaya Lain-Lain = 1.5M + 0.5M
        $finRes->assertSee('10.000.000'); // Total Beban Bulanan = 8M + 2M
        $finRes->assertSee('30.000.000'); // Laba = 40M - 10M

        $headRole = Role::firstOrCreate(['name' => 'Kepala Kantor Kas', 'guard_name' => 'web']);
        $headUser = User::factory()->create([
            'name' => 'Weny Try Setyowati',
            'office_branch' => 'Kantor Kas Mojosari',
        ]);
        $headUser->assignRole($headRole);

        // Net = 50M - (3M + 7M + 8M + 2M) = 30M; Pendapatan Bunga Bersih = 50M - 3M - 7M = 40M
        $this->get(route('offices.summary', ['office' => $office, 'curr_month' => '2026-01', 'comp_month' => '2025-12']))
            ->assertOk()
            ->assertSee('DATA SIMPANAN')
            ->assertSee('DATA KREDIT')
            ->assertSee('Pendapatan Bunga Bersih')
            ->assertSee('40.000.000')
            ->assertSee('30.000.000')
            ->assertSee('Weny Try Setyowati')
            ->assertSee('Kepala Kantor Kas Mojosari');

        // 5. Verify PDF & XLS exports across menus
        foreach ([
            route('offices.credit.pdf', ['office' => $office, 'from_month' => '2025-12', 'to_month' => '2026-01']),
            route('offices.saving.pdf', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-06']),
            route('offices.financial.pdf', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-06']),
            route('offices.summary.pdf', ['office' => $office, 'curr_month' => '2026-01', 'comp_month' => '2025-12']),
        ] as $pdfUrl) {
            $this->get($pdfUrl)->assertOk()->assertHeader('content-type', 'application/pdf');
        }

        foreach ([
            route('offices.credit.xls', ['office' => $office, 'from_month' => '2025-12', 'to_month' => '2026-01']),
            route('offices.saving.xls', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-06']),
            route('offices.financial.xls', ['office' => $office, 'from_month' => '2026-01', 'to_month' => '2026-06']),
            route('offices.summary.xls', ['office' => $office, 'curr_month' => '2026-01', 'comp_month' => '2025-12']),
        ] as $xlsUrl) {
            $xlsRes = $this->get($xlsUrl)->assertOk();
            $this->assertStringContainsString('application/vnd.ms-excel', (string) $xlsRes->headers->get('content-type'));
        }

        // 6. Verify deleting a month clears all monthly records
        $this->delete(route('offices.input.destroy', ['office' => $office, 'year' => 2026, 'month' => 1]))
            ->assertRedirect(route('offices.input.index', ['office' => $office, 'year' => 2026]));

        $this->assertEquals(0, OfficeAoReport::where('office_id', $office->id)->where('year', 2026)->where('month', 1)->count());
    }
}
