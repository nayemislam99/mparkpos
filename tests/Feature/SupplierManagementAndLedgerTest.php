<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SupplierManagementAndLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        $this->seed();
        $this->app['env'] = 'testing';
    }

    public function test_user_can_view_suppliers_list_and_menu(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('suppliers.index'))->assertOk();

        $content = $response->getContent();
        $this->assertStringContainsString('Product Suppliers', $content);
        $this->assertStringContainsString('Download Exist supplier', $content);
        $this->assertStringContainsString('Download Demo CSV', $content);
        $this->assertStringContainsString('Bulk Upload', $content);
        $this->assertStringContainsString('Add New Supplier', $content);
        $this->assertStringContainsString('All Suppliers', $content);
        $this->assertStringContainsString('Supplier Table Ledger', $content);

        // Verify Add Supplier appears before All Suppliers in the sidebar
        $addSupplierNav = 'href="' . route('suppliers.create') . '"';
        $allSuppliersNav = 'href="' . route('suppliers.index') . '"';
        $addSupplierPos = strpos($content, $addSupplierNav);
        $allSuppliersPos = strpos($content, $allSuppliersNav);
        $this->assertNotFalse($addSupplierPos);
        $this->assertNotFalse($allSuppliersPos);
        $this->assertLessThan($allSuppliersPos, $addSupplierPos, 'Add Supplier should appear above All Suppliers in sidebar');

        // Verify no raw translation keys are printed on page
        $this->assertStringNotContainsString('messages.phone', $content);
        $this->assertStringNotContainsString('messages.address', $content);
        $this->assertStringNotContainsString('messages.action', $content);
        $this->assertStringNotContainsString('messages.show', $content);
        $this->assertStringNotContainsString('messages.entries', $content);

        // Verify translated table headers exist
        $this->assertStringContainsString('Phone', $content);
        $this->assertStringContainsString('Address', $content);
        $this->assertStringContainsString('Action', $content);
        $this->assertStringContainsString('Show', $content);
    }

    public function test_user_can_view_supplier_create_page_without_raw_keys(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('suppliers.create'))->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('messages.email', $content);
        $this->assertStringNotContainsString('messages.opening_balance', $content);
        $this->assertStringNotContainsString('messages.back', $content);
        $this->assertStringNotContainsString('messages.city', $content);
        $this->assertStringNotContainsString('owed by customer', $content);

        $this->assertStringContainsString('Email', $content);
        $this->assertStringContainsString('Opening Balance', $content);
        $this->assertStringContainsString('Back to List', $content);
        $this->assertStringContainsString('City / District', $content);
    }

    public function test_user_can_create_supplier_with_due_opening_balance(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'Walton Distributor',
            'company_name' => 'Walton Hi-Tech',
            'code' => 'WALT-001',
            'phone' => '01711223344',
            'email' => 'walton@example.com',
            'address' => 'Chandra, Gazipur',
            'city' => 'Gazipur',
            'supplier_type' => 'manufacturer',
            'opening_balance' => 50000.00,
            'opening_balance_type' => 'due',
            'due_limit' => 200000.00,
            'is_active' => '1',
            'notes' => 'Direct electronics supplier',
        ]);

        $response->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'company_id' => $admin->company_id,
            'code' => 'WALT-001',
            'name' => 'Walton Distributor',
            'opening_balance' => 50000.00,
            'opening_balance_type' => 'due',
            'is_active' => true,
        ]);

        $supplier = Supplier::where('code', 'WALT-001')->firstOrFail();
        $this->assertEquals(50000.00, $supplier->calculated_balance);
        $this->assertEquals(50000.00, $supplier->db_balance);
    }

    public function test_user_can_create_supplier_with_advance_opening_balance(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'Pran RFL Group',
            'company_name' => 'Pran Agro',
            'code' => 'PRAN-001',
            'phone' => '01899887766',
            'supplier_type' => 'wholesaler',
            'opening_balance' => 25000.00,
            'opening_balance_type' => 'advance',
            'due_limit' => 0,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::where('code', 'PRAN-001')->firstOrFail();
        $this->assertEquals(25000.00, $supplier->advance_balance);
        $this->assertEquals(-25000.00, $supplier->calculated_balance);
    }

    public function test_supplier_update_and_toggle_status(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $admin->company_id,
            'name' => 'Initial Name',
            'code' => 'SUP-INIT',
            'supplier_type' => 'trader',
            'opening_balance' => 0,
            'opening_balance_type' => 'due',
            'advance_balance' => 0,
            'is_active' => true,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Test Edit view renders
        $this->actingAs($admin)->get(route('suppliers.edit', $supplier))->assertOk()
            ->assertSee('Initial Name');

        // Test Update
        $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'name' => 'Updated Supplier Name',
            'company_name' => 'Updated Co',
            'code' => 'SUP-INIT',
            'phone' => '01700000000',
            'supplier_type' => 'distributor',
            'opening_balance' => 1000.00,
            'opening_balance_type' => 'due',
            'is_active' => '1',
        ])->assertRedirect(route('suppliers.index'));

        $supplier->refresh();
        $this->assertEquals('Updated Supplier Name', $supplier->name);
        $this->assertEquals('Updated Co', $supplier->company_name);

        // Test Toggle Status
        $this->actingAs($admin)->post(route('suppliers.toggle', $supplier));
        $supplier->refresh();
        $this->assertFalse((bool) $supplier->is_active);

        $this->actingAs($admin)->post(route('suppliers.toggle', $supplier));
        $supplier->refresh();
        $this->assertTrue((bool) $supplier->is_active);
    }

    public function test_pay_due_records_payment_and_reduces_balance(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $admin->company_id,
            'name' => 'Due Supplier',
            'code' => 'SUP-DUE',
            'supplier_type' => 'distributor',
            'opening_balance' => 15000.00,
            'opening_balance_type' => 'due',
            'advance_balance' => 0,
            'is_active' => true,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->assertEquals(15000.00, $supplier->calculated_balance);

        $response = $this->actingAs($admin)->post(route('suppliers.pay-due', $supplier), [
            'amount' => 5000.00,
            'method' => 'bank',
            'reference_no' => 'TRX-998877',
            'note' => 'Partial due cleared',
            'paid_at' => now()->toDateString(),
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('supplier_payments', [
            'supplier_id' => $supplier->id,
            'type' => 'due_payment',
            'amount' => 5000.00,
            'method' => 'bank',
            'reference_no' => 'TRX-998877',
        ]);

        $supplier->refresh();
        $this->assertEquals(10000.00, $supplier->calculated_balance);
        $this->assertEquals(5000.00, $supplier->others_paid);
    }

    public function test_pay_advance_records_advance_and_increases_advance_balance(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $admin->company_id,
            'name' => 'Advance Supplier',
            'code' => 'SUP-ADV',
            'supplier_type' => 'wholesaler',
            'opening_balance' => 0,
            'opening_balance_type' => 'due',
            'advance_balance' => 1000.00,
            'is_active' => true,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('suppliers.pay-advance', $supplier), [
            'amount' => 4000.00,
            'method' => 'cash',
            'reference_no' => 'ADV-1234',
            'note' => 'Prepaid deposit for upcoming shipment',
            'paid_at' => now()->toDateString(),
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('supplier_payments', [
            'supplier_id' => $supplier->id,
            'type' => 'advance_payment',
            'amount' => 4000.00,
            'method' => 'cash',
        ]);

        $supplier->refresh();
        $this->assertEquals(5000.00, $supplier->advance_balance);
    }

    public function test_suppliers_ledger_table_calculates_all_columns_accurately(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $supplier = Supplier::create([
            'company_id' => $admin->company_id,
            'name' => 'Ledger Test Supplier',
            'company_name' => 'Nova Company',
            'code' => 'SUP-LEDGER',
            'supplier_type' => 'manufacturer',
            'phone' => '01763254568',
            'opening_balance' => 10000.00,
            'opening_balance_type' => 'due',
            'advance_balance' => 0,
            'is_active' => true,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Add a Purchase Invoice: 25,000 total, 5,000 instant paid, 20,000 due
        Purchase::create([
            'company_id' => $admin->company_id,
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'invoice_no' => 'PUR-2026-001',
            'purchase_date' => now()->toDateString(),
            'subtotal' => 25000.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 25000.00,
            'paid_amount' => 5000.00,
            'due_amount' => 20000.00,
            'payment_status' => 'partial',
            'status' => 'received',
        ]);

        // Add an "Others Paid" (Due payment): 7,000
        SupplierPayment::create([
            'company_id' => $admin->company_id,
            'supplier_id' => $supplier->id,
            'paid_by' => $admin->id,
            'type' => 'due_payment',
            'amount' => 7000.00,
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        // Add a Purchase Return: 3,000
        PurchaseReturn::create([
            'company_id' => $admin->company_id,
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'return_invoice' => 'RET-2026-001',
            'return_date' => now()->toDateString(),
            'total_amount' => 3000.00,
            'due_reduced' => 3000.00,
        ]);

        // Formula:
        // Invoice Total = 25,000
        // Instant Paid = 5,000
        // Others Paid = 7,000
        // Return Products = 3,000
        // Calculated Balance = Opening Balance (10,000 due) + Invoice Total (25,000) - Instant Paid (5,000) - Others Paid (7,000) - Return (3,000) = 20,000.00
        $supplier->refresh();
        $this->assertEquals(25000.00, $supplier->invoice_total);
        $this->assertEquals(5000.00, $supplier->instant_paid);
        $this->assertEquals(7000.00, $supplier->others_paid);
        $this->assertEquals(3000.00, $supplier->return_products);
        $this->assertEquals(20000.00, $supplier->calculated_balance);

        // Test Ledger Table Route
        $response = $this->actingAs($admin)->get(route('suppliers.ledger-table'))->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('Supplier Table Ledger', $content);
        $this->assertStringContainsString('SUPPLIER INFO', $content);
        $this->assertStringContainsString('INVOICE TOTAL', $content);
        $this->assertStringContainsString('INSTANT PAID', $content);
        $this->assertStringContainsString('OTHERS PAID', $content);
        $this->assertStringContainsString('RETURN PRODUCTS', $content);
        $this->assertStringContainsString('CALCULATED BALANCE', $content);
        $this->assertStringContainsString('DB BALANCE', $content);
        $this->assertStringContainsString('Nova Company', $content);
        $this->assertStringContainsString('25,000.00', $content);
        $this->assertStringContainsString('20,000.00', $content);
    }

    public function test_purchase_due_payment_and_supplier_advance_pages_render(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $this->actingAs($admin)->get(route('suppliers.due-payments'))->assertOk()
            ->assertSee('Purchase Due Payment');

        $this->actingAs($admin)->get(route('suppliers.advance-payments'))->assertOk()
            ->assertSee('Supplier Advance');
    }

    public function test_csv_export_and_sample_download(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $responseExport = $this->actingAs($admin)->get(route('suppliers.export.csv'))->assertOk();
        $this->assertStringContainsString('text/csv', $responseExport->headers->get('content-type'));

        $responseSample = $this->actingAs($admin)->get(route('suppliers.sample.csv'))->assertOk();
        $this->assertStringContainsString('text/csv', $responseSample->headers->get('content-type'));
    }

    public function test_csv_bulk_import_suppliers(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $csvContent = "name,company_name,code,phone,email,address,city,supplier_type,opening_balance,opening_balance_type,due_limit\n" .
                      "Bulk Supplier 1,Bulk Co 1,BULK-001,01700112233,bulk1@test.com,Gulshan,Dhaka,wholesaler,10000,due,50000\n" .
                      "Bulk Supplier 2,Bulk Co 2,BULK-002,01800112233,bulk2@test.com,Uttara,Dhaka,distributor,5000,advance,0\n";

        $file = UploadedFile::fake()->createWithContent('suppliers.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('suppliers.import.csv'), [
            'csv_file' => $file,
        ]);

        $response->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'code' => 'BULK-001',
            'name' => 'Bulk Supplier 1',
            'opening_balance' => 10000.00,
            'opening_balance_type' => 'due',
        ]);

        $this->assertDatabaseHas('suppliers', [
            'code' => 'BULK-002',
            'name' => 'Bulk Supplier 2',
            'advance_balance' => 5000.00,
        ]);
    }

    public function test_user_can_export_filtered_suppliers_as_combined_pdf(): void
    {
        $admin = User::where('email', 'admin@mpos.local')->firstOrFail();

        $resPdf = $this->actingAs($admin)->get(route('suppliers.export.pdf', [
            'status' => 'active',
        ]));

        $resPdf->assertOk();
        $this->assertEquals('application/pdf', $resPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('%PDF-', $resPdf->getContent());
    }
}
