<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\StockDamage;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryOperationsAndLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_inventory_stock_list_renders_batch_wise_stock(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        // Create a test lot
        ProductLot::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'lot_number' => 'LOT-TEST-BATCH-99',
            'cost_price' => 150.00,
            'sale_price' => 220.00,
            'initial_quantity' => 40.00,
            'current_quantity' => 25.00,
            'expiry_date' => Carbon::now()->addDays(20),
            'received_date' => Carbon::now()->subDays(5),
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('inventory.stock-list'));

        $response->assertOk();
        $response->assertSee('LOT-TEST-BATCH-99');
        $response->assertSee('25.00');
        $response->assertSee('40.00');
        $response->assertSee('Total Batches');
        $response->assertSee('Total Valuation');
    }

    public function test_inventory_product_ledger_shows_movements_and_balances(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        // Record stock movements
        DB::table('stock_movements')->insert([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'sale_id' => null,
            'created_by' => $admin->id,
            'movement_type' => 'purchase',
            'quantity_delta' => 50.00,
            'balance_after' => 50.00,
            'note' => 'Purchase #PO-1001',
            'created_at' => now()->subHours(2),
        ]);

        DB::table('stock_movements')->insert([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'sale_id' => null,
            'created_by' => $admin->id,
            'movement_type' => 'sale',
            'quantity_delta' => -10.00,
            'balance_after' => 40.00,
            'note' => 'INV-2026-0001',
            'created_at' => now()->subHour(1),
        ]);

        $response = $this->actingAs($admin)->get(route('inventory.product-ledger', ['product_id' => $product->id]));

        $response->assertOk();
        $response->assertSee('Purchase In');
        $response->assertSee('POS Sale');
        $response->assertSee('Total Inflow');
        $response->assertSee('Total Outflow');
        $response->assertSee('Purchase #PO-1001');
    }

    public function test_stock_adjustment_addition_and_subtraction(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch->id, 'product_id' => $product->id],
            ['quantity' => 20]
        );

        // 1. Addition
        $resAdd = $this->actingAs($admin)->post(route('inventory.adjustments.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'type' => 'addition',
            'quantity' => 5.0,
            'reason' => 'Found Stock in Backroom',
            'note' => 'Physical recount',
        ]);

        $resAdd->assertRedirect();
        $this->assertDatabaseHas('stock_adjustments', [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'type' => 'addition',
            'quantity' => 5.0,
        ]);

        $stock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->first();
        $this->assertEquals(25.0, (float) $stock->quantity);

        // 2. Subtraction
        $resSub = $this->actingAs($admin)->post(route('inventory.adjustments.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'type' => 'subtraction',
            'quantity' => 3.0,
            'reason' => 'Count Mismatch',
            'note' => 'Correction',
        ]);

        $resSub->assertRedirect();
        $stock->refresh();
        $this->assertEquals(22.0, (float) $stock->quantity);

        $this->assertDatabaseHas('stock_movements', [
            'company_id' => $company->id,
            'movement_type' => 'adjustment_sub',
            'quantity_delta' => -3.0,
        ]);
    }

    public function test_stock_transfer_between_branches(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branches = Branch::where('company_id', $company->id)->get();

        if ($branches->count() < 2) {
            $branch2 = Branch::create([
                'company_id' => $company->id,
                'name' => 'Second Branch',
                'code' => 'BR-02',
                'is_active' => true,
            ]);
        } else {
            $branch2 = $branches[1];
        }
        $branch1 = $branches[0];
        $product = Product::where('company_id', $company->id)->firstOrFail();

        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch1->id, 'product_id' => $product->id],
            ['quantity' => 30]
        );
        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch2->id, 'product_id' => $product->id],
            ['quantity' => 5]
        );

        $response = $this->actingAs($admin)->post(route('inventory.transfers.store'), [
            'from_branch_id' => $branch1->id,
            'to_branch_id' => $branch2->id,
            'product_id' => $product->id,
            'quantity' => 10.0,
            'transfer_date' => '2026-11-28',
            'note' => 'Store restocking',
        ]);

        $response->assertRedirect();

        $stock1 = BranchStock::where('branch_id', $branch1->id)->where('product_id', $product->id)->first();
        $stock2 = BranchStock::where('branch_id', $branch2->id)->where('product_id', $product->id)->first();

        $this->assertEquals(20.0, (float) $stock1->quantity);
        $this->assertEquals(15.0, (float) $stock2->quantity);

        $this->assertDatabaseHas('stock_transfers', [
            'company_id' => $company->id,
            'from_branch_id' => $branch1->id,
            'to_branch_id' => $branch2->id,
            'quantity' => 10.0,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $branch1->id,
            'movement_type' => 'transfer_out',
            'quantity_delta' => -10.0,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $branch2->id,
            'movement_type' => 'transfer_in',
            'quantity_delta' => 10.0,
        ]);
    }

    public function test_stock_damage_recording(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch->id, 'product_id' => $product->id],
            ['quantity' => 20]
        );

        $response = $this->actingAs($admin)->post(route('inventory.damages.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'quantity' => 2.0,
            'loss_value' => 300.00,
            'reason' => 'Damaged / Broken',
            'damage_date' => '2026-11-28',
            'note' => 'Dropped in transit',
        ]);

        $response->assertRedirect();

        $stock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->first();
        $this->assertEquals(18.0, (float) $stock->quantity);

        $this->assertDatabaseHas('stock_damages', [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'quantity' => 2.0,
            'loss_value' => 300.00,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'company_id' => $company->id,
            'movement_type' => 'damage',
            'quantity_delta' => -2.0,
        ]);
    }

    public function test_returns_customer_and_supplier(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();
        $supplier = Supplier::create([
            'company_id' => $company->id,
            'name' => 'Return Supplier Co',
            'code' => 'SUPP-RET-01',
            'is_active' => true,
        ]);

        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch->id, 'product_id' => $product->id],
            ['quantity' => 10]
        );

        // 1. Customer Return -> Increments stock
        $resCust = $this->actingAs($admin)->post(route('inventory.returns.customer.store'), [
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'quantity' => 2.0,
            'refund_amount' => 500.00,
            'return_reason' => 'Defective packaging',
            'return_date' => '2026-11-28',
        ]);

        $resCust->assertRedirect();
        $stock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->first();
        $this->assertEquals(12.0, (float) $stock->quantity);

        $this->assertDatabaseHas('sales_returns', [
            'company_id' => $company->id,
            'quantity' => 2.0,
            'refund_amount' => 500.00,
        ]);

        // 2. Supplier Return -> Decrements stock
        $resSupp = $this->actingAs($admin)->post(route('inventory.returns.supplier.store'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'quantity' => 3.0,
            'total_amount' => 600.00,
            'refunded_amount' => 600.00,
            'return_date' => '2026-11-28',
            'note' => 'Returned expired items to vendor',
        ]);

        $resSupp->assertRedirect();
        $stock->refresh();
        $this->assertEquals(9.0, (float) $stock->quantity);

        $this->assertDatabaseHas('purchase_returns', [
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'total_amount' => 600.00,
        ]);
    }

    public function test_product_lots_api_returns_json(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        ProductLot::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'lot_number' => 'LOT-API-101',
            'cost_price' => 100.00,
            'sale_price' => 150.00,
            'initial_quantity' => 20.00,
            'current_quantity' => 15.00,
            'expiry_date' => '2027-01-01',
            'received_date' => '2026-11-20',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->getJson(route('inventory.api.product-lots', [
            'product_id' => $product->id,
            'branch_id' => $branch->id,
        ]));

        $response->assertOk();
        $response->assertJsonPath('status', 'success');
        $this->assertTrue(collect($response->json('lots'))->contains('lot_number', 'LOT-API-101'));
        $target = collect($response->json('lots'))->firstWhere('lot_number', 'LOT-API-101');
        $this->assertEquals(15.0, $target['current_quantity']);
    }
}
