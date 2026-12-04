<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('subscription_plan', 50)->nullable()->default('Standard')->after('business_type');
            $table->string('subscription_status', 30)->nullable()->default('active')->after('subscription_plan');
            $table->date('subscription_starts_at')->nullable()->after('subscription_status');
            $table->date('subscription_ends_at')->nullable()->after('subscription_starts_at');
            $table->unsignedInteger('max_branches')->nullable()->default(5)->after('subscription_ends_at');
            $table->unsignedInteger('max_users')->nullable()->default(20)->after('max_branches');
            $table->string('logo', 255)->nullable()->after('trade_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'subscription_plan',
                'subscription_status',
                'subscription_starts_at',
                'subscription_ends_at',
                'max_branches',
                'max_users',
                'logo',
            ]);
        });
    }
};
