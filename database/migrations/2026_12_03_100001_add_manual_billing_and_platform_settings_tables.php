<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('requested_plan_id')->nullable()->after('subscription_id')->constrained('plans')->nullOnDelete();
            $table->string('billing_cycle')->default('monthly')->after('plan_name');
            $table->string('payer_name')->nullable()->after('payment_method');
            $table->text('transfer_note')->nullable()->after('payer_name');
            $table->foreignId('reviewed_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('admin_note')->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_plan_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'billing_cycle',
                'payer_name',
                'transfer_note',
                'reviewed_at',
                'admin_note',
            ]);
        });

        Schema::dropIfExists('platform_settings');
    }
};
