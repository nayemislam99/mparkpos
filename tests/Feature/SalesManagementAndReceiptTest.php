<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesManagementAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_sales_index_renders_invoices_and_stats(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $customer = Customer::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $sale = Sale::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'created_by' => $admin->id,
            'invoice_number' => 'INV-TEST-2026-0001',
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'subtotal' => 1000.00,
            'line_discount_total' => 0.00,
            'order_discount_type' => 'flat',
            'order_discount_value' => 0.00,
            'order_discount_total' => 0.00,
            'grand_total' => 1000.00,
            'paid_total' => 800.00,
            'due_total' => 200.00,
            'payment_status' => 'partial',
            'status' => 'completed',
            'sold_at' => Carbon::now(),
        ]);

        SaleItem::create([
            'company_id' => $company->id,
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'unit' => 'pcs',
            'quantity' => 2,
            'unit_price' => 500.00,
            'discount_type' => 'flat',
            'discount_value' => 0,
            'discount_total' => 0,
            'line_total' => 1000.00,
        ]);

        $response = $this->actingAs($admin)->get(route('sales.index'));

        $response->assertOk();
        $response->assertSee('INV-TEST-2026-0001');
        $response->assertSee('Total Invoices');
        $response->assertSee('Total Sales Amount');
        $response->assertSee('1,000.00');
        $response->assertSee('800.00');
        $response->assertSee('200.00');
    }

    public function test_sale_show_view_renders_details(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $sale = Sale::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'created_by' => $admin->id,
            'invoice_number' => 'INV-SHOW-TEST-01',
            'subtotal' => 550.00,
            'grand_total' => 550.00,
            'paid_total' => 550.00,
            'due_total' => 0.00,
            'payment_status' => 'paid',
            'status' => 'completed',
            'sold_at' => Carbon::now(),
        ]);

        SaleItem::create([
            'company_id' => $company->id,
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'unit' => 'pcs',
            'quantity' => 1,
            'unit_price' => 550.00,
            'line_total' => 550.00,
        ]);

        SalePayment::create([
            'company_id' => $company->id,
            'sale_id' => $sale->id,
            'received_by' => $admin->id,
            'method' => 'cash',
            'amount' => 550.00,
            'paid_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($admin)->get(route('sales.show', $sale));

        $response->assertOk();
        $response->assertSee('INV-SHOW-TEST-01');
        $response->assertSee($product->name);
        $response->assertSee('Payment History');
    }

    public function test_sale_print_receipt(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $product = Product::where('company_id', $company->id)->firstOrFail();

        $sale = Sale::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'created_by' => $admin->id,
            'invoice_number' => 'INV-PRINT-01',
            'subtotal' => 300.00,
            'grand_total' => 300.00,
            'paid_total' => 300.00,
            'due_total' => 0.00,
            'payment_status' => 'paid',
            'status' => 'completed',
            'sold_at' => Carbon::now(),
        ]);

        $res80mm = $this->actingAs($admin)->get(route('sales.print', ['sale' => $sale, 'paper' => '80mm']));
        $res80mm->assertOk();
        $res80mm->assertSee('paper-80mm');
        $res80mm->assertSee('INV-PRINT-01');

        $res58mm = $this->actingAs($admin)->get(route('sales.print', ['sale' => $sale, 'paper' => '58mm']));
        $res58mm->assertOk();
        $res58mm->assertSee('paper-58mm');
    }

    public function test_collect_due_payment_on_sale(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();
        $company = Company::firstOrFail();
        $branch = Branch::where('company_id', $company->id)->firstOrFail();
        $customer = Customer::where('company_id', $company->id)->firstOrFail();

        $sale = Sale::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'created_by' => $admin->id,
            'invoice_number' => 'INV-DUE-COLLECT-01',
            'subtotal' => 500.00,
            'grand_total' => 500.00,
            'paid_total' => 300.00,
            'due_total' => 200.00,
            'payment_status' => 'partial',
            'status' => 'completed',
            'sold_at' => Carbon::now(),
        ]);

        $this->assertEquals(200.00, (float) $customer->fresh()->outstanding_due);

        $response = $this->actingAs($admin)->post(route('sales.payment', $sale), [
            'amount' => 200.00,
            'method' => 'cash',
            'reference' => 'CASH-SETTLEMENT',
        ]);

        $response->assertRedirect();

        $sale->refresh();
        $this->assertEquals(500.00, (float) $sale->paid_total);
        $this->assertEquals(0.00, (float) $sale->due_total);
        $this->assertEquals('paid', $sale->payment_status);

        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $sale->id,
            'amount' => 200.00,
            'method' => 'cash',
        ]);

        $this->assertEquals(0.00, (float) $customer->fresh()->outstanding_due);
    }
}
