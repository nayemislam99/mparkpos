<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarcodePrintController;
use App\Http\Controllers\BarcodeSearchController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchRolePermissionController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTableController;
use App\Http\Controllers\DataTableExportController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\PosTerminalController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitTypeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VariationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Language switcher
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'bn'], true)) {
        session(['locale' => $locale]);
    }

    return redirect()->back();
})->name('locale.switch');

Route::prefix('/dashboard')->middleware(['auth'])->group(function () {
    // logout route
    Route::controller(AuthController::class)->prefix('/')->name('auth.')->group(function () {
        Route::post('/logout', 'logout')->name('logout');
    });

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('can:dashboard.view')
        ->name('dashboard.index');

    // Super Admin: Companies / Tenants Store Management
    Route::controller(CompanyController::class)->prefix('/companies')->name('companies.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{company}/edit', 'edit')->name('edit');
        Route::put('/{company}', 'update')->name('update');
        Route::post('/{company}/toggle', 'toggleStatus')->name('toggle');
    });

    Route::get('/tenants/switch/{company}', [CompanyController::class, 'switchTenant'])->name('tenants.switch');
    Route::get('/tenants/reset', [CompanyController::class, 'resetTenant'])->name('tenants.reset');

    Route::get('/dt/{key}', [DataTableController::class, 'handle'])->name('dt.handle');
    Route::get('/dt/{key}/export/{format}/{language?}', [DataTableExportController::class, 'download'])
        ->name('dt.export');

    // User Profile, Password & System Cache
    Route::prefix('/profile')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
        Route::get('/change-password', 'passwordView')->name('password');
        Route::post('/change-password', 'updatePassword')->name('password.update');
        Route::post('/clear-cache', 'clearCache')->name('clear-cache');
    });

    // Users Management
    Route::prefix('/users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:users.view')->name('index');
        Route::get('/create', 'create')->middleware('can:users.create')->name('create');
        Route::post('/', 'store')->middleware('can:users.create')->name('store');
        Route::get('/{user}/edit', 'edit')->middleware('can:users.update')->name('edit');
        Route::put('/{user}', 'update')->middleware('can:users.update')->name('update');
        Route::post('/{user}/toggle', 'toggleStatus')->middleware('can:users.update')->name('toggle');
        Route::delete('/{user}', 'destroy')->middleware('can:users.delete')->name('destroy');
    });

    // Customers Management
    Route::prefix('/customers')->name('customers.')->controller(CustomerController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:customers.view')->name('index');
        Route::get('/create', 'create')->middleware('can:customers.create')->name('create');
        Route::post('/', 'store')->middleware('can:customers.create')->name('store');
        Route::get('/{customer}', 'show')->middleware('can:customers.view')->name('show');
        Route::get('/{customer}/edit', 'edit')->middleware('can:customers.update')->name('edit');
        Route::put('/{customer}', 'update')->middleware('can:customers.update')->name('update');
        Route::post('/{customer}/toggle', 'toggleStatus')->middleware('can:customers.update')->name('toggle');
        Route::delete('/{customer}', 'destroy')->middleware('can:customers.delete')->name('destroy');
        Route::post('/{customer}/collect-due', 'collectDue')->middleware('can:sales.collect_payment')->name('collect-due');
    });

    // Shop Branch: Branch management
    Route::prefix('/branches')->name('branches.')->controller(BranchController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:branches.view')->name('index');
        Route::post('/', 'store')->middleware('can:branches.create')->name('store');
        Route::get('/{branch}', 'show')->middleware('can:branches.view')->name('show');
        Route::put('/{branch}', 'update')->middleware('can:branches.update')->name('update');
        Route::delete('/{branch}', 'destroy')->middleware('can:branches.delete')->name('destroy');
    });

    // Shop Branch: Branch Role Permissions
    Route::prefix('/branch-roles')->name('branch-roles.')->controller(BranchRolePermissionController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:roles.view')->name('index');
        Route::post('/role', 'storeRole')->middleware('can:roles.update')->name('role.store');
        Route::get('/permissions/{role}', 'getPermissions')->middleware('can:roles.view')->name('permissions');
        Route::post('/', 'update')->middleware('can:roles.update')->name('update');
        Route::post('/reset', 'reset')->middleware('can:roles.update')->name('reset');
        Route::post('/assign', 'assignStaff')->middleware('can:roles.update')->name('assign');
    });

    // Shop Branch: CRM (Branch Users / Staff)
    Route::prefix('/crm')->name('crm.')->controller(CrmController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:users.view')->name('index');
        Route::post('/users', 'store')->middleware('can:users.create')->name('users.store');
        Route::get('/users/{crmUser}', 'show')->middleware('can:users.view')->name('users.show');
        Route::put('/users/{crmUser}', 'update')->middleware('can:users.update')->name('users.update');
        Route::post('/users/{crmUser}/status', 'toggleStatus')->middleware('can:users.update')->name('users.status');
        Route::post('/users/{crmUser}/login', 'loginAs')->middleware('can:users.view')->name('users.login');
    });

    // Universal Barcode Search API (Used by Barcode Print, POS, Purchase, Damage, Return, Transfer, Adjustment)
    Route::get('/api/barcode-search', [BarcodeSearchController::class, 'search'])->name('api.barcode-search');
    Route::get('/products/search-engine', [BarcodeSearchController::class, 'search'])->name('products.search-engine');

    // Products Management
    Route::prefix('/products')->name('products.')->controller(ProductController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:products.view')->name('index');
        Route::get('/create', 'create')->middleware('can:products.create')->name('create');
        Route::post('/', 'store')->middleware('can:products.create')->name('store');
        Route::get('/upload-csv', 'uploadCsvView')->middleware('can:products.create')->name('csv-upload');
        Route::get('/export/csv', 'exportCsv')->middleware('can:products.view')->name('export.csv');
        Route::get('/export-pdf', 'exportPdf')->middleware('can:products.view')->name('export.pdf');
        Route::get('/sample/csv', 'sampleCsv')->middleware('can:products.create')->name('sample.csv');
        Route::post('/import/csv', 'importCsv')->middleware('can:products.create')->name('import.csv');
        Route::get('/generate-sku', 'generateSku')->name('generate-sku');
        Route::get('/generate-barcode', 'generateBarcode')->name('generate-barcode');
        Route::get('/{product}/edit', 'edit')->middleware('can:products.update')->name('edit');
        Route::put('/{product}', 'update')->middleware('can:products.update')->name('update');
        Route::post('/{product}/toggle', 'toggleStatus')->middleware('can:products.update')->name('toggle');
        Route::delete('/{product}', 'destroy')->middleware('can:products.delete')->name('destroy');
    });

    // Brands Management
    Route::prefix('/brands')->name('brands.')->controller(BrandController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:products.view')->name('index');
        Route::post('/', 'store')->middleware('can:products.create')->name('store');
        Route::get('/export/csv', 'exportCsv')->middleware('can:products.view')->name('export.csv');
        Route::get('/sample/csv', 'sampleCsv')->middleware('can:products.create')->name('sample.csv');
        Route::post('/import/csv', 'importCsv')->middleware('can:products.create')->name('import.csv');
        Route::get('/{brand}', 'show')->middleware('can:products.view')->name('show');
        Route::put('/{brand}', 'update')->middleware('can:products.update')->name('update');
        Route::post('/{brand}/toggle', 'toggleStatus')->middleware('can:products.update')->name('toggle');
        Route::delete('/{brand}', 'destroy')->middleware('can:products.delete')->name('destroy');
    });

    // Categories Management
    Route::prefix('/categories')->name('categories.')->controller(CategoryController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:categories.view')->name('index');
        Route::post('/', 'store')->middleware('can:categories.create')->name('store');
        Route::get('/export/csv', 'exportCsv')->middleware('can:categories.view')->name('export.csv');
        Route::get('/sample/csv', 'sampleCsv')->middleware('can:categories.create')->name('sample.csv');
        Route::post('/import/csv', 'importCsv')->middleware('can:categories.create')->name('import.csv');
        Route::get('/{category}', 'show')->middleware('can:categories.view')->name('show');
        Route::put('/{category}', 'update')->middleware('can:categories.update')->name('update');
        Route::post('/{category}/toggle', 'toggleStatus')->middleware('can:categories.update')->name('toggle');
        Route::delete('/{category}', 'destroy')->middleware('can:categories.delete')->name('destroy');
    });

    // Unit Types Management
    Route::prefix('/unit-types')->name('unit-types.')->controller(UnitTypeController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:products.view')->name('index');
        Route::post('/', 'store')->middleware('can:products.create')->name('store');
        Route::get('/export/csv', 'exportCsv')->middleware('can:products.view')->name('export.csv');
        Route::get('/sample/csv', 'sampleCsv')->middleware('can:products.create')->name('sample.csv');
        Route::post('/import/csv', 'importCsv')->middleware('can:products.create')->name('import.csv');
        Route::get('/{unitType}', 'show')->middleware('can:products.view')->name('show');
        Route::put('/{unitType}', 'update')->middleware('can:products.update')->name('update');
        Route::post('/{unitType}/toggle', 'toggleStatus')->middleware('can:products.update')->name('toggle');
        Route::delete('/{unitType}', 'destroy')->middleware('can:products.delete')->name('destroy');
    });

    // Variations Management
    Route::prefix('/variations')->name('variations.')->controller(VariationController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:products.view')->name('index');
        Route::post('/', 'store')->middleware('can:products.create')->name('store');
        Route::get('/{variation}', 'show')->middleware('can:products.view')->name('show');
        Route::put('/{variation}', 'update')->middleware('can:products.update')->name('update');
        Route::post('/{variation}/add-item', 'addItem')->middleware('can:products.update')->name('add-item');
        Route::post('/{variation}/toggle', 'toggleStatus')->middleware('can:products.update')->name('toggle');
    });

    // Barcode Printing & Reports
    Route::prefix('/barcodes')->name('barcodes.')->controller(BarcodePrintController::class)->group(function () {
        Route::get('/print', 'printPage')->middleware('can:products.view')->name('print');
        Route::post('/log-print', 'logPrint')->middleware('can:products.view')->name('log-print');
        Route::get('/report', 'report')->middleware('can:products.view')->name('report');
    });

    // Suppliers Management & Ledger
    Route::prefix('/suppliers')->name('suppliers.')->controller(SupplierController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:suppliers.view')->name('index');
        Route::get('/create', 'create')->middleware('can:suppliers.create')->name('create');
        Route::post('/', 'store')->middleware('can:suppliers.create')->name('store');
        Route::get('/ledger-table', 'ledgerTable')->middleware('can:suppliers.view')->name('ledger-table');
        Route::get('/due-payments', 'duePaymentsList')->middleware('can:suppliers.view')->name('due-payments');
        Route::get('/advance-payments', 'advancePaymentsList')->middleware('can:suppliers.view')->name('advance-payments');
        Route::get('/export/csv', 'exportCsv')->middleware('can:suppliers.view')->name('export.csv');
        Route::get('/export-pdf', 'exportPdf')->middleware('can:suppliers.view')->name('export.pdf');
        Route::get('/sample/csv', 'sampleCsv')->middleware('can:suppliers.create')->name('sample.csv');
        Route::post('/import/csv', 'importCsv')->middleware('can:suppliers.create')->name('import.csv');
        Route::get('/{supplier}', 'show')->middleware('can:suppliers.view')->name('show');
        Route::get('/{supplier}/edit', 'edit')->middleware('can:suppliers.update')->name('edit');
        Route::put('/{supplier}', 'update')->middleware('can:suppliers.update')->name('update');
        Route::post('/{supplier}/toggle', 'toggleStatus')->middleware('can:suppliers.update')->name('toggle');
        Route::delete('/{supplier}', 'destroy')->middleware('can:suppliers.delete')->name('destroy');
        Route::post('/{supplier}/pay-due', 'payDue')->middleware('can:suppliers.pay')->name('pay-due');
        Route::post('/{supplier}/pay-advance', 'payAdvance')->middleware('can:suppliers.pay')->name('pay-advance');
    });

    // Purchases & Stock In Management
    Route::prefix('/purchases')->name('purchases.')->controller(PurchaseController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:purchases.view')->name('index');
        Route::get('/create', 'create')->middleware('can:purchases.create')->name('create');
        Route::post('/', 'store')->middleware('can:purchases.create')->name('store');
        Route::get('/export-pdf', 'exportPdf')->middleware('can:purchases.view')->name('export-pdf');
        Route::get('/{purchase}', 'show')->middleware('can:purchases.view')->name('show');
        Route::delete('/{purchase}', 'destroy')->middleware('can:purchases.delete')->name('destroy');
    });
    Route::get('/suppliers/{supplier}/balance', [PurchaseController::class, 'supplierBalance'])->name('suppliers.balance');

    // Sales Management & Invoices
    Route::prefix('/sales')->name('sales.')->controller(\App\Http\Controllers\SaleController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:sales.view')->name('index');
        Route::get('/export-pdf', 'exportPdf')->middleware('can:sales.view')->name('export-pdf');
        Route::get('/{sale}', 'show')->middleware('can:sales.view')->name('show');
        Route::get('/{sale}/print', 'printInvoice')->middleware('can:sales.view')->name('print');
        Route::post('/{sale}/payment', 'collectPayment')->middleware('can:sales.collect_payment')->name('payment');
    });

    Route::prefix('/pos')->name('pos.')->middleware('can:sales.create')->controller(PosTerminalController::class)->group(function () {
        Route::get('/', 'page')->name('terminal');
        Route::get('/context', 'context')->name('context');
        Route::get('/products', 'products')->middleware('can:products.view')->name('products');
        Route::get('/customers', 'customers')->middleware('can:customers.view')->name('customers');
        Route::post('/customers', 'storeCustomer')->middleware('can:customers.create')->name('customers.store');
        Route::get('/due-invoices', 'dueInvoices')->middleware('can:sales.view')->name('due-invoices');
        Route::post('/checkout', 'checkout')->name('checkout');
        Route::post('/invoices/{sale}/payments', 'collectInvoicePayment')
            ->middleware('can:sales.collect_payment')
            ->name('invoice-payments.store');
    });

    // Inventory Management
    Route::prefix('/inventory')->name('inventory.')->controller(\App\Http\Controllers\InventoryController::class)->group(function () {
        Route::get('/stock-list', 'stockList')->middleware('can:inventory.view')->name('stock-list');
        Route::get('/product-ledger', 'productLedger')->middleware('can:inventory.view')->name('product-ledger');
        Route::get('/adjustments', 'adjustments')->middleware('can:inventory.adjust')->name('adjustments');
        Route::post('/adjustments', 'storeAdjustment')->middleware('can:inventory.adjust')->name('adjustments.store');
        Route::get('/transfers', 'transfers')->middleware('can:inventory.adjust')->name('transfers');
        Route::post('/transfers', 'storeTransfer')->middleware('can:inventory.adjust')->name('transfers.store');
        Route::get('/damages', 'damages')->middleware('can:inventory.adjust')->name('damages');
        Route::post('/damages', 'storeDamage')->middleware('can:inventory.adjust')->name('damages.store');
        Route::get('/returns', 'returns')->middleware('can:sales.refund')->name('returns');
        Route::post('/returns/customer', 'storeCustomerReturn')->middleware('can:sales.refund')->name('returns.customer.store');
        Route::post('/returns/supplier', 'storeSupplierReturn')->middleware('can:sales.refund')->name('returns.supplier.store');
        Route::get('/api/product-lots', 'getProductLots')->name('api.product-lots');
    });
});

/**
 * outer section without authentication
 */
Route::middleware('guest')->group(function () {
    // Login (controller based)
    Route::controller(AuthController::class)->prefix('/')->name('auth.')->group(function () {
        Route::get('/login', 'login')->name('login');
        Route::post('/login', 'authenticate')->name('login.submit');
    });

    // Forgot password (optional, future use)
    Route::controller(ForgotPasswordController::class)->prefix('/')->name('forgot.')->group(function () {
        Route::get('/forgot/password', 'forgotPasswordView')->name('password');
        Route::post('/forgot/password', 'forgotPasswordSend')->name('password.submit');

        Route::get('/reset/password/{token}', 'resetPasswordView')->name('password.reset');
        Route::post('/reset/password', 'resetPassword')->name('password.reset.submit');
    });
});
