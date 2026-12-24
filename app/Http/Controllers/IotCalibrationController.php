<?php

namespace App\Http\Controllers;

use App\Events\IotCalibrationUpdated;
use App\Models\IotCalibration;
use App\Models\IotCalibrationSession;
use App\Models\IotDevice;
use App\Services\CalibrationService;
use App\Services\MqttPublisher;
use App\Support\MqttTopics;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IotCalibrationController extends Controller
{
    public function __construct(private readonly MqttPublisher $publisher)
    {
    }

    public function index()
    {
        $deviceId = (string) config('services.iot.device_id');
        $device = IotDevice::where('device_id', $deviceId)->first();

        $calibrations = IotCalibration::where('device_id', $deviceId)
            ->get()
            ->keyBy('nominal');

        $sessions = IotCalibrationSession::with('starter')
            ->where('device_id', $deviceId)
            ->latest('id')
            ->limit(10)
            ->get();

        $activeSession = IotCalibrationSession::where('device_id', $deviceId)
            ->whereIn('status', IotCalibrationSession::ACTIVE_STATUSES)
            ->latest('id')
            ->first();

        $nominals = CalibrationService::NOMINALS;
        $allCalibrated = collect($nominals)->every(fn ($nominal) => $calibrations->has($nominal));

        return view('iot.calibration', [
            'deviceId' => $deviceId,
            'device' => $device,
            'deviceOnline' => $device?->isOnline() ?? false,
            'calibrations' => $calibrations,
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'nominals' => $nominals,
            'allCalibrated' => $allCalibrated,
            'samplesRequested' => CalibrationService::SAMPLES_PER_CALIBRATION,
        ]);
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'nominal' => ['required', 'integer', 'in:'.implode(',', CalibrationService::NOMINALS)],
        ]);

        $deviceId = (string) config('services.iot.device_id');
        $device = IotDevice::where('device_id', $deviceId)->first();

        if (!$device || !$device->isOnline()) {
            return response()->json([
                'message' => 'Perangkat IoT sedang offline. Pastikan ESP32 menyala dan terhubung ke MQTT.',
            ], 422);
        }

        $hasActive = IotCalibrationSession::where('device_id', $deviceId)
            ->whereIn('status', IotCalibrationSession::ACTIVE_STATUSES)
            ->exists();

        if ($hasActive) {
            return response()->json([
                'message' => 'Masih ada sesi kalibrasi yang berjalan. Selesaikan atau batalkan dulu.',
            ], 422);
        }

        $session = IotCalibrationSession::create([
            'session_id' => (string) Str::uuid(),
            'device_id' => $deviceId,
            'nominal' => (int) $data['nominal'],
            'status' => IotCalibrationSession::STATUS_PENDING,
            'samples_requested' => CalibrationService::SAMPLES_PER_CALIBRATION,
            'started_by' => $request->user()->id,
            'started_at' => now(),
        ]);

        $published = $this->publisher->publishJson(MqttTopics::calibrationStart(), [
            'type' => 'calibration_start',
            'session_id' => $session->session_id,
            'device_id' => $deviceId,
            'nominal' => $session->nominal,
            'samples' => $session->samples_requested,
        ], false, 1);

        if (!$published) {
            $session->update([
                'status' => IotCalibrationSession::STATUS_FAILED,
                'error' => 'Gagal mengirim perintah ke broker MQTT.',
                'finished_at' => now(),
            ]);

            return response()->json([
                'message' => 'Gagal mengirim perintah ke broker MQTT.',
            ], 500);
        }

        broadcast(new IotCalibrationUpdated([
            'action' => 'started',
            'session_id' => $session->session_id,
            'device_id' => $session->device_id,
            'nominal' => $session->nominal,
            'samples_requested' => $session->samples_requested,
            'message' => 'Perintah kalibrasi dikirim. Letakkan uang di sensor sesuai instruksi di LCD.',
        ]));

        return response()->json([
            'status' => 'ok',
            'session' => [
                'session_id' => $session->session_id,
                'nominal' => $session->nominal,
                'samples_requested' => $session->samples_requested,
            ],
        ]);
    }

    public function cancel(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['required', 'string'],
        ]);

        $session = IotCalibrationSession::where('session_id', $data['session_id'])
            ->whereIn('status', IotCalibrationSession::ACTIVE_STATUSES)
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'Sesi kalibrasi tidak ditemukan atau sudah selesai.',
            ], 404);
        }

        $session->update([
            'status' => IotCalibrationSession::STATUS_CANCELLED,
            'error' => 'Dibatalkan oleh admin.',
            'finished_at' => now(),
        ]);

        $this->publisher->publishJson(MqttTopics::calibrationCancel(), [
            'type' => 'calibration_cancel',
            'session_id' => $session->session_id,
            'device_id' => $session->device_id,
        ], false, 1);

        broadcast(new IotCalibrationUpdated([
            'action' => 'cancelled',
            'session_id' => $session->session_id,
            'device_id' => $session->device_id,
            'nominal' => $session->nominal,
            'message' => 'Kalibrasi dibatalkan.',
        ]));

        return response()->json(['status' => 'ok']);
    }
}
