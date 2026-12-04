<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Product Lots / Batches table
        if (! Schema::hasTable('product_lots')) {
            Schema::create('product_lots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('variation_id')->nullable()->constrained('product_variations')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('purchase_id')->nullable()->constrained('purchases')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items')->cascadeOnUpdate()->nullOnDelete();
                $table->string('lot_number', 100);
                $table->decimal('cost_price', 16, 2)->default(0.00);
                $table->decimal('sale_price', 16, 2)->default(0.00);
                $table->decimal('initial_quantity', 16, 3)->default(0.000);
                $table->decimal('current_quantity', 16, 3)->default(0.000);
                $table->date('expiry_date')->nullable();
                $table->date('received_date');
                $table->string('status', 30)->default('active'); // active, exhausted, expired
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'branch_id', 'product_id', 'status']);
                $table->index(['company_id', 'lot_number']);
                $table->index(['company_id', 'product_id', 'sale_price']);
            });
        }

        // 2. Sale Item Lots (Tracks FIFO allocations per sale line item)
        if (! Schema::hasTable('sale_item_lots')) {
            Schema::create('sale_item_lots', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('sale_id')->constrained('sales')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_lot_id')->constrained('product_lots')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->decimal('cost_price', 16, 2)->default(0.00);
                $table->decimal('sale_price', 16, 2)->default(0.00);
                $table->timestamps();

                $table->index(['company_id', 'sale_id']);
                $table->index(['company_id', 'product_lot_id']);
                $table->index(['company_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_lots');
        Schema::dropIfExists('product_lots');
    }
};
