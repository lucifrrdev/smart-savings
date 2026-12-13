<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus tabel transaction_histories karena tidak pernah dibaca oleh aplikasi.
     *
     * Tabel ini hanya berisi duplikat dari tabel transactions (ditulis oleh seeder)
     * dan tidak dipakai untuk perhitungan/riwayat apa pun. Riwayat transaksi
     * sepenuhnya bersumber dari tabel transactions.
     */
    public function up(): void
    {
        Schema::dropIfExists('transaction_histories');
    }

    /**
     * Kembalikan tabel (rollback) sesuai struktur aslinya.
     */
    public function down(): void
    {
        Schema::create('transaction_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('savings_goal_id')->nullable()->constrained('savings_goals')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->enum('type', ['income', 'expense', 'deposit', 'withdrawal']);
            $table->decimal('amount', 15, 2);
            $table->string('category');
            $table->string('description')->nullable();
            $table->date('transaction_date');
            $table->timestamps();
        });
    }
};
