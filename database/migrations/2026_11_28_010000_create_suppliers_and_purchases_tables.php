<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Suppliers table
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnUpdate()->nullOnDelete();
                $table->string('name', 255);
                $table->string('company_name', 255)->nullable();
                $table->string('code', 100);
                $table->string('phone', 50)->nullable();
                $table->string('email', 255)->nullable();
                $table->text('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('supplier_type', 50)->default('wholesaler');
                $table->decimal('opening_balance', 16, 2)->default(0.00);
                $table->string('opening_balance_type', 20)->default('due'); // 'due' or 'advance'
                $table->decimal('advance_balance', 16, 2)->default(0.00);
                $table->decimal('due_limit', 16, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'code']);
                $table->index(['company_id', 'is_active']);
                $table->index(['company_id', 'supplier_type']);
            });
        }

        // 2. Purchases table
        if (! Schema::hasTable('purchases')) {
            Schema::create('purchases', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->string('invoice_no', 100);
                $table->string('purchase_type', 30)->default('general'); // general, ownstock, opening
                $table->date('purchase_date');
                $table->decimal('subtotal', 16, 2)->default(0.00);
                $table->decimal('discount_amount', 16, 2)->default(0.00);
                $table->decimal('tax_amount', 16, 2)->default(0.00);
                $table->decimal('shipping_cost', 16, 2)->default(0.00);
                $table->decimal('total_amount', 16, 2)->default(0.00);
                $table->decimal('paid_amount', 16, 2)->default(0.00);
                $table->decimal('due_amount', 16, 2)->default(0.00);
                $table->decimal('previous_due', 16, 2)->default(0.00);
                $table->string('payment_status', 30)->default('due'); // paid, partial, due
                $table->string('payment_method', 30)->nullable(); // cash, bank, mobile_banking, cheque
                $table->string('payment_account', 100)->nullable();
                $table->string('reference_no', 100)->nullable();
                $table->string('status', 30)->default('received'); // received, pending, ordered, cancelled
                $table->text('note')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'invoice_no']);
                $table->index(['company_id', 'supplier_id', 'purchase_date']);
                $table->index(['company_id', 'purchase_type']);
            });
        }

        // 3. Supplier Payments table
        if (! Schema::hasTable('supplier_payments')) {
            Schema::create('supplier_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('purchase_id')->nullable()->constrained('purchases')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('paid_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->string('type', 30)->default('due_payment'); // 'due_payment', 'advance_payment', 'opening_balance'
                $table->decimal('amount', 16, 2);
                $table->string('method', 30)->default('cash'); // 'cash', 'bank', 'mobile_banking', 'cheque'
                $table->string('reference_no', 100)->nullable();
                $table->text('note')->nullable();
                $table->timestamp('paid_at');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'supplier_id', 'paid_at']);
                $table->index(['company_id', 'type']);
            });
        }

        // 4. Purchase Returns table
        if (! Schema::hasTable('purchase_returns')) {
            Schema::create('purchase_returns', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('purchase_id')->nullable()->constrained('purchases')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->string('return_invoice', 100);
                $table->date('return_date');
                $table->decimal('total_amount', 16, 2)->default(0.00);
                $table->decimal('refunded_amount', 16, 2)->default(0.00);
                $table->decimal('due_reduced', 16, 2)->default(0.00);
                $table->text('note')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'supplier_id', 'return_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('suppliers');
    }
};
