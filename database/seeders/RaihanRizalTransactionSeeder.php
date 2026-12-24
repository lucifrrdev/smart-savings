<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class RaihanRizalTransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Inisialisasi atau temukan Siswa Raihan
        $raihan = User::where('name', 'like', '%Raihan%')
            ->orWhere('username', 'raihan')
            ->first();

        if (!$raihan) {
            $raihan = User::create([
                'name' => 'Raihan',
                'username' => 'raihan',
                'class' => 'Kelas 5',
                'nisn' => '0051234567',
                'birth_date' => '2015-06-15',
                'role' => 'siswa',
                'password' => Hash::make('password123'),
            ]);
        }

        $raihanNominals = [
            5000, 10000, 2000, 5000, 10000,
            15000, 5000, 20000, 10000, 5000,
            2000, 10000, 5000, 15000, 10000,
            25000, 5000, 10000, 20000, 10000
        ];

        for ($i = 0; $i < 20; $i++) {
            $daysAgo = 20 - $i;
            $txDate = Carbon::today()->subDays($daysAgo);
            // Jadikan transaksi terakhir terjadi hari ini
            if ($i === 19) {
                $txDate = Carbon::today();
            }

            Transaction::create([
                'user_id' => $raihan->id,
                'type' => 'deposit',
                'amount' => $raihanNominals[$i],
                'transaction_date' => $txDate,
            ]);
        }

        // 2. Inisialisasi atau temukan Siswa Rizal
        $rizal = User::where('name', 'like', '%Rizal%')
            ->orWhere('username', 'rizal')
            ->first();

        if (!$rizal) {
            $rizal = User::create([
                'name' => 'Rizal',
                'username' => 'rizal',
                'class' => 'Kelas 4',
                'nisn' => '0049876543',
                'birth_date' => '2016-04-18',
                'role' => 'siswa',
                'password' => Hash::make('password123'),
            ]);
        }

        $rizalNominals = [
            5000, 10000, 2000, 15000, 5000,
            10000, 5000, 20000, 10000, 15000
        ];

        for ($j = 0; $j < 10; $j++) {
            $daysAgo = 10 - $j;
            $txDate = Carbon::today()->subDays($daysAgo);
            if ($j === 9) {
                $txDate = Carbon::today();
            }

            Transaction::create([
                'user_id' => $rizal->id,
                'type' => 'deposit',
                'amount' => $rizalNominals[$j],
                'transaction_date' => $txDate,
            ]);
        }
    }
}
