<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus fitur savings goals yang sudah tidak terpakai:
     * - kolom transactions.savings_goal_id beserta foreign key-nya
     * - tabel savings_goals
     */
    public function up(): void
    {
        if (Schema::hasColumn('transactions', 'savings_goal_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('savings_goal_id');
            });
        }

        Schema::dropIfExists('savings_goals');
    }

    public function down(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->decimal('target_amount', 15, 2);
            $table->decimal('current_amount', 15, 2)->default(0);
            $table->date('target_date');
            $table->string('category')->default('Umum');
            $table->string('color')->default('#3b82f6');
            $table->string('icon')->default('fa-piggy-bank');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'achieved', 'paused'])->default('active');
            $table->timestamps();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('savings_goal_id')->nullable()->after('id')->constrained('savings_goals')->nullOnDelete();
        });
    }
};
