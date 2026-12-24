<?php

namespace App\Http\Controllers;

use App\Services\DepositService;
use Illuminate\Http\Request;

class IoTController extends Controller
{
    public function deposit(Request $request, DepositService $depositService)
    {
        $request->validate([
            'nisn' => ['required', 'string'],
            'amount' => ['required', 'integer', 'in:1000,2000,5000,10000'],
            'request_id' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $data = $depositService->deposit(
                (string) $request->nisn,
                (int) $request->amount,
                $request->filled('request_id') ? (string) $request->request_id : null
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Uang berhasil ditabung!',
            'data' => [
                'nama' => $data['nama'],
                'kelas' => $data['kelas'],
                'nominal_ditabung' => $data['nominal_ditabung'],
                'total_tabungan' => $data['total_tabungan'],
            ],
        ], 200);
    }
}
