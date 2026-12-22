<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerVisitManualTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $adminKredit;
    protected User $aoUser;
    protected User $kabagUser;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $createVisitPerm = Permission::firstOrCreate(['name' => 'create customer-visits', 'guard_name' => 'web']);
        $viewVisitPerm = Permission::firstOrCreate(['name' => 'view customer-visits', 'guard_name' => 'web']);

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminKreditRole = Role::firstOrCreate(['name' => 'Admin Kredit', 'guard_name' => 'web']);
        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);

        $aoRole->givePermissionTo([$createVisitPerm, $viewVisitPerm]);

        $this->admin = User::factory()->create(['name' => 'Super Admin']);
        $this->admin->assignRole($adminRole);

        $this->adminKredit = User::factory()->create(['name' => 'Admin Kredit User']);
        $this->adminKredit->assignRole($adminKreditRole);

        $this->aoUser = User::factory()->create(['name' => 'AO Lapangan', 'code' => 'AO-01']);
        $this->aoUser->assignRole($aoRole);

        $this->kabagUser = User::factory()->create(['name' => 'Kepala Bagian']);
        $this->kabagUser->assignRole($kabagRole);

        $this->customer = Customer::create([
            'name' => 'Debitur Uji Kunjungan',
            'type' => 'Perorangan',
            'identity_number' => '3516000000000099',
            'phone_number' => '081234567899',
            'user_id' => $this->aoUser->id,
        ]);
    }

    public function test_admin_and_admin_kredit_can_access_and_store_manual_visit_for_ao(): void
    {
        $indexAdmin = $this->actingAs($this->admin)->get(route('customer-visits.index'));
        $indexAdmin->assertOk()->assertSee('Tambah Kunjungan Manual');

        $indexAdminKredit = $this->actingAs($this->adminKredit)->get(route('customer-visits.index'));
        $indexAdminKredit->assertOk()->assertSee('Tambah Kunjungan Manual');

        $createResponse = $this->actingAs($this->adminKredit)->get(route('customer-visits.manual.create'));
        $createResponse->assertOk()
            ->assertSee('Tambah Kunjungan Manual (Admin)')
            ->assertSee('name="ao_user_id"', false);

        $storeResponse = $this->actingAs($this->adminKredit)->post(route('customer-visits.manual.store'), [
            'ao_user_id' => $this->aoUser->id,
            'visit_date' => '2026-12-20 10:30:00',
            'customer_id' => $this->customer->id,
            'address' => 'Jl. Mojopahit No. 10, Mojokerto',
            'latitude' => -7.472613,
            'longitude' => 112.434084,
            'kolektibilitas' => '1',
            'ketemu_dengan' => 'Debitur',
            'hasil_penagihan' => 'bayar',
            'jumlah_bayar' => 500000,
        ]);

        $storeResponse->assertRedirect(route('customer-visits.index'));

        $visit = CustomerVisit::first();
        $this->assertNotNull($visit);
        $this->assertSame($this->aoUser->id, $visit->user_id);
        $this->assertSame($this->customer->id, $visit->customer_id);
        $this->assertEquals(-7.472613, (float) $visit->latitude);
        $this->assertEquals(112.434084, (float) $visit->longitude);
        $this->assertSame('2026-12-20 10:30:00', $visit->created_at->format('Y-m-d H:i:s'));
    }

    public function test_ao_and_non_admin_roles_cannot_access_manual_visit(): void
    {
        $aoIndex = $this->actingAs($this->aoUser)->get(route('customer-visits.index'));
        $aoIndex->assertOk()->assertDontSee('Tambah Kunjungan Manual');

        $this->actingAs($this->aoUser)->get(route('customer-visits.manual.create'))->assertForbidden();
        $this->actingAs($this->aoUser)->post(route('customer-visits.manual.store'), [
            'ao_user_id' => $this->aoUser->id,
            'customer_id' => $this->customer->id,
            'kolektibilitas' => '1',
            'ketemu_dengan' => 'Debitur',
        ])->assertForbidden();

        $this->actingAs($this->kabagUser)->get(route('customer-visits.manual.create'))->assertForbidden();
        $this->actingAs($this->kabagUser)->post(route('customer-visits.manual.store'), [
            'ao_user_id' => $this->aoUser->id,
            'customer_id' => $this->customer->id,
            'kolektibilitas' => '1',
            'ketemu_dengan' => 'Debitur',
        ])->assertForbidden();

        $this->assertSame(0, CustomerVisit::count());
    }
}
