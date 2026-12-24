<?php

namespace App\Services;

use App\Events\DepositReceived;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DepositService
{
    /**
     * Simpan setoran siswa dan broadcast event realtime (bila Reverb aktif).
     *
     * @return array{nama: string, kelas: string, nominal_ditabung: int, total_tabungan: int, transaction_id: int}
     *
     * @throws \RuntimeException bila NISN tidak ditemukan
     */
    public function deposit(string $nisn, int $amount, ?string $requestId = null): array
    {
        $user = User::where('nisn', $nisn)->first();

        if (!$user) {
            throw new \RuntimeException('Siswa dengan NISN tersebut tidak ditemukan.');
        }

        // Idempotency: request yang sama tidak boleh mencatat transaksi dobel.
        if ($requestId !== null && $requestId !== '') {
            $existing = Transaction::where('iot_request_id', $requestId)->first();
            if ($existing) {
                return $this->buildResult($user, (int) $existing->amount, $existing->id);
            }
        }

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $amount,
            'transaction_date' => Carbon::today(),
            'iot_request_id' => ($requestId !== null && $requestId !== '') ? $requestId : null,
        ]);

        $result = $this->buildResult($user, $amount, $transaction->id);

        try {
            broadcast(new DepositReceived([
                'nama' => $result['nama'],
                'kelas' => $result['kelas'],
                'nominal_ditabung' => $result['nominal_ditabung'],
                'total_tabungan' => $result['total_tabungan'],
                'nisn' => $nisn,
                'transaction_id' => $transaction->id,
                'waktu' => now()->toDateTimeString(),
            ]));
        } catch (\Throwable $e) {
            // Jangan gagalkan penyimpanan hanya karena server WebSocket mati.
            Log::warning('[IoT] Gagal broadcast DepositReceived: '.$e->getMessage());
        }

        return $result;
    }

    /**
     * @return array{nama: string, kelas: string, nominal_ditabung: int, total_tabungan: int, transaction_id: int}
     */
    private function buildResult(User $user, int $amount, int $transactionId): array
    {
        $totalSavings = Transaction::where('user_id', $user->id)
            ->where('type', 'deposit')
            ->sum('amount');

        return [
            'nama' => $user->name,
            'kelas' => $user->class,
            'nominal_ditabung' => $amount,
            'total_tabungan' => (int) $totalSavings,
            'transaction_id' => $transactionId,
        ];
    }
}
