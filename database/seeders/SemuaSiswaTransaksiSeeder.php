<?php

namespace Database\Seeders;

use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SemuaSiswaTransaksiSeeder extends Seeder
{
    /**
     * Rentang tanggal setoran: 12 Agustus 2026 s/d 9 Desember 2026.
     */
    private const START_DATE = '2026-08-12';
    private const END_DATE = '2026-12-09';

    /**
     * Hari libur nasional pada rentang tersebut (SKB 3 Menteri 2026):
     * - 17 Agustus 2026: Proklamasi Kemerdekaan
     * - 25 Agustus 2026: Maulid Nabi Muhammad SAW
     * Akhir pekan (Sabtu/Minggu) juga dilewati.
     */
    private const HOLIDAYS = ['2026-08-17', '2026-08-25'];

    /**
     * Jumlah setoran per siswa.
     */
    private const TRANSACTIONS_PER_STUDENT = 20;

    /**
     * Isi tabel transactions untuk seluruh siswa Kelas 4, 5, dan 6.
     *
     * Setiap siswa mendapat tepat 20 setoran pada hari kerja (bukan
     * Sabtu/Minggu/tanggal merah) dengan nominal Rp1.000 - Rp10.000.
     *
     * Seeder ini menghapus transaksi lama milik siswa tersebut terlebih
     * dahulu, sehingga aman dijalankan ulang tanpa membuat data ganda.
     */
    public function run(): void
    {
        $students = User::where('role', 'siswa')
            ->where(function ($query) {
                foreach (['4', '5', '6'] as $grade) {
                    $query->orWhere('class', 'like', "%{$grade}%");
                }
            })
            ->orderBy('id')
            ->get();

        $validDates = $this->getValidDates();

        if (count($validDates) < self::TRANSACTIONS_PER_STUDENT) {
            throw new \RuntimeException('Tanggal hari kerja yang tersedia tidak cukup untuk 20 setoran per siswa.');
        }

        // Seed RNG agar hasil selalu sama setiap kali seeder dijalankan.
        mt_srand(20260812);

        $created = 0;

        DB::transaction(function () use ($students, $validDates, &$created) {
            foreach ($students as $student) {
                // Mulai dari data bersih: tepat 20 transaksi per siswa.
                Transaction::where('user_id', $student->id)->delete();

                $goal = SavingsGoal::where('user_id', $student->id)
                    ->where('status', 'active')
                    ->first();

                $dates = $validDates;
                shuffle($dates);
                $dates = array_slice($dates, 0, self::TRANSACTIONS_PER_STUDENT);
                sort($dates);

                $total = 0;

                foreach ($dates as $date) {
                    // Nominal kelipatan 1.000 antara 1.000 s/d 10.000.
                    $amount = mt_rand(1, 10) * 1000;
                    $total += $amount;

                    Transaction::create([
                        'savings_goal_id' => $goal?->id,
                        'user_id' => $student->id,
                        'type' => 'deposit',
                        'amount' => $amount,
                        'transaction_date' => $date,
                    ]);

                    $created++;
                }

                // Sinkronkan nominal target tabungan aktif (jika ada).
                if ($goal) {
                    $goal->current_amount = $total;
                    $goal->status = $total >= $goal->target_amount ? 'achieved' : 'active';
                    $goal->save();
                }
            }
        });

        $this->command?->info(
            "Transaksi selesai: {$created} setoran untuk {$students->count()} siswa " .
            '(' . self::TRANSACTIONS_PER_STUDENT . ' setoran/siswa), rentang ' .
            self::START_DATE . ' s/d ' . self::END_DATE . '.'
        );
    }

    /**
     * Daftar tanggal hari kerja pada rentang yang diminta.
     *
     * @return array<int, string>
     */
    private function getValidDates(): array
    {
        $dates = [];
        $cursor = Carbon::parse(self::START_DATE)->startOfDay();
        $end = Carbon::parse(self::END_DATE)->startOfDay();

        while ($cursor->lte($end)) {
            $isWeekend = in_array($cursor->dayOfWeekIso, [6, 7], true);
            $isHoliday = in_array($cursor->toDateString(), self::HOLIDAYS, true);

            if (!$isWeekend && !$isHoliday) {
                $dates[] = $cursor->toDateString();
            }

            $cursor->addDay();
        }

        return $dates;
    }
}
