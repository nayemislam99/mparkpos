<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItemLot;
use App\Models\User;
use App\Services\Inventory\LotStockEngine;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LotManagementAndFifoDeductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_stock_in_purchase_creates_product_lot(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_type' => 'ownstock',
            'branch_id' => $branch->id,
            'invoice_no' => 'LOT-TEST-001',
            'purchase_date' => '2026-11-20',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 15,
                    'purchase_price' => 200.00,
                    'selling_price' => 280.00,
                    'batch_no' => 'BATCH-A1',
                ],
            ],
        ]);

        $response->assertRedirect();

        $lot = ProductLot::where('company_id', $company->id)
            ->where('product_id', $product->id)
            ->where('branch_id', $branch->id)
            ->where('lot_number', 'BATCH-A1')
            ->first();

        $this->assertNotNull($lot);
        $this->assertEquals(15.0, (float) $lot->initial_quantity);
        $this->assertEquals(15.0, (float) $lot->current_quantity);
        $this->assertEquals(200.0, (float) $lot->cost_price);
        $this->assertEquals(280.0, (float) $lot->sale_price);
        $this->assertEquals('active', $lot->status);
    }

    public function test_multiple_lots_with_same_sale_price_are_grouped_as_one_item_in_pos(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        // Create a new product for this test
        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Test Energy Drink 250ml',
            'sku' => 'T-ED-001',
            'barcode' => '8909988776655',
            'sale_price' => 100.00,
            'cost_price' => 70.00,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $lotEngine = app(LotStockEngine::class);

        // 3 separate lots with the SAME sale price (100.00)
        // Lot 1: 10 pcs
        $lotEngine->recordStockIn($company, $branch->id, $product, 10.0, 65.0, 100.0, 'LOT-1', null, null, null, Carbon::parse('2026-11-01'));
        // Lot 2: 20 pcs
        $lotEngine->recordStockIn($company, $branch->id, $product, 20.0, 70.0, 100.0, 'LOT-2', null, null, null, Carbon::parse('2026-11-10'));
        // Lot 3: 15 pcs
        $lotEngine->recordStockIn($company, $branch->id, $product, 15.0, 72.0, 100.0, 'LOT-3', null, null, null, Carbon::parse('2026-11-15'));

        // Query POS products
        $res = $this->actingAs($admin)->getJson(route('pos.products', [
            'branch_id' => $branch->id,
            'q' => 'Test Energy Drink',
        ]));

        $res->assertOk();
        $data = $res->json('data');

        // Should return only 1 item grouped with combined stock = 45 (10 + 20 + 15)
        $this->assertCount(1, $data);
        $this->assertEquals('Test Energy Drink 250ml', $data[0]['name']);
        $this->assertEquals(100.0, (float) $data[0]['sale_price']);
        $this->assertEquals(45.0, (float) $data[0]['stock']);
    }

    public function test_multiple_lots_with_different_sale_prices_are_displayed_price_wise(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Premium Olive Oil 500ml',
            'sku' => 'OIL-500',
            'barcode' => '8901122334455',
            'sale_price' => 600.00,
            'cost_price' => 450.00,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $lotEngine = app(LotStockEngine::class);

        // Lot 1: 10 pcs @ sale price 550.00
        $lotEngine->recordStockIn($company, $branch->id, $product, 10.0, 420.0, 550.0, 'LOT-OLD-PRICE', null, null, null, Carbon::parse('2026-10-01'));
        // Lot 2: 25 pcs @ sale price 600.00
        $lotEngine->recordStockIn($company, $branch->id, $product, 25.0, 460.0, 600.0, 'LOT-NEW-PRICE', null, null, null, Carbon::parse('2026-11-01'));

        $res = $this->actingAs($admin)->getJson(route('pos.products', [
            'branch_id' => $branch->id,
            'q' => 'Olive Oil',
        ]));

        $res->assertOk();
        $data = $res->json('data');

        // Should show 2 separate price-tier entries
        $this->assertCount(2, $data);

        // Find tier 550
        $tier550 = collect($data)->firstWhere('sale_price', 550);
        $this->assertNotNull($tier550);
        $this->assertEquals(10.0, (float) $tier550['stock']);

        // Find tier 600
        $tier600 = collect($data)->firstWhere('sale_price', 600);
        $this->assertNotNull($tier600);
        $this->assertEquals(25.0, (float) $tier600['stock']);
    }

    public function test_fifo_deduction_depletes_oldest_lot_first(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Basmati Extra Long',
            'sku' => 'RICE-EXTRA',
            'barcode' => '8907766554433',
            'sale_price' => 200.00,
            'cost_price' => 150.00,
            'track_stock' => true,
            'is_active' => true,
        ]);

        // Branch stock total = 30
        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch->id, 'product_id' => $product->id],
            ['quantity' => 30.0]
        );

        $lotEngine = app(LotStockEngine::class);

        // Lot 1 (Oldest): 10 pcs, Cost 140, Date: 2026-10-01
        $lot1 = $lotEngine->recordStockIn($company, $branch->id, $product, 10.0, 140.0, 200.0, 'LOT-OLD-1', null, null, null, Carbon::parse('2026-10-01'));
        // Lot 2 (Newer): 20 pcs, Cost 155, Date: 2026-11-01
        $lot2 = $lotEngine->recordStockIn($company, $branch->id, $product, 20.0, 155.0, 200.0, 'LOT-NEW-2', null, null, null, Carbon::parse('2026-11-01'));

        // Customer buys 15 pcs via POS Checkout
        // Expected FIFO deduction:
        // - Lot 1 (10 pcs): completely exhausted (0 left)
        // - Lot 2 (20 pcs): 5 pcs deducted (15 left)
        $checkoutResponse = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 15,
                ],
            ],
            'payment' => [
                'amount' => 3000.00, // 15 * 200
                'method' => 'cash',
            ],
        ]);

        $checkoutResponse->assertCreated();

        $saleId = $checkoutResponse->json('data.sale.id');

        // Check Lot 1
        $lot1Fresh = $lot1->fresh();
        $this->assertEquals(0.0, (float) $lot1Fresh->current_quantity);
        $this->assertEquals('exhausted', $lot1Fresh->status);

        // Check Lot 2
        $lot2Fresh = $lot2->fresh();
        $this->assertEquals(15.0, (float) $lot2Fresh->current_quantity);
        $this->assertEquals('active', $lot2Fresh->status);

        // Check BranchStock: 30 - 15 = 15
        $branchStock = BranchStock::where('branch_id', $branch->id)->where('product_id', $product->id)->value('quantity');
        $this->assertEquals(15.0, (float) $branchStock);

        // Check sale_item_lots audit
        $itemLots = SaleItemLot::where('sale_id', $saleId)->orderBy('id', 'asc')->get();
        $this->assertCount(2, $itemLots);

        // First deduction was from Lot 1 (10 pcs @ cost 140)
        $this->assertEquals($lot1->id, $itemLots[0]->product_lot_id);
        $this->assertEquals(10.0, (float) $itemLots[0]->quantity);
        $this->assertEquals(140.0, (float) $itemLots[0]->cost_price);

        // Second deduction was from Lot 2 (5 pcs @ cost 155)
        $this->assertEquals($lot2->id, $itemLots[1]->product_lot_id);
        $this->assertEquals(5.0, (float) $itemLots[1]->quantity);
        $this->assertEquals(155.0, (float) $itemLots[1]->cost_price);
    }
}
