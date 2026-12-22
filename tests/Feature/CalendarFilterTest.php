<?php

namespace Tests\Feature;

use App\Models\CreditDisbursement;
use App\Models\Customer;
use App\Models\CustomerVisit;
use App\Models\User;
use App\Models\WarningLetter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CalendarFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $aoAlpha;
    protected User $aoBeta;

    protected function setUp(): void
    {
        parent::setUp();

        $viewAllPermission = Permission::firstOrCreate(['name' => 'view all data', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($viewAllPermission);
        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['code' => 'ADM']);
        $this->admin->assignRole($adminRole);

        $this->aoAlpha = User::factory()->create(['name' => 'AO Alpha', 'code' => 'AO-01']);
        $this->aoAlpha->assignRole($aoRole);

        $this->aoBeta = User::factory()->create(['name' => 'AO Beta', 'code' => 'AO-02']);
        $this->aoBeta->assignRole($aoRole);
    }

    public function test_non_ao_user_can_filter_calendar_and_recap_by_ao_code(): void
    {
        $today = Carbon::today();

        $custAlpha = Customer::create([
            'name' => 'Nasabah Alpha',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000001',
            'phone_number' => '081234567890',
            'dob' => $today->copy()->subYears(30)->format('Y-m-d'),
            'user_id' => $this->aoAlpha->id,
        ]);

        $custBeta = Customer::create([
            'name' => 'Nasabah Beta',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000002',
            'phone_number' => '081234567891',
            'dob' => $today->copy()->subYears(32)->format('Y-m-d'),
            'user_id' => $this->aoBeta->id,
        ]);

        CustomerVisit::create([
            'customer_id' => $custAlpha->id,
            'user_id' => $this->aoAlpha->id,
            'kolektibilitas' => '1',
            'ketemu_dengan' => 'Debitur',
            'hasil_penagihan' => 'Lancar Alpha',
            'tanggal_janji_bayar' => $today->copy()->addDays(2)->format('Y-m-d'),
            'jumlah_pembayaran' => 500000,
        ]);

        CustomerVisit::create([
            'customer_id' => $custBeta->id,
            'user_id' => $this->aoBeta->id,
            'kolektibilitas' => '2',
            'ketemu_dengan' => 'Debitur',
            'hasil_penagihan' => 'Lancar Beta',
            'tanggal_janji_bayar' => $today->copy()->addDays(2)->format('Y-m-d'),
            'jumlah_pembayaran' => 750000,
        ]);

        WarningLetter::create([
            'customer_id' => $custAlpha->id,
            'user_id' => $this->aoAlpha->id,
            'type' => 'sp1',
            'letter_number' => 'SP1-001',
            'letter_date' => $today->copy()->subDays(18)->format('Y-m-d'),
        ]);

        WarningLetter::create([
            'customer_id' => $custBeta->id,
            'user_id' => $this->aoBeta->id,
            'type' => 'sp2',
            'letter_number' => 'SP2-002',
            'letter_date' => $today->copy()->subDays(18)->format('Y-m-d'),
        ]);

        CreditDisbursement::create([
            'user_id' => $this->aoAlpha->id,
            'nomor_spk' => 'SPK-ALPHA-01',
            'customer_name' => 'Debitur Payday Alpha',
            'amount' => 10000000,
            'jangka_waktu' => 12,
            'suku_bunga' => 1.5,
            'angsuran' => 950000,
            'disbursement_date' => $today->copy()->addDays(3)->format('Y-m-d'),
            'status' => 'Aktif',
        ]);

        CreditDisbursement::create([
            'user_id' => $this->aoBeta->id,
            'nomor_spk' => 'SPK-BETA-01',
            'customer_name' => 'Debitur Payday Beta',
            'amount' => 15000000,
            'jangka_waktu' => 12,
            'suku_bunga' => 1.5,
            'angsuran' => 1250000,
            'disbursement_date' => $today->copy()->addDays(3)->format('Y-m-d'),
            'status' => 'Aktif',
        ]);

        // Without filter: both AOs appear
        $allResponse = $this->actingAs($this->admin)->get(route('calendar.index'));
        $allResponse->assertOk();
        $allResponse->assertSee('id="ao_code_filter"', false);
        $allResponse->assertSee('AO-01 - AO Alpha');
        $allResponse->assertSee('AO-02 - AO Beta');
        $allResponse->assertSee('Nasabah Alpha');
        $allResponse->assertSee('Nasabah Beta');

        // With ao_code=AO-01: only AO Alpha events appear
        $filteredResponse = $this->actingAs($this->admin)->get(route('calendar.index', ['ao_code' => 'AO-01']));
        $filteredResponse->assertOk();
        $filteredResponse->assertSee('Nasabah Alpha');
        $filteredResponse->assertSee('Debitur Payday Alpha');
        $filteredResponse->assertDontSee('Nasabah Beta');
        $filteredResponse->assertDontSee('Debitur Payday Beta');

        // Recap also respects ao_code filter
        $recapFiltered = $this->actingAs($this->admin)->get(route('calendar.recap', [
            'month' => $today->month,
            'year' => $today->year,
            'ao_code' => 'AO-01',
        ]));
        $recapFiltered->assertOk();
        $recapFiltered->assertSee('Nasabah Alpha');
        $recapFiltered->assertDontSee('Nasabah Beta');
    }

    public function test_ao_user_cannot_bypass_restriction_using_ao_code_query_param(): void
    {
        $today = Carbon::today();

        $custAlpha = Customer::create([
            'name' => 'Nasabah Alpha',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000003',
            'phone_number' => '081234567892',
            'dob' => $today->copy()->subYears(28)->format('Y-m-d'),
            'user_id' => $this->aoAlpha->id,
        ]);

        $custBeta = Customer::create([
            'name' => 'Nasabah Beta',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000004',
            'phone_number' => '081234567893',
            'dob' => $today->copy()->subYears(29)->format('Y-m-d'),
            'user_id' => $this->aoBeta->id,
        ]);

        $response = $this->actingAs($this->aoAlpha)->get(route('calendar.index', ['ao_code' => 'AO-02']));
        $response->assertOk();
        $response->assertDontSee('id="ao_code_filter"', false);
        $response->assertSee('Nasabah Alpha');
        $response->assertDontSee('Nasabah Beta');
    }
}
