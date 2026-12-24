<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Transaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        User::truncate();
        Transaction::truncate();

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        // 1. Create Users (Siswa Kelas 4, 5, 6)
        $user4 = User::create([
            'name' => 'Budi Utomo',
            'username' => 'budi',
            'class' => 'Kelas 4 A',
            'nisn' => '1111111111',
            'birth_date' => '2016-05-12',
            'password' => Hash::make('password'),
        ]);

        $user5 = User::create([
            'name' => 'Ani Lestari',
            'username' => 'ani',
            'class' => 'Kelas 5 B',
            'nisn' => '2222222222',
            'birth_date' => '2015-08-20',
            'password' => Hash::make('password'),
        ]);

        $user6 = User::create([
            'name' => 'Cici Paramida',
            'username' => 'cici',
            'class' => 'Kelas 6 C',
            'nisn' => '3333333333',
            'birth_date' => '2014-11-03',
            'password' => Hash::make('password'),
        ]);

        // Default admin user for login demo
        User::create([
            'name' => 'Admin Guru',
            'username' => 'admin',
            'class' => 'Wali Kelas 4',
            'nip' => '198501012010011001',
            'birth_date' => '1990-01-01',
            'role' => 'admin',
            'password' => Hash::make('admin123'),
        ]);

        // Superadmin user
        User::create([
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'class' => 'IT Support',
            'nisn' => '9999999999',
            'birth_date' => '1985-01-01',
            'role' => 'superadmin',
            'password' => Hash::make('password'),
        ]);

        // 2. Seed historical deposits
        Transaction::create([
            'user_id' => $user4->id,
            'type' => 'deposit',
            'amount' => 500000,
            'transaction_date' => Carbon::today()->subDays(10),
        ]);

        Transaction::create([
            'user_id' => $user5->id,
            'type' => 'deposit',
            'amount' => 150000,
            'transaction_date' => Carbon::today()->subDays(10),
        ]);

        Transaction::create([
            'user_id' => $user6->id,
            'type' => 'deposit',
            'amount' => 1000000,
            'transaction_date' => Carbon::today()->subDays(12),
        ]);

        // 3. Seed Today's IoT Deposits (Rp1k, Rp2k, Rp5k, Rp10k)
        // Budi (Kelas 4) saves 10k today
        Transaction::create([
            'user_id' => $user4->id,
            'type' => 'deposit',
            'amount' => 10000,
            'transaction_date' => Carbon::today(),
        ]);

        // Ani (Kelas 5) saves 5k today
        Transaction::create([
            'user_id' => $user5->id,
            'type' => 'deposit',
            'amount' => 5000,
            'transaction_date' => Carbon::today(),
        ]);

        // Cici (Kelas 6) saves 2k today
        Transaction::create([
            'user_id' => $user6->id,
            'type' => 'deposit',
            'amount' => 2000,
            'transaction_date' => Carbon::today(),
        ]);

        // 4. Seed 20 Transaksi untuk Raihan & 10 Transaksi untuk Rizal
        $this->call(RaihanRizalTransactionSeeder::class);

        // 5. Seed 20 siswa untuk masing-masing Kelas 4, 5, dan 6
        $this->call(SiswaKelas456Seeder::class);

        // 6. Seed 20 setoran per siswa (Kelas 4-6) pada hari kerja
        $this->call(SemuaSiswaTransaksiSeeder::class);
    }
}
