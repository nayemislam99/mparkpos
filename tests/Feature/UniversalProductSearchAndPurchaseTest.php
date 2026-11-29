<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversalProductSearchAndPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_universal_search_engine_finds_products_by_name_barcode_and_sku(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();

        // 1. Search by product name
        $response = $this->actingAs($admin)->getJson(route('products.search-engine', ['q' => 'Basmati']));
        $response->assertOk();
        $response->assertJsonPath('success', true);
        $this->assertGreaterThan(0, $response->json('count'));
        $this->assertStringContainsString('Basmati', $response->json('data.0.name'));

        // 2. Search by Barcode
        $responseBarcode = $this->actingAs($admin)->getJson(route('products.search-engine', ['q' => '8901000000011']));
        $responseBarcode->assertOk();
        $this->assertEquals('8901000000011', $responseBarcode->json('data.0.barcode'));

        // 3. Search by SKU
        $responseSku = $this->actingAs($admin)->getJson(route('products.search-engine', ['q' => 'GRC-1001']));
        $responseSku->assertOk();
        $this->assertEquals('GRC-1001', $responseSku->json('data.0.sku'));

        // 4. Exact search for barcode scanner
        $responseExact = $this->actingAs($admin)->getJson(route('products.search-engine', [
            'q' => '8901000000011',
            'exact' => 1,
        ]));
        $responseExact->assertOk();
        $this->assertCount(1, $responseExact->json('data'));
    }

    public function test_universal_search_engine_returns_branch_specific_stock(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch1 = Branch::where('company_id', $company->id)->firstOrFail();
        $branch2 = Branch::create([
            'company_id' => $company->id,
            'name' => 'Godown 2',
            'code' => 'GDW2',
            'is_head_office' => false,
            'is_active' => true,
        ]);

        $product = Product::where('company_id', $company->id)->firstOrFail();

        // Set stock in branch 2
        BranchStock::updateOrCreate(
            ['company_id' => $company->id, 'branch_id' => $branch2->id, 'product_id' => $product->id],
            ['quantity' => 75.000]
        );

        $res = $this->actingAs($admin)->getJson(route('products.search-engine', [
            'q' => $product->barcode,
            'branch_id' => $branch2->id,
        ]));

        $res->assertOk();
        $this->assertEquals(75.0, (float) $res->json('data.0.stock'));
    }

    public function test_user_can_view_purchase_create_page(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('purchases.create'));
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('Stock In / Purchase', $content);
        $this->assertStringContainsString('General Purchase', $content);
        $this->assertStringContainsString('Own Stock', $content);
        $this->assertStringContainsString('Opening Stock', $content);
        $this->assertStringContainsString('Find products', $content);
        $this->assertStringContainsString('Use last stock-in price', $content);
        $this->assertStringContainsString('Stock Update Place', $content);
        $this->assertStringContainsString('Cart Item', $content);
        $this->assertStringContainsString('Cart Quantity', $content);
        $this->assertStringContainsString('Total Gross', $content);
    }

    public function test_supplier_balance_endpoint_returns_live_balance_details(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $company->id,
            'name' => 'Global Foods Ltd',
            'code' => 'SUP-9901',
            'phone' => '01888999000',
            'supplier_type' => 'distributor',
            'opening_balance' => 25000.00,
            'opening_balance_type' => 'due',
            'is_active' => true,
        ]);

        $res = $this->actingAs($admin)->getJson(route('suppliers.balance', $supplier));
        $res->assertOk();
        $res->assertJsonPath('success', true);
        $this->assertEquals(25000.0, (float) $res->json('data.calculated_balance'));
        $this->assertTrue($res->json('data.is_due'));
        $this->assertStringContainsString('25,000.00 (Due)', $res->json('data.formatted_balance'));
    }

    public function test_general_purchase_updates_branch_stock_and_supplier_ledger(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $company->id,
            'name' => 'Pran RFL Group',
            'code' => 'PRAN-001',
            'phone' => '01711002233',
            'opening_balance' => 10000.00,
            'opening_balance_type' => 'due',
            'is_active' => true,
        ]);

        $initialStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');

        $response = $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_type' => 'general',
            'supplier_id' => $supplier->id,
            'branch_id' => $branch->id,
            'invoice_no' => 'PUR-TEST-0001',
            'purchase_date' => now()->toDateString(),
            'discount_amount' => 100.00,
            'tax_amount' => 50.00,
            'shipping_cost' => 50.00,
            'paid_amount' => 2000.00,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 10,
                    'purchase_price' => 500.00,
                    'selling_price' => 650.00,
                ],
            ],
        ]);

        $response->assertRedirect();

        $purchase = Purchase::where('company_id', $company->id)
            ->where('invoice_no', 'PUR-TEST-0001')
            ->firstOrFail();

        $this->assertEquals('general', $purchase->purchase_type);
        $this->assertEquals($supplier->id, $purchase->supplier_id);
        $this->assertEquals(5000.00, (float) $purchase->subtotal);
        $this->assertEquals(5000.00, (float) $purchase->total_amount); // 5000 - 100 + 50 + 50 = 5000
        $this->assertEquals(2000.00, (float) $purchase->paid_amount);
        $this->assertEquals(3000.00, (float) $purchase->due_amount);
        $this->assertEquals(10000.00, (float) $purchase->previous_due);
        $this->assertEquals('partial', $purchase->payment_status);

        // Verify BranchStock was incremented by 10
        $newStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');
        $this->assertEquals($initialStock + 10, $newStock);

        // Verify SupplierPayment was recorded
        $payment = SupplierPayment::where('purchase_id', $purchase->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(2000.00, (float) $payment->amount);

        // Verify Supplier calculated balance:
        // Opening 10000 + Invoice 5000 - Instant paid 2000 = 13000
        $this->assertEquals(13000.00, (float) $supplier->fresh()->calculated_balance);
    }

    public function test_own_stock_purchase_increments_stock_without_supplier(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $initialStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');

        $response = $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_type' => 'ownstock',
            'branch_id' => $branch->id,
            'invoice_no' => 'OWN-STOCK-0001',
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 25,
                    'purchase_price' => 300.00,
                ],
            ],
        ]);

        $response->assertRedirect();

        $purchase = Purchase::where('company_id', $company->id)
            ->where('invoice_no', 'OWN-STOCK-0001')
            ->firstOrFail();

        $this->assertEquals('ownstock', $purchase->purchase_type);
        $this->assertNull($purchase->supplier_id);
        $this->assertEquals(7500.00, (float) $purchase->total_amount);

        // Stock incremented by 25
        $newStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');
        $this->assertEquals($initialStock + 25, $newStock);

        // No SupplierPayment was created
        $this->assertDatabaseMissing('supplier_payments', ['purchase_id' => $purchase->id]);
    }

    public function test_opening_stock_purchase_increments_stock_without_supplier(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $initialStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');

        $response = $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_type' => 'opening',
            'branch_id' => $branch->id,
            'invoice_no' => 'OPEN-STOCK-0001',
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 50,
                    'purchase_price' => 120.00,
                ],
            ],
        ]);

        $response->assertRedirect();

        $purchase = Purchase::where('company_id', $company->id)
            ->where('invoice_no', 'OPEN-STOCK-0001')
            ->firstOrFail();

        $this->assertEquals('opening', $purchase->purchase_type);
        $this->assertNull($purchase->supplier_id);

        $newStock = (float) BranchStock::where('company_id', $company->id)
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('quantity');
        $this->assertEquals($initialStock + 50, $newStock);
    }

    public function test_general_purchase_requires_supplier(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('purchases.store'), [
            'purchase_type' => 'general',
            'supplier_id' => null,
            'branch_id' => $branch->id,
            'invoice_no' => 'PUR-FAIL-001',
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'purchase_price' => 100.00],
            ],
        ]);

        $response->assertSessionHasErrors('supplier_id');
    }

    public function test_user_can_view_purchase_voucher_and_list(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $purchase = Purchase::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'supplier_id' => null,
            'created_by' => $admin->id,
            'invoice_no' => 'PUR-VIEW-001',
            'purchase_type' => 'ownstock',
            'purchase_date' => now()->toDateString(),
            'subtotal' => 1500.00,
            'total_amount' => 1500.00,
            'paid_amount' => 0.00,
            'due_amount' => 0.00,
            'payment_status' => 'paid',
            'status' => 'received',
        ]);

        $resIndex = $this->actingAs($admin)->get(route('purchases.index'));
        $resIndex->assertOk();
        $this->assertStringContainsString('PUR-VIEW-001', $resIndex->getContent());

        $resShow = $this->actingAs($admin)->get(route('purchases.show', $purchase));
        $resShow->assertOk();
        $this->assertStringContainsString('PUR-VIEW-001', $resShow->getContent());
        $this->assertStringContainsString('Own Stock', $resShow->getContent());
    }

    public function test_user_can_export_filtered_purchases_as_combined_pdf(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        Purchase::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'supplier_id' => null,
            'created_by' => $admin->id,
            'invoice_no' => 'PUR-PDF-001',
            'purchase_type' => 'opening',
            'purchase_date' => now()->toDateString(),
            'subtotal' => 2500.00,
            'total_amount' => 2500.00,
            'paid_amount' => 0.00,
            'due_amount' => 0.00,
            'payment_status' => 'paid',
            'status' => 'received',
        ]);

        $resPdf = $this->actingAs($admin)->get(route('purchases.export-pdf', [
            'type' => 'opening',
            'branch_id' => $branch->id,
        ]));

        $resPdf->assertOk();
        $this->assertEquals('application/pdf', $resPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('%PDF-', $resPdf->getContent());
    }
}
