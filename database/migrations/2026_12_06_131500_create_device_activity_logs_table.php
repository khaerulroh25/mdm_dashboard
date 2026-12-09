<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('device_id')->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('category', 24)->index(); // sim, power, location, app, admin
            $table->string('event_type', 50)->index();
            $table->string('severity', 16)->default('info'); // info, success, warning, danger
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->string('event_fingerprint', 64)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->unique(['device_id', 'event_fingerprint'], 'device_activity_unique_fp');
            $table->index(['device_id', 'occurred_at'], 'device_activity_dev_time_idx');
            $table->index(['device_id', 'category', 'occurred_at'], 'device_activity_dev_cat_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_activity_logs');
    }
};
