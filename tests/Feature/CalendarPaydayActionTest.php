<?php

namespace Tests\Feature;

use App\Models\CreditDisbursement;
use App\Models\CreditDisbursementPayment;
use App\Models\Customer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CalendarPaydayActionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $aoUser;
    protected CreditDisbursement $disbursement;

    protected function setUp(): void
    {
        parent::setUp();

        $viewAllPermission = Permission::firstOrCreate(['name' => 'view all data', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($viewAllPermission);
        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['code' => 'ADM']);
        $this->admin->assignRole($adminRole);

        $this->aoUser = User::factory()->create(['name' => 'AO Satu', 'code' => 'AO-01']);
        $this->aoUser->assignRole($aoRole);

        $this->disbursement = CreditDisbursement::create([
            'user_id' => $this->aoUser->id,
            'nomor_spk' => 'SPK-TEST-001',
            'customer_name' => 'Debitur Uji Coba',
            'amount' => 10000000,
            'jangka_waktu' => 12,
            'suku_bunga' => 1.5,
            'angsuran' => 950000,
            'disbursement_date' => Carbon::today()->format('Y-m-d'),
            'status' => 'Aktif',
        ]);
    }

    public function test_admin_can_mark_payday_sudah_bayar_for_specific_month_only(): void
    {
        $now = Carbon::now();
        $nextMonth = $now->copy()->addMonth();

        $response = $this->actingAs($this->admin)->postJson(
            route('calendar.payday-action', $this->disbursement),
            [
                'action' => 'paid_month',
                'period_year' => $now->year,
                'period_month' => $now->month,
                'paid_amount' => 950000,
            ]
        );

        $response->assertOk()->assertJson(['success' => true, 'action' => 'paid_month']);

        $this->assertDatabaseHas('credit_disbursement_payments', [
            'credit_disbursement_id' => $this->disbursement->id,
            'period_year' => $now->year,
            'period_month' => $now->month,
            'status' => 'paid',
        ]);

        $calendar = $this->actingAs($this->admin)->get(route('calendar.index'));
        $calendar->assertOk();

        $paydayEvents = collect($calendar->viewData('paydayEvents'));
        $this->assertFalse($paydayEvents->contains('id', 'payday-' . $this->disbursement->id . '-' . $now->format('Y-m')));
        $this->assertTrue($paydayEvents->contains('id', 'payday-' . $this->disbursement->id . '-' . $nextMonth->format('Y-m')));
    }

    public function test_admin_can_reschedule_payday_to_janji_bayar_date(): void
    {
        $now = Carbon::now();
        $promisedDate = $now->copy()->addDays(5)->format('Y-m-d');

        $response = $this->actingAs($this->admin)->postJson(
            route('calendar.payday-action', $this->disbursement),
            [
                'action' => 'reschedule',
                'period_year' => $now->year,
                'period_month' => $now->month,
                'promised_date' => $promisedDate,
                'paid_amount' => 1000000,
            ]
        );

        $response->assertOk()->assertJson(['success' => true, 'action' => 'reschedule']);

        $calendar = $this->actingAs($this->admin)->get(route('calendar.index'));
        $calendar->assertOk();

        $paydayEvents = collect($calendar->viewData('paydayEvents'));
        $event = $paydayEvents->firstWhere('id', 'payday-' . $this->disbursement->id . '-' . $now->format('Y-m'));

        $this->assertNotNull($event);
        $this->assertSame($promisedDate, $event['date']);
        $this->assertTrue($event['rescheduled']);
        $this->assertEquals(1000000, $event['angsuran']);
    }

    public function test_admin_can_mark_payday_lunas_and_remove_all_future_events(): void
    {
        $response = $this->actingAs($this->admin)->postJson(
            route('calendar.payday-action', $this->disbursement),
            ['action' => 'lunas']
        );

        $response->assertOk()->assertJson(['success' => true, 'action' => 'lunas']);

        $this->assertSame('lunas', $this->disbursement->fresh()->status);

        $calendar = $this->actingAs($this->admin)->get(route('calendar.index'));
        $calendar->assertOk();

        $paydayEvents = collect($calendar->viewData('paydayEvents'));
        $this->assertEmpty($paydayEvents->where('credit_disbursement_id', $this->disbursement->id));
    }

    public function test_ao_user_cannot_perform_payday_action(): void
    {
        $now = Carbon::now();

        $response = $this->actingAs($this->aoUser)->postJson(
            route('calendar.payday-action', $this->disbursement),
            [
                'action' => 'paid_month',
                'period_year' => $now->year,
                'period_month' => $now->month,
            ]
        );

        $response->assertForbidden();
        $this->assertSame(0, CreditDisbursementPayment::count());
    }

    public function test_payday_event_includes_customer_phone_number_when_available(): void
    {
        Customer::create([
            'name' => 'debitur uji coba',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000123',
            'phone_number' => '081298765432',
            'user_id' => $this->aoUser->id,
        ]);

        $calendar = $this->actingAs($this->admin)->get(route('calendar.index'));
        $calendar->assertOk();
        $calendar->assertSee('081298765432');

        $paydayEvents = collect($calendar->viewData('paydayEvents'));
        $event = $paydayEvents->firstWhere('credit_disbursement_id', $this->disbursement->id);

        $this->assertNotNull($event);
        $this->assertSame('081298765432', $event['phone_number']);
    }
}
