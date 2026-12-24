<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class IoTController extends Controller
{
    public function deposit(Request $request)
    {
        $request->validate([
            'nisn' => ['required', 'string'],
            'amount' => ['required', 'integer', 'in:1000,2000,5000,10000'],
        ]);

        $user = User::where('nisn', $request->nisn)->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Siswa dengan NISN tersebut tidak ditemukan.'
            ], 404);
        }

        Transaction::create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $request->amount,
            'transaction_date' => Carbon::today()
        ]);

        $totalSavings = Transaction::where('user_id', $user->id)
            ->where('type', 'deposit')
            ->sum('amount');

        return response()->json([
            'status' => 'success',
            'message' => 'Uang berhasil ditabung!',
            'data' => [
                'nama' => $user->name,
                'kelas' => $user->class,
                'nominal_ditabung' => (int) $request->amount,
                'total_tabungan' => (int) $totalSavings,
            ]
        ], 200);
    }
}
