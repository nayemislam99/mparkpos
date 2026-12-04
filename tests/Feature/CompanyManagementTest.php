<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $storeAdmin;
    protected User $cashier;
    protected Company $company1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';

        $this->company1 = Company::firstOrFail();
        $this->superAdmin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $this->storeAdmin = User::where('email', 'manager@mpos.local')->firstOrFail();
        $this->cashier = User::where('email', 'staff@mpos.local')->firstOrFail();
    }

    public function test_non_super_admin_cannot_access_company_management(): void
    {
        // 1. Store Admin cannot view companies index
        $this->actingAs($this->storeAdmin)
            ->get(route('companies.index'))
            ->assertForbidden();

        // 2. Cashier cannot view companies index
        $this->actingAs($this->cashier)
            ->get(route('companies.index'))
            ->assertForbidden();

        // 3. Non-super admin cannot access company create page
        $this->actingAs($this->storeAdmin)
            ->get(route('companies.create'))
            ->assertForbidden();

        // 4. Non-super admin cannot store a company
        $this->actingAs($this->storeAdmin)
            ->post(route('companies.store'), [
                'name' => 'Unauthorized Retail',
                'bin' => '1234567890-1234',
                'subscription_plan' => 'Standard',
                'subscription_status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_view_companies_index_with_statistics(): void
    {
        // Create a second company so both "Dashboard" and "Work Here" are rendered
        Company::create([
            'name' => 'Second Store Ltd',
            'trade_name' => 'Second Store',
            'bin' => '9900112233-4455',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('companies.index'))
            ->assertOk();

        $response->assertSee('Company &amp; Store Management', false);
        $response->assertSee('Total Stores');
        $response->assertSee('Total Branches');
        $response->assertSee('dt-companies');

        // Test unified Yajra DataTable endpoint
        $dtResponse = $this->actingAs($this->superAdmin)
            ->getJson(route('dt.handle', 'companies'))
            ->assertOk();

        $dtResponse->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);
        $this->assertArrayHasKey('days_left_display', $dtResponse->json('data')[0]);
        $this->assertArrayHasKey('plan_display', $dtResponse->json('data')[0]);
        $this->assertStringContainsString('Work Here', json_encode($dtResponse->json('data')));
        $this->assertStringContainsString('Second Store', json_encode($dtResponse->json('data')));
    }

    public function test_super_admin_can_create_company_with_head_office_and_store_owner(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('companies.store'), [
                'name' => 'Beximco Mega Store',
                'trade_name' => 'Beximco Retail',
                'bin' => '8899001122-3344',
                'tin' => '112233445566',
                'business_type' => 'trading',
                'email' => 'contact@beximco-pos.local',
                'phone' => '01711223344',
                'address' => 'Gulshan 2, Dhaka',
                'subscription_plan' => 'Enterprise',
                'subscription_status' => 'active',
                'subscription_starts_at' => '2026-01-01',
                'subscription_ends_at' => '2027-01-01',
                'max_branches' => 10,
                'max_users' => 50,
                'is_active' => '1',
                'create_head_office' => '1',
                'head_office_name' => 'Beximco Gulshan Head Office',
                'create_owner' => '1',
                'owner_name' => 'Beximco Super Owner',
                'owner_email' => 'owner@beximco-pos.local',
                'owner_password' => 'secret123',
            ]);

        $response->assertRedirect(route('companies.index'));

        // Verify company created
        $createdCompany = Company::where('bin', '8899001122-3344')->first();
        $this->assertNotNull($createdCompany);
        $this->assertEquals('Beximco Mega Store', $createdCompany->name);
        $this->assertEquals('Beximco Retail', $createdCompany->trade_name);
        $this->assertEquals('Enterprise', $createdCompany->subscription_plan);
        $this->assertEquals(10, $createdCompany->max_branches);
        $this->assertEquals(50, $createdCompany->max_users);
        $this->assertTrue($createdCompany->is_active);

        // Verify default Head Office branch created
        $headOffice = Branch::where('company_id', $createdCompany->id)->where('is_head_office', true)->first();
        $this->assertNotNull($headOffice);
        $this->assertEquals('Beximco Gulshan Head Office', $headOffice->name);

        // Verify initial Store Admin user created
        $owner = User::where('email', 'owner@beximco-pos.local')->first();
        $this->assertNotNull($owner);
        $this->assertEquals('store_admin', $owner->type);
        $this->assertEquals($createdCompany->id, $owner->company_id);
        $this->assertEquals($headOffice->id, $owner->branch_id);
    }

    public function test_super_admin_can_edit_company_and_update_subscription(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('companies.edit', $this->company1))
            ->assertOk();

        $response->assertSee($this->company1->name);

        $updateResponse = $this->actingAs($this->superAdmin)
            ->put(route('companies.update', $this->company1), [
                'name' => 'Updated Company Name',
                'trade_name' => 'Updated Trade Name',
                'bin' => $this->company1->bin,
                'subscription_plan' => 'Premium',
                'subscription_status' => 'active',
                'subscription_starts_at' => '2026-06-01',
                'subscription_ends_at' => '2027-06-01',
                'max_branches' => 15,
                'max_users' => 30,
                'is_active' => '1',
            ]);

        $updateResponse->assertRedirect(route('companies.index'));

        $this->company1->refresh();
        $this->assertEquals('Updated Company Name', $this->company1->name);
        $this->assertEquals('Premium', $this->company1->subscription_plan);
        $this->assertEquals(15, $this->company1->max_branches);
    }

    public function test_super_admin_can_toggle_company_status(): void
    {
        $initialStatus = $this->company1->is_active;

        // 1. Test redirect toggle
        $this->actingAs($this->superAdmin)
            ->post(route('companies.toggle', $this->company1))
            ->assertRedirect();

        $this->company1->refresh();
        $this->assertEquals(! $initialStatus, $this->company1->is_active);

        // 2. Test AJAX toggle
        $ajaxResponse = $this->actingAs($this->superAdmin)
            ->postJson(route('companies.toggle', $this->company1));

        $ajaxResponse->assertOk()
            ->assertJson(['success' => true, 'is_active' => $initialStatus]);

        $this->company1->refresh();
        $this->assertEquals($initialStatus, $this->company1->is_active);
    }

    public function test_super_admin_can_switch_active_company_via_route(): void
    {
        $newCompany = Company::create([
            'name' => 'Apex Footwear Ltd',
            'trade_name' => 'Apex Store',
            'bin' => '7788990011-2233',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('tenants.switch', $newCompany->id));

        $response->assertRedirect(route('dashboard.index'));
        $this->assertEquals($newCompany->id, session('active_company_id'));
    }

    public function test_super_admin_can_reset_tenant_context(): void
    {
        session(['active_company_id' => $this->company1->id]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('tenants.reset'));

        $response->assertRedirect(route('dashboard.index'));
        $this->assertNull(session('active_company_id'));
    }

    public function test_sidebar_displays_simplified_tenant_item_without_modal(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('dashboard.index'))
            ->assertOk();

        // In Master View by default: No bulky card, no modal
        $response->assertDontSee('switchTenantModal');
        $response->assertDontSee('sidebar-tenant-card-wrapper');

        // Now switch into company1: shows simplified 1-line active item with exit button
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $this->company1->id])
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('sidebar-tenant-bottom')
            ->assertSee($this->company1->trade_name ?: $this->company1->name)
            ->assertSee('Exit')
            ->assertDontSee('switchTenantModal');
    }
}
