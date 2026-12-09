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
            if (!Schema::hasColumn('branches', 'is_trial')) {
                $table->boolean('is_trial')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('branches', 'max_devices')) {
                $table->unsignedInteger('max_devices')->nullable()->default(null)->after('is_trial');
            }
            if (!Schema::hasColumn('branches', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('max_devices');
            }
        });

        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            ['key' => 'trial_enabled', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'trial_default_max_devices', 'value' => '2', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'trial_default_duration_days', 'value' => '7', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'trial_upgrade_whatsapp', 'value' => '6285814064274', 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($defaults as $row) {
            DB::table('app_settings')->insertOrIgnore($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');

        Schema::table('branches', function (Blueprint $table) {
            $cols = array_filter(['is_trial', 'max_devices', 'trial_ends_at'], fn($c) => Schema::hasColumn('branches', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
