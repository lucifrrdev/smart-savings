<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_calibrations', function (Blueprint $table) {
            $table->id();
            $table->string('device_id');
            $table->unsignedInteger('nominal');
            $table->unsignedSmallInteger('sample_count')->default(0);
            $table->float('avg_r');
            $table->float('avg_g');
            $table->float('avg_b');
            $table->float('avg_c');
            $table->float('ratio_r');
            $table->float('ratio_g');
            $table->float('ratio_b');
            $table->float('tolerance');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['device_id', 'nominal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_calibrations');
    }
};
