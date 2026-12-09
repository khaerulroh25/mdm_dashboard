<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (!Schema::hasColumn('branches', 'billing_type')) {
                $table->string('billing_type', 20)->default('per_device')->after('trial_ends_at');
            }
            if (!Schema::hasColumn('branches', 'billing_price')) {
                $table->unsignedBigInteger('billing_price')->nullable()->default(null)->after('billing_type');
            }
            if (!Schema::hasColumn('branches', 'subscription_ends_at')) {
                $table->timestamp('subscription_ends_at')->nullable()->default(null)->after('billing_price');
            }
            if (!Schema::hasColumn('branches', 'billing_grace_days')) {
                $table->unsignedTinyInteger('billing_grace_days')->nullable()->default(null)->after('subscription_ends_at');
            }
        });

        if (!Schema::hasTable('branch_payments')) {
            Schema::create('branch_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('invoice_number', 50)->unique();
                $table->string('billing_type', 20)->default('per_device');
                $table->unsignedInteger('billable_devices_count')->default(0);
                $table->unsignedBigInteger('unit_price')->default(20000);
                $table->unsignedBigInteger('total_amount')->default(0);
                $table->timestamp('period_start')->nullable();
                $table->timestamp('period_end')->nullable();
                $table->string('payment_method', 80)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('paid_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('app_settings')) {
            $now = now();
            $defaults = [
                ['key' => 'billing_default_price_per_device', 'value' => '20000', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'billing_default_grace_days', 'value' => '3', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'billing_reminder_days_before', 'value' => '7', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'billing_suspend_days_after_grace', 'value' => '4', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'billing_payment_info', 'value' => 'Transfer Bank / QRIS — Silakan hubungi Admin Amanin via WhatsApp untuk nomor rekening pembayaran.', 'created_at' => $now, 'updated_at' => $now],
            ];

            foreach ($defaults as $row) {
                DB::table('app_settings')->insertOrIgnore($row);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_payments');

        Schema::table('branches', function (Blueprint $table) {
            $cols = array_filter(
                ['billing_type', 'billing_price', 'subscription_ends_at', 'billing_grace_days'],
                fn($c) => Schema::hasColumn('branches', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
