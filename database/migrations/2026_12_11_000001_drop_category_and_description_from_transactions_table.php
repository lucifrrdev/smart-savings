<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom category & description dari tabel transactions.
     *
     * Halaman riwayat transaksi tidak lagi menampilkan kategori/deskripsi,
     * dan data setoran tidak membutuhkan kolom tersebut.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['category', 'description']);
        });
    }

    /**
     * Kembalikan kolom saat rollback.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('category')->default('Tabungan')->after('amount');
            $table->string('description')->nullable()->after('category');
        });
    }
};
