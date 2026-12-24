<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_calibration_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->string('device_id');
            $table->unsignedInteger('nominal');
            $table->string('status')->default('pending'); // pending, in_progress, completed, failed, cancelled
            $table->unsignedSmallInteger('samples_requested')->default(8);
            $table->json('samples')->nullable();
            $table->json('result')->nullable();
            $table->string('error')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_calibration_sessions');
    }
};
