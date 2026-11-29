<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductLot;
use App\Models\Sale;
use App\Models\SaleItemLot;
use App\Models\User;
use App\Services\Inventory\LotStockEngine;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosTerminalFlowAndScaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_pos_context_returns_categories_brands_and_advance_method(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();

        $res = $this->actingAs($admin)->getJson(route('pos.context'));
        $res->assertOk();

        $data = $res->json();
        $this->assertArrayHasKey('categories', $data);
        $this->assertArrayHasKey('brands', $data);
        $this->assertArrayHasKey('payment_methods', $data);

        $methods = collect($data['payment_methods'])->pluck('value')->all();
        $this->assertContains('cash', $methods);
        $this->assertContains('card', $methods);
        $this->assertContains('mobile_banking', $methods);
        $this->assertContains('advance', $methods);
    }

    public function test_pos_products_category_and_brand_filtering_on_backend(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        $catBeverages = ProductCategory::where('company_id', $company->id)->where('name', 'Beverages')->first();
        $catGrocery = ProductCategory::where('company_id', $company->id)->where('name', 'Grocery')->first();

        // 1. Filter by category
        if ($catBeverages) {
            $res = $this->actingAs($admin)->getJson(route('pos.products', [
                'branch_id' => $branch->id,
                'category_id' => $catBeverages->id,
            ]));
            $res->assertOk();
            $products = $res->json('data');
            $this->assertNotEmpty($products);
            foreach ($products as $p) {
                $this->assertEquals('Beverages', $p['category']);
            }
        }

        // 2. Filter by brand
        $res = $this->actingAs($admin)->getJson(route('pos.products', [
            'branch_id' => $branch->id,
            'brand' => 'Daily Farm',
        ]));
        $res->assertOk();
        $products = $res->json('data');
        $this->assertNotEmpty($products);
        foreach ($products as $p) {
            $this->assertEquals('Daily Farm', $p['brand']);
        }
    }

    public function test_pos_product_search_scale_exact_barcode_priority(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        // Target product
        $product = Product::where('company_id', $company->id)->where('sku', 'GRC-1002')->firstOrFail();

        $res = $this->actingAs($admin)->getJson(route('pos.products', [
            'branch_id' => $branch->id,
            'q' => $product->barcode,
        ]));
        $res->assertOk();
        $data = $res->json('data');

        $this->assertNotEmpty($data);
        $this->assertEquals($product->id, $data[0]['id']);
        $this->assertEquals($product->barcode, $data[0]['barcode']);
    }

    public function test_pos_customers_returns_advance_balance_and_calculated_due(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();

        // Nusrat has 1500 advance balance from demo seeder
        $nusrat = Customer::where('company_id', $company->id)->where('phone', '01700000001')->firstOrFail();
        $this->assertEquals(1500.0, (float) $nusrat->advance_balance);

        $res = $this->actingAs($admin)->getJson(route('pos.customers', ['q' => 'Nusrat']));
        $res->assertOk();
        $data = $res->json('data');
        $this->assertNotEmpty($data);

        $customerData = collect($data)->firstWhere('id', $nusrat->id);
        $this->assertNotNull($customerData);
        $this->assertEquals(1500.0, (float) $customerData['advance_balance']);
        $this->assertEquals(0.0, (float) $customerData['outstanding_due']);

        // Rahim has 1250 opening balance
        $rahim = Customer::where('company_id', $company->id)->where('phone', '01700000002')->firstOrFail();
        $res = $this->actingAs($admin)->getJson(route('pos.customers', ['q' => 'Rahim']));
        $res->assertOk();
        $data = $res->json('data');
        $rahimData = collect($data)->firstWhere('id', $rahim->id);
        $this->assertNotNull($rahimData);
        $this->assertEquals(1250.0, (float) $rahimData['outstanding_due']);
    }

    public function test_walk_in_customer_must_pay_in_full(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->where('track_stock', true)->firstOrFail();

        // Grand total = 1 * sale_price. Paid = 0. Walk-in customer.
        $res = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => null,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [],
        ]);

        $res->assertUnprocessable();
        $res->assertJsonValidationErrors(['payments']);
    }

    public function test_registered_customer_can_checkout_with_partial_payment_and_due(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $customer = Customer::where('company_id', $company->id)->where('phone', '01700000002')->firstOrFail();
        $product = Product::where('company_id', $company->id)->where('sku', 'GRC-1001')->firstOrFail();

        $initialDue = (float) $customer->fresh()->outstanding_due;
        $price = (float) $product->sale_price; // 180.00
        $paid = 100.00;
        $due = $price - $paid; // 80.00

        $res = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => $paid],
            ],
        ]);

        $res->assertCreated();
        $data = $res->json('data');

        $this->assertEquals($price, (float) $data['sale']['grand_total']);
        $this->assertEquals($paid, (float) $data['sale']['paid_total']);
        $this->assertEquals($due, (float) $data['sale']['due_total']);
        $this->assertEquals('partial', $data['sale']['payment_status']);

        // Customer outstanding due updated
        $updatedDue = (float) $customer->fresh()->outstanding_due;
        $this->assertEquals($initialDue + $due, $updatedDue);
    }

    public function test_registered_customer_can_checkout_using_advance_balance(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $customer = Customer::where('company_id', $company->id)->where('phone', '01700000001')->firstOrFail();
        $product = Product::where('company_id', $company->id)->where('sku', 'GRC-1003')->firstOrFail();

        $initialAdvance = (float) $customer->advance_balance; // 1500.00
        $price = (float) $product->sale_price; // 210.00

        $res = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [
                ['method' => 'advance', 'amount' => $price],
            ],
        ]);

        $res->assertCreated();
        $data = $res->json('data');

        $this->assertEquals($price, (float) $data['sale']['grand_total']);
        $this->assertEquals($price, (float) $data['sale']['paid_total']);
        $this->assertEquals(0.0, (float) $data['sale']['due_total']);
        $this->assertEquals('paid', $data['sale']['payment_status']);

        // Customer advance balance was deducted
        $this->assertEquals($initialAdvance - $price, (float) $customer->fresh()->advance_balance);
    }

    public function test_registered_customer_split_payment_with_advance_cash_and_due(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $customer = Customer::where('company_id', $company->id)->where('phone', '01700000003')->firstOrFail();
        $product = Product::where('company_id', $company->id)->where('sku', 'GRC-1002')->firstOrFail();

        $price = (float) $product->sale_price; // 520.00
        // Customer has 500 advance balance
        $advanceToUse = 200.00;
        $cashToUse = 150.00;
        $expectedDue = $price - $advanceToUse - $cashToUse; // 170.00

        $res = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [
                ['method' => 'advance', 'amount' => $advanceToUse],
                ['method' => 'cash', 'amount' => $cashToUse],
            ],
        ]);

        $res->assertCreated();
        $data = $res->json('data');

        $this->assertEquals($price, (float) $data['sale']['grand_total']);
        $this->assertEquals($advanceToUse + $cashToUse, (float) $data['sale']['paid_total']);
        $this->assertEquals($expectedDue, (float) $data['sale']['due_total']);
        $this->assertEquals('partial', $data['sale']['payment_status']);

        // Check advance deduction
        $this->assertEquals(300.0, (float) $customer->fresh()->advance_balance); // 500 - 200 = 300
    }

    public function test_customer_due_limit_enforced_when_exceeded(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();

        // Create a customer with a tight due limit of 200
        $customer = Customer::create([
            'company_id' => $company->id,
            'name' => 'Limit Test Customer',
            'phone' => '01999888777',
            'due_limit' => 200.00,
            'opening_balance' => 100.00,
            'advance_balance' => 0.00,
            'is_active' => true,
        ]);

        $product = Product::where('company_id', $company->id)->where('sku', 'GRC-1002')->firstOrFail();
        // Product price is 520. If user pays 300, due would be 220.
        // Current due = 100. Total would be 100 + 220 = 320 > 200!
        $res = $this->actingAs($admin)->postJson(route('pos.checkout'), [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => 300.00],
            ],
        ]);

        $res->assertUnprocessable();
        $res->assertJsonValidationErrors(['payments']);
        $this->assertStringContainsString('credit limit', $res->json('errors.payments.0'));
    }

    public function test_pos_terminal_view_renders_thermal_receipt_drawer_and_58mm_80mm_controls(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $res = $this->actingAs($admin)->get(route('pos.terminal'));
        $res->assertOk();

        $content = $res->getContent();
        // Check left-side thermal receipt drawer elements
        $this->assertStringContainsString('id="posReceiptDrawer"', $content);
        $this->assertStringContainsString('id="posReceiptBackdrop"', $content);
        $this->assertStringContainsString('id="posThermalReceipt"', $content);
        $this->assertStringContainsString('data-paper="58mm"', $content);
        $this->assertStringContainsString('data-paper="80mm"', $content);
        $this->assertStringContainsString('id="posAutoPrintCheck"', $content);
        $this->assertStringContainsString('id="thermalItems"', $content);
        $this->assertStringContainsString('id="thermalGrandTotal"', $content);
        $this->assertStringContainsString('id="thermalBarcodeText"', $content);
    }

    public function test_pos_context_returns_branch_contact_details_for_thermal_receipt(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $res = $this->actingAs($admin)->getJson(route('pos.context'));
        $res->assertOk();

        $data = $res->json();
        $this->assertArrayHasKey('branch', $data);
        $this->assertArrayHasKey('name', $data['branch']);
        $this->assertArrayHasKey('code', $data['branch']);
        $this->assertArrayHasKey('phone', $data['branch']);
        $this->assertArrayHasKey('email', $data['branch']);
        $this->assertArrayHasKey('address', $data['branch']);
    }
}
