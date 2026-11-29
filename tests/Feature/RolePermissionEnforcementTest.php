<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $storeAdmin;
    protected User $cashier;
    protected Company $company;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';

        $this->company = Company::firstOrFail();
        $this->branch = $this->company->branches()->firstOrFail();
        $this->superAdmin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $this->storeAdmin = User::where('email', 'manager@mpos.local')->firstOrFail();
        $this->cashier = User::where('email', 'staff@mpos.local')->firstOrFail();
    }

    public function test_companies_menu_visibility_and_route_access(): void
    {
        // Super Admin sees Companies menu in dashboard
        $response = $this->actingAs($this->superAdmin)->get(route('dashboard.index'));
        $response->assertOk();
        $response->assertSee(route('companies.index'));

        // Store Admin does NOT see Companies menu in dashboard
        $response = $this->actingAs($this->storeAdmin)->get(route('dashboard.index'));
        $response->assertOk();
        $response->assertDontSee(route('companies.index'));

        // Cashier does NOT see Companies menu in dashboard
        $response = $this->actingAs($this->cashier)->get(route('dashboard.index'));
        $response->assertOk();
        $response->assertDontSee(route('companies.index'));

        // Store admin cannot access company DataTable
        $this->actingAs($this->storeAdmin)
            ->get(route('dt.handle', ['key' => 'companies']))
            ->assertForbidden();
    }

    public function test_store_owner_can_view_and_update_branch_info(): void
    {
        $response = $this->actingAs($this->storeAdmin)->get(route('branches.index'));
        $response->assertOk();
        $response->assertSee('All Branch');

        // Update branch details
        $updateResponse = $this->actingAs($this->storeAdmin)
            ->put(route('branches.update', $this->branch), [
                'name' => 'Updated Branch Name',
                'code' => 'BR-UP-99',
                'phone' => '+8801999999999',
                'branch_bin' => 'BIN-999888',
                'address' => 'Updated Store Address',
                'is_active' => 1,
            ]);

        $updateResponse->assertRedirect(route('branches.index'));
        $updateResponse->assertSessionHas('success');

        $this->branch->refresh();
        $this->assertSame('Updated Branch Name', $this->branch->name);
        $this->assertSame('BR-UP-99', $this->branch->code);
    }

    public function test_user_without_branch_update_permission_cannot_update_branch(): void
    {
        // Cashier does not have branches.update
        $response = $this->actingAs($this->cashier)
            ->put(route('branches.update', $this->branch), [
                'name' => 'Hacked Branch Name',
            ]);

        $response->assertForbidden();
    }

    public function test_user_without_branch_delete_permission_cannot_delete_branch(): void
    {
        $newBranch = Branch::create([
            'company_id' => $this->company->id,
            'name' => 'Sub Branch 2',
            'code' => 'SB-2',
            'is_head_office' => false,
            'is_active' => true,
        ]);

        // Cashier does not have branches.delete
        $response = $this->actingAs($this->cashier)
            ->delete(route('branches.destroy', $newBranch));

        $response->assertForbidden();

        // Store Admin has branches.delete, can delete non-head-office branch
        $deleteResponse = $this->actingAs($this->storeAdmin)
            ->delete(route('branches.destroy', $newBranch));

        $deleteResponse->assertRedirect(route('branches.index'));
        $this->assertSoftDeleted('branches', ['id' => $newBranch->id]);
    }

    public function test_product_edit_update_and_delete_permissions(): void
    {
        $product = Product::where('company_id', $this->company->id)->firstOrFail();

        // Store Admin has products.update and can view edit page
        $editPage = $this->actingAs($this->storeAdmin)->get(route('products.edit', $product));
        $editPage->assertOk();
        $editPage->assertSee('Edit product');

        // Store Admin can update product
        $updateResponse = $this->actingAs($this->storeAdmin)
            ->put(route('products.update', $product), [
                'name' => 'Updated Product Title',
                'cost_price' => 250.00,
                'sale_price' => 350.00,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
            ]);

        $updateResponse->assertRedirect(route('products.index'));
        $product->refresh();
        $this->assertSame('Updated Product Title', $product->name);

        // Cashier does NOT have products.update
        $this->actingAs($this->cashier)
            ->get(route('products.edit', $product))
            ->assertForbidden();

        $this->actingAs($this->cashier)
            ->put(route('products.update', $product), [
                'name' => 'Hacked Title',
                'cost_price' => 10,
                'sale_price' => 20,
            ])
            ->assertForbidden();

        // Cashier does NOT have products.delete
        $this->actingAs($this->cashier)
            ->delete(route('products.destroy', $product))
            ->assertForbidden();

        // Store Admin has products.delete
        $this->actingAs($this->storeAdmin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_customer_user_supplier_and_purchase_delete_permissions(): void
    {
        $customer = Customer::firstOrCreate(
            ['company_id' => $this->company->id, 'phone' => '01700000001'],
            ['name' => 'Test Customer', 'is_active' => true]
        );
        $supplier = Supplier::firstOrCreate(
            ['company_id' => $this->company->id, 'phone' => '01800000001'],
            ['code' => 'SUPP-TEST-001', 'name' => 'Test Supplier', 'company_name' => 'Supplier Co', 'supplier_type' => 'distributor', 'is_active' => true]
        );
        $userTarget = User::create([
            'company_id' => $this->company->id,
            'name' => 'Target User For Delete',
            'email' => 'target_delete@example.com',
            'password' => bcrypt('password'),
            'type' => 'cashier',
            'is_active' => true,
        ]);
        $purchase = Purchase::where('company_id', $this->company->id)->first()
            ?: Purchase::create([
                'company_id' => $this->company->id,
                'branch_id' => $this->branch->id,
                'supplier_id' => $supplier->id,
                'invoice_no' => 'PO-TEST-001',
                'purchase_date' => now(),
                'total_amount' => 1000,
                'paid_amount' => 1000,
                'due_amount' => 0,
                'payment_status' => 'paid',
                'created_by' => $this->storeAdmin->id,
            ]);

        // Cashier has no delete permissions
        $this->actingAs($this->cashier)->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->actingAs($this->cashier)->delete(route('suppliers.destroy', $supplier))->assertForbidden();
        $this->actingAs($this->cashier)->delete(route('users.destroy', $userTarget))->assertForbidden();
        $this->actingAs($this->cashier)->delete(route('purchases.destroy', $purchase))->assertForbidden();

        // Store Admin has customers.delete, suppliers.delete, users.delete, purchases.delete
        $this->actingAs($this->storeAdmin)->delete(route('customers.destroy', $customer))->assertRedirect();
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $this->actingAs($this->storeAdmin)->delete(route('suppliers.destroy', $supplier))->assertRedirect();
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $this->actingAs($this->storeAdmin)->delete(route('users.destroy', $userTarget))->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $userTarget->id]);

        $this->actingAs($this->storeAdmin)->delete(route('purchases.destroy', $purchase))->assertRedirect();
        $this->assertSoftDeleted('purchases', ['id' => $purchase->id]);
    }
}
