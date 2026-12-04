<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update purchases table if it exists
        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table): void {
                if (! Schema::hasColumn('purchases', 'purchase_type')) {
                    $table->string('purchase_type', 30)->default('general')->after('invoice_no');
                }
                if (! Schema::hasColumn('purchases', 'previous_due')) {
                    $table->decimal('previous_due', 16, 2)->default(0.00)->after('due_amount');
                }
                if (! Schema::hasColumn('purchases', 'shipping_cost')) {
                    $table->decimal('shipping_cost', 16, 2)->default(0.00)->after('tax_amount');
                }
                if (! Schema::hasColumn('purchases', 'payment_method')) {
                    $table->string('payment_method', 30)->nullable()->after('payment_status');
                }
                if (! Schema::hasColumn('purchases', 'payment_account')) {
                    $table->string('payment_account', 100)->nullable()->after('payment_method');
                }
                if (! Schema::hasColumn('purchases', 'reference_no')) {
                    $table->string('reference_no', 100)->nullable()->after('payment_account');
                }
            });

            // Make supplier_id nullable if on MySQL
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement('ALTER TABLE purchases MODIFY supplier_id BIGINT UNSIGNED NULL');
                } catch (\Throwable $e) {
                    // Ignore if already nullable or constraint differs
                }
            }
        }

        // 2. Create purchase_items table
        if (! Schema::hasTable('purchase_items')) {
            Schema::create('purchase_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('product_variations')->cascadeOnUpdate()->nullOnDelete();
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->decimal('purchase_price', 16, 2)->default(0.00);
                $table->decimal('selling_price', 16, 2)->nullable();
                $table->decimal('subtotal', 16, 2)->default(0.00);
                $table->string('batch_no', 100)->nullable();
                $table->date('expiry_date')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'purchase_id']);
                $table->index(['company_id', 'product_id']);
                $table->index(['company_id', 'variation_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table): void {
                $columns = ['purchase_type', 'previous_due', 'shipping_cost', 'payment_method', 'payment_account', 'reference_no'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('purchases', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
