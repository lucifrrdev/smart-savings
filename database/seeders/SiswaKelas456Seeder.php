<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SiswaKelas456Seeder extends Seeder
{
    /**
     * Tambah 20 siswa untuk masing-masing Kelas 4, 5, dan 6 (total 60 siswa).
     *
     * Username = nama siswa (huruf kecil, tanpa spasi).
     * Password seluruh siswa = Raihan!23
     *
     * Seeder ini idempotent: aman dijalankan ulang tanpa membuat data ganda.
     */
    public function run(): void
    {
        $plainPassword = 'Raihan!23';

        $classes = [
            '4' => [
                'start_date' => '2016-01-01',
                'nisn_prefix' => '0044',
                'names' => [
                    'Ahmad Fauzi',
                    'Bagus Pratama',
                    'Citra Kirana',
                    'Dimas Saputra',
                    'Eka Putri Lestari',
                    'Fajar Nugroho',
                    'Gita Ayu Safitri',
                    'Hendra Wijaya',
                    'Intan Permata',
                    'Joko Susilo',
                    'Kartika Dewi',
                    'Lukman Hakim',
                    'Maya Anggraini',
                    'Naufal Ramadhan',
                    'Oki Setiawan',
                    'Putri Wulandari',
                    'Rizky Maulana',
                    'Sari Melati',
                    'Taufik Hidayat',
                    'Ulfa Nur Aini',
                ],
            ],
            '5' => [
                'start_date' => '2015-01-01',
                'nisn_prefix' => '0055',
                'names' => [
                    'Aditya Pratama',
                    'Bella Safira',
                    'Candra Kurniawan',
                    'Dewi Rahmawati',
                    'Erlangga Putra',
                    'Fitri Handayani',
                    'Galih Permana',
                    'Hana Aprilia',
                    'Irfan Maulana',
                    'Jihan Aulia',
                    'Kevin Ardiansyah',
                    'Lina Marlina',
                    'Muhamad Rizky',
                    'Nabila Zahra',
                    'Oktavia Ramadhani',
                    'Panji Wicaksono',
                    'Qori Amalia',
                    'Reza Fahlevi',
                    'Sinta Bella',
                    'Tegar Firmansyah',
                ],
            ],
            '6' => [
                'start_date' => '2014-01-01',
                'nisn_prefix' => '0066',
                'names' => [
                    'Agus Salim',
                    'Bunga Citra',
                    'Cahyo Nugroho',
                    'Dinda Ayu',
                    'Eko Prasetyo',
                    'Farah Nabila',
                    'Gilang Ramadhan',
                    'Hesti Purwanti',
                    'Iwan Setiawan',
                    'Jelita Putri',
                    'Kurniawan Adi',
                    'Lestari Ningsih',
                    'Maulana Ibrahim',
                    'Nadia Safitri',
                    'Nanda Pratama',
                    'Prasetyo Aji',
                    'Rina Wati',
                    'Samsul Bahri',
                    'Tiara Agustina',
                    'Umar Faruq',
                ],
            ],
        ];

        $created = 0;
        $updated = 0;

        foreach ($classes as $grade => $config) {
            foreach ($config['names'] as $index => $name) {
                $username = strtolower(str_replace(' ', '', $name));
                $nisn = $config['nisn_prefix'] . str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT);
                $birthDate = Carbon::parse($config['start_date'])->addDays($index * 17)->format('Y-m-d');

                $user = User::updateOrCreate(
                    ['username' => $username],
                    [
                        'name' => $name,
                        'class' => 'Kelas ' . $grade,
                        'nisn' => $nisn,
                        'birth_date' => $birthDate,
                        'role' => 'siswa',
                        'password' => $plainPassword,
                    ]
                );

                $user->wasRecentlyCreated ? $created++ : $updated++;
            }
        }

        $this->command?->info("Siswa Kelas 4-6 selesai: {$created} dibuat, {$updated} diperbarui (total 60 siswa).");
    }
}
