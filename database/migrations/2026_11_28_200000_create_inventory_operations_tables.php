<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Stock Adjustments Table
        if (! Schema::hasTable('stock_adjustments')) {
            Schema::create('stock_adjustments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_lot_id')->nullable()->constrained('product_lots')->cascadeOnUpdate()->nullOnDelete();
                $table->string('type', 20)->default('addition'); // addition, subtraction
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->string('reason', 150)->nullable();
                $table->string('note', 500)->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'branch_id', 'created_at']);
                $table->index(['company_id', 'product_id']);
            });
        }

        // 2. Stock Transfers Table (Inter-branch)
        if (! Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('from_branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('to_branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_lot_id')->nullable()->constrained('product_lots')->cascadeOnUpdate()->nullOnDelete();
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->string('reference_no', 80)->unique();
                $table->date('transfer_date');
                $table->string('status', 30)->default('completed'); // completed, in_transit
                $table->string('note', 500)->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'from_branch_id']);
                $table->index(['company_id', 'to_branch_id']);
                $table->index(['company_id', 'product_id']);
            });
        }

        // 3. Stock Damages Table
        if (! Schema::hasTable('stock_damages')) {
            Schema::create('stock_damages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_lot_id')->nullable()->constrained('product_lots')->cascadeOnUpdate()->nullOnDelete();
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->decimal('loss_value', 16, 2)->default(0.00);
                $table->string('reason', 150)->default('Damaged'); // Broken, Expired, Spilled, Other
                $table->date('damage_date');
                $table->string('note', 500)->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'branch_id', 'damage_date']);
                $table->index(['company_id', 'product_id']);
            });
        }

        // 4. Sales Returns Table
        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('product_lot_id')->nullable()->constrained('product_lots')->cascadeOnUpdate()->nullOnDelete();
                $table->decimal('quantity', 16, 3)->default(1.000);
                $table->decimal('refund_amount', 16, 2)->default(0.00);
                $table->string('return_reason', 255)->nullable();
                $table->date('return_date');
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'branch_id', 'return_date']);
                $table->index(['company_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('stock_damages');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_adjustments');
    }
};
