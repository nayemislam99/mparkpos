<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTenantIsolationAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company1;
    protected Company $company2;
    protected Branch $c1Branch1;
    protected Branch $c1Branch2;
    protected Branch $c2Branch1;
    protected User $superAdmin;
    protected User $companyOwner;
    protected User $branchUser1;
    protected User $branchUser2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';

        // Set up Company 1 with two branches
        $this->company1 = Company::firstOrFail();
        $this->c1Branch1 = Branch::where('company_id', $this->company1->id)->firstOrFail();

        $this->c1Branch2 = Branch::create([
            'company_id' => $this->company1->id,
            'name' => 'Uttara Branch',
            'code' => 'C1-UTT',
            'is_head_office' => false,
            'is_active' => true,
        ]);

        // Set up Company 2 with its own branch
        $this->company2 = Company::create([
            'name' => 'Apex Retail Ltd',
            'trade_name' => 'Apex Store',
            'bin' => '9988776655-0001',
            'is_active' => true,
        ]);

        $this->c2Branch1 = Branch::create([
            'company_id' => $this->company2->id,
            'name' => 'Apex Main Branch',
            'code' => 'APX-01',
            'is_head_office' => true,
            'is_active' => true,
        ]);

        // Super Admin (can access all companies and all branches)
        $this->superAdmin = User::where('email', 'admin@mpos.local')->firstOrFail();

        // Company 1 Owner (store_admin)
        $this->companyOwner = User::where('email', 'manager@mpos.local')->firstOrFail();

        // Company 1 Branch 1 User (cashier)
        $this->branchUser1 = User::where('email', 'staff@mpos.local')->firstOrFail();
        $this->branchUser1->update(['branch_id' => $this->c1Branch1->id]);

        // Company 1 Branch 2 User
        $this->branchUser2 = User::create([
            'company_id' => $this->company1->id,
            'branch_id' => $this->c1Branch2->id,
            'name' => 'Uttara Cashier',
            'email' => 'uttara.staff@mpos.local',
            'password' => Hash::make('password123'),
            'type' => 'cashier',
            'is_active' => true,
        ]);
    }

    public function test_super_admin_can_access_all_companies_and_branches(): void
    {
        // 1. Super Admin can switch active company
        $response = $this->actingAs($this->superAdmin)
            ->get(route('tenants.switch', $this->company2->id));

        $response->assertRedirect();
        $this->assertEquals($this->company2->id, session('active_company_id'));

        // 2. Super Admin can view Dashboard of Company 2
        $this->actingAs($this->superAdmin)
            ->get(route('dashboard.index', ['company_id' => $this->company2->id]))
            ->assertOk()
            ->assertSee('Apex Store');

        // 3. Super Admin sees all branches in POS context
        $posContext = $this->actingAs($this->superAdmin)
            ->getJson(route('pos.context', ['company_id' => $this->company2->id]))
            ->assertOk();

        $this->assertEquals($this->company2->id, $posContext->json('company.id'));
        $this->assertNotEmpty($posContext->json('companies')); // Super admin gets full company switcher list
    }

    public function test_company_owner_can_only_access_their_own_company(): void
    {
        // 1. Company Owner accessing their own company succeeds
        $this->actingAs($this->companyOwner)
            ->get(route('dashboard.index'))
            ->assertOk();

        // 2. Company Owner attempting to access Company 2 is strictly blocked
        $response = $this->actingAs($this->companyOwner)
            ->get(route('dashboard.index', ['company_id' => $this->company2->id]));

        $response->assertSessionHasErrors(['company_id']);

        // 3. Company Owner attempting to switch tenant via URL is forbidden
        $this->actingAs($this->companyOwner)
            ->get(route('tenants.switch', $this->company2->id))
            ->assertForbidden();
    }

    public function test_company_owner_can_access_and_manage_all_branches_of_their_company(): void
    {
        // 1. Company Owner POS context contains both branches of Company 1
        $posContext = $this->actingAs($this->companyOwner)
            ->getJson(route('pos.context'))
            ->assertOk();

        $branchIds = collect($posContext->json('branches'))->pluck('id')->all();
        $this->assertContains($this->c1Branch1->id, $branchIds);
        $this->assertContains($this->c1Branch2->id, $branchIds);

        // 2. Company Owner can select and view Dashboard for either branch or All Branches
        $this->actingAs($this->companyOwner)
            ->get(route('dashboard.index', ['branch_id' => $this->c1Branch2->id]))
            ->assertOk();

        $this->actingAs($this->companyOwner)
            ->get(route('dashboard.index', ['branch_id' => '']))
            ->assertOk();
    }

    public function test_company_user_is_strictly_restricted_to_their_assigned_branch(): void
    {
        // 1. Branch User 1 POS context contains ONLY Branch 1, not Branch 2
        $posContext = $this->actingAs($this->branchUser1)
            ->getJson(route('pos.context'))
            ->assertOk();

        $branches = $posContext->json('branches');
        $this->assertCount(1, $branches);
        $this->assertEquals($this->c1Branch1->id, $branches[0]['id']);
        $this->assertEquals($this->c1Branch1->id, $posContext->json('branch_id'));

        // 2. Branch User 1 requesting Branch 2 in POS context is forbidden / rejected
        $posContextAttempt = $this->actingAs($this->branchUser1)
            ->getJson(route('pos.context', ['branch_id' => $this->c1Branch2->id]));

        $posContextAttempt->assertJsonValidationErrors(['branch_id']);

        // 3. Branch User 1 requesting stock of Branch 2 in products query is rejected
        $productQuery = $this->actingAs($this->branchUser1)
            ->getJson(route('pos.products', ['branch_id' => $this->c1Branch2->id]));

        $productQuery->assertJsonValidationErrors(['branch_id']);
    }

    public function test_company_user_cannot_access_customers_or_suppliers_of_another_branch(): void
    {
        // Create customer in Branch 1
        $customerB1 = Customer::create([
            'company_id' => $this->company1->id,
            'branch_id' => $this->c1Branch1->id,
            'name' => 'Branch 1 Customer',
            'phone' => '01799881122',
            'is_active' => true,
        ]);

        // Create customer in Branch 2
        $customerB2 = Customer::create([
            'company_id' => $this->company1->id,
            'branch_id' => $this->c1Branch2->id,
            'name' => 'Branch 2 Customer',
            'phone' => '01799881133',
            'is_active' => true,
        ]);

        // Branch User 1 can view Branch 1 customer
        $this->actingAs($this->branchUser1)
            ->getJson(route('customers.show', $customerB1))
            ->assertOk();

        // Branch User 1 CANNOT view or edit Branch 2 customer
        $this->actingAs($this->branchUser1)
            ->getJson(route('customers.show', $customerB2))
            ->assertForbidden();

        // Create supplier in Branch 2
        $supplierB2 = Supplier::create([
            'company_id' => $this->company1->id,
            'branch_id' => $this->c1Branch2->id,
            'name' => 'Branch 2 Supplier',
            'code' => 'SUP-B2-01',
            'phone' => '01900000002',
            'supplier_type' => 'wholesaler',
            'opening_balance' => 0,
            'opening_balance_type' => 'due',
            'is_active' => true,
        ]);

        // Branch User 1 CANNOT edit or pay due for Branch 2 supplier
        $this->actingAs($this->branchUser1)
            ->get(route('suppliers.show', $supplierB2))
            ->assertForbidden();
    }

    public function test_branch_user_dashboard_is_locked_to_assigned_branch(): void
    {
        $response = $this->actingAs($this->branchUser1)
            ->get(route('dashboard.index', ['branch_id' => $this->c1Branch2->id]))
            ->assertOk();

        $content = $response->getContent();
        // The branch selector is disabled for branch users and contains only their branch
        $this->assertStringContainsString('disabled', $content);
        $this->assertStringNotContainsString('All Branches', $content);
    }

    public function test_super_admin_can_revoke_and_grant_menu_permissions_for_company_owner(): void
    {
        // 1. Initially, Company Owner has suppliers.view and can view suppliers
        $this->actingAs($this->companyOwner)
            ->get(route('suppliers.index'))
            ->assertOk();

        // 2. Super Admin customizes Company 1 store_admin permissions, removing suppliers.view
        $ownerPermsWithoutSuppliers = array_values(array_diff(
            config('access.roles.store_admin.permissions'),
            ['suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'suppliers.pay']
        ));

        $this->actingAs($this->superAdmin)
            ->post(route('branch-roles.update'), [
                'company_id' => $this->company1->id,
                'role' => 'store_admin',
                'permissions' => $ownerPermsWithoutSuppliers,
            ])
            ->assertRedirect();

        // 3. Now, Company Owner is forbidden from accessing suppliers.index
        $this->actingAs($this->companyOwner)
            ->get(route('suppliers.index'))
            ->assertForbidden();

        // 4. Super Admin restores suppliers.view
        $ownerPermsRestored = array_merge($ownerPermsWithoutSuppliers, ['suppliers.view']);
        $this->actingAs($this->superAdmin)
            ->post(route('branch-roles.update'), [
                'company_id' => $this->company1->id,
                'role' => 'store_admin',
                'permissions' => $ownerPermsRestored,
            ])
            ->assertRedirect();

        // 5. Company Owner can access suppliers again
        $this->actingAs($this->companyOwner)
            ->get(route('suppliers.index'))
            ->assertOk();
    }

    public function test_company_owner_cannot_modify_store_admin_permissions(): void
    {
        // Company Owner trying to edit store_admin role is strictly forbidden
        $this->actingAs($this->companyOwner)
            ->post(route('branch-roles.update'), [
                'role' => 'store_admin',
                'permissions' => ['*'],
            ])
            ->assertForbidden();

        $this->actingAs($this->companyOwner)
            ->getJson(url('/dashboard/branch-roles/permissions/store_admin'))
            ->assertForbidden();
    }

    public function test_company_owner_can_only_grant_permissions_they_possess_to_subordinate_roles(): void
    {
        // Super Admin revokes reports.view from Company 1 store_admin
        $storeAdminPerms = array_values(array_diff(
            config('access.roles.store_admin.permissions'),
            ['reports.view', 'reports.export']
        ));

        $this->actingAs($this->superAdmin)
            ->post(route('branch-roles.update'), [
                'company_id' => $this->company1->id,
                'role' => 'store_admin',
                'permissions' => $storeAdminPerms,
            ]);

        // Company Owner tries to grant reports.view and sales.view to cashier role
        $this->actingAs($this->companyOwner)
            ->post(route('branch-roles.update'), [
                'role' => 'cashier',
                'permissions' => ['dashboard.view', 'sales.view', 'reports.view'],
            ]);

        // Verify that reports.view was filtered out because store_admin does not have it
        $savedRole = \App\Models\CompanyRolePermission::where('company_id', $this->company1->id)
            ->where('role', 'cashier')
            ->first();

        $this->assertNotNull($savedRole);
        $this->assertContains('sales.view', $savedRole->permissions);
        $this->assertNotContains('reports.view', $savedRole->permissions);
    }

    public function test_company_custom_role_can_be_assigned_to_user_and_permissions_are_enforced(): void
    {
        // 1. Company Owner creates custom role 'cash_collector'
        $this->actingAs($this->companyOwner)
            ->post(route('branch-roles.role.store'), [
                'role_name' => 'Cash Collector',
            ]);

        // 2. Company Owner configures permissions for 'cash_collector'
        $this->actingAs($this->companyOwner)
            ->post(route('branch-roles.update'), [
                'role' => 'cash_collector',
                'permissions' => ['dashboard.view', 'customers.view', 'sales.collect_payment'],
            ]);

        // 3. Company Owner creates a user with the custom role
        $this->actingAs($this->companyOwner)
            ->post(route('users.store'), [
                'name' => 'Custom Role User',
                'email' => 'collector@mpos.local',
                'type' => 'cash_collector',
                'branch_id' => $this->c1Branch1->id,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'is_active' => true,
            ])
            ->assertRedirect(route('users.index'));

        $collector = User::where('email', 'collector@mpos.local')->firstOrFail();
        $this->assertEquals('cash_collector', $collector->type);

        // 4. Custom user can view dashboard & customers, but CANNOT view products or suppliers
        $this->actingAs($collector)
            ->get(route('dashboard.index'))
            ->assertOk();

        $this->actingAs($collector)
            ->get(route('customers.index'))
            ->assertOk();

        $this->actingAs($collector)
            ->get(route('suppliers.index'))
            ->assertForbidden();

        $this->actingAs($collector)
            ->get(route('products.index'))
            ->assertForbidden();
    }

    public function test_branch_user_datatable_is_strictly_scoped_to_assigned_branch(): void
    {
        // 1. Cashier does not have users.view permission -> strictly forbidden (403)
        $this->actingAs($this->branchUser1)
            ->getJson(route('dt.handle', 'users'))
            ->assertForbidden();

        // 2. Create Branch Manager in Branch 1 who has users.view permission
        $branchManager = User::create([
            'company_id' => $this->company1->id,
            'branch_id' => $this->c1Branch1->id,
            'name' => 'Branch 1 Manager',
            'email' => 'b1.manager@mpos.local',
            'password' => Hash::make('password123'),
            'type' => 'manager',
            'is_active' => true,
        ]);

        // Branch Manager requests users DataTable -> 200 OK
        $response = $this->actingAs($branchManager)
            ->getJson(route('dt.handle', 'users'))
            ->assertOk();

        $data = $response->json('data') ?? [];
        $this->assertNotEmpty($data);

        // Verify that every returned user belongs strictly to Branch 1
        foreach ($data as $item) {
            $userModel = User::find($item['id']);
            if ($userModel && $userModel->branch_id !== null) {
                $this->assertEquals($this->c1Branch1->id, $userModel->branch_id);
            }
        }

        // 3. Cashier has customers.view permission -> requests customers DataTable
        $custResponse = $this->actingAs($this->branchUser1)
            ->getJson(route('dt.handle', 'customers'))
            ->assertOk();

        $customersData = $custResponse->json('data') ?? [];
        foreach ($customersData as $item) {
            $customerModel = Customer::find($item['id']);
            if ($customerModel && $customerModel->branch_id !== null) {
                $this->assertEquals($this->c1Branch1->id, $customerModel->branch_id);
            }
        }
    }
}
