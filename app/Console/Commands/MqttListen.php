<?php

namespace App\Console\Commands;

use App\Events\IotCalibrationUpdated;
use App\Events\IotDeviceUpdated;
use App\Events\IotTestMessage;
use App\Models\IotCalibrationSession;
use App\Models\IotDevice;
use App\Models\User;
use App\Services\CalibrationService;
use App\Services\DepositService;
use App\Support\MqttTopics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttListen extends Command
{
    protected $signature = 'iot:listen';

    protected $description = 'Subscribe ke broker MQTT Smart Savings dan teruskan event ke Laravel Reverb';

    public function handle(DepositService $depositService, CalibrationService $calibrationService): int
    {
        $host = (string) config('services.mqtt.host');
        $port = (int) config('services.mqtt.port');
        $baseClientId = (string) config('services.mqtt.client_id');

        while (true) {
            try {
                $clientId = $baseClientId.'-'.substr(md5(uniqid('', true)), 0, 6);
                $mqtt = new MqttClient($host, $port, $clientId);
                $settings = (new ConnectionSettings())
                    ->setKeepAliveInterval(30)
                    ->setConnectTimeout(5)
                    ->setReconnectAutomatically(false);

                $mqtt->connect($settings, true);
                $this->info("[MQTT] Terhubung ke {$host}:{$port} (client {$clientId})");

                $this->registerHandlers($mqtt, $depositService, $calibrationService);

                $mqtt->loop(true);
            } catch (\Throwable $e) {
                $this->error('[MQTT] Error: '.$e->getMessage().' (coba lagi 3 detik)');
                Log::warning('[MQTT] '.$e->getMessage());
                sleep(3);
            }
        }
    }

    private function registerHandlers(
        MqttClient $mqtt,
        DepositService $depositService,
        CalibrationService $calibrationService
    ): void {
        $mqtt->subscribe(MqttTopics::test(), function (string $topic, string $message) use ($mqtt): void {
            $payload = json_decode($message, true);
            $text = is_array($payload) && array_key_exists('message', $payload)
                ? (string) $payload['message']
                : $message;

            $this->info("[MQTT] test diterima: {$text}");
            $this->broadcastSafely(new IotTestMessage($text, $topic, now()->toDateTimeString()));
        }, 0);

        $mqtt->subscribe(MqttTopics::studentCheck(), function (string $topic, string $message) use ($mqtt): void {
            $payload = json_decode($message, true);
            if (!is_array($payload)) {
                $this->warn("[MQTT] student.check payload bukan JSON valid: {$message}");
                return;
            }

            $requestId = $payload['request_id'] ?? null;
            $nisn = trim((string) ($payload['nisn'] ?? ''));
            $this->info("[MQTT] student.check nisn={$nisn}");

            $user = $nisn !== ''
                ? User::where('nisn', $nisn)->where('role', 'siswa')->first()
                : null;

            if (!$user) {
                $this->publishJson($mqtt, MqttTopics::espResponse(), [
                    'type' => 'student_check',
                    'request_id' => $requestId,
                    'status' => 'not_found',
                    'message' => 'Siswa dengan NISN tersebut tidak ditemukan.',
                ]);
                return;
            }

            $this->publishJson($mqtt, MqttTopics::espResponse(), [
                'type' => 'student_check',
                'request_id' => $requestId,
                'status' => 'ok',
                'nisn' => $nisn,
                'nama' => $user->name,
                'kelas' => $user->class,
            ]);
        }, 0);

        $mqtt->subscribe(MqttTopics::deposit(), function (string $topic, string $message) use ($mqtt, $depositService): void {
            $payload = json_decode($message, true);
            $requestId = is_array($payload) ? ($payload['request_id'] ?? null) : null;

            if (!is_array($payload)) {
                $this->warn("[MQTT] deposit: payload bukan JSON valid: {$message}");
                return;
            }

            $validator = Validator::make($payload, [
                'nisn' => ['required', 'string'],
                'amount' => ['required', 'integer', 'in:1000,2000,5000,10000'],
                'request_id' => ['nullable', 'string', 'max:100'],
            ]);

            if ($validator->fails()) {
                $this->warn('[MQTT] deposit ditolak: '.implode(' ', $validator->errors()->all()));
                $this->publishJson($mqtt, MqttTopics::espResponse(), [
                    'type' => 'deposit',
                    'request_id' => $requestId,
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                ]);
                return;
            }

            try {
                $data = $depositService->deposit(
                    (string) $payload['nisn'],
                    (int) $payload['amount'],
                    isset($payload['request_id']) && $payload['request_id'] !== ''
                        ? (string) $payload['request_id']
                        : null
                );
                $this->info("[MQTT] deposit tersimpan: {$data['nama']} Rp{$data['nominal_ditabung']} (trx #{$data['transaction_id']})");

                $this->publishJson($mqtt, MqttTopics::espResponse(), [
                    'type' => 'deposit',
                    'request_id' => $requestId,
                    'status' => 'ok',
                    'transaction_id' => $data['transaction_id'],
                    'nama' => $data['nama'],
                    'kelas' => $data['kelas'],
                    'nominal_ditabung' => $data['nominal_ditabung'],
                    'total_tabungan' => $data['total_tabungan'],
                ]);
            } catch (\Throwable $e) {
                $this->warn('[MQTT] deposit gagal: '.$e->getMessage());
                $this->publishJson($mqtt, MqttTopics::espResponse(), [
                    'type' => 'deposit',
                    'request_id' => $requestId,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ]);
            }
        }, 1);

        $mqtt->subscribe(MqttTopics::deviceStatus(), function (string $topic, string $message): void {
            $payload = json_decode($message, true);
            if (!is_array($payload)) {
                return;
            }

            $deviceId = (string) ($payload['device_id'] ?? config('services.iot.device_id'));
            $device = IotDevice::updateOrCreate(
                ['device_id' => $deviceId],
                [
                    'state' => isset($payload['state']) ? (string) $payload['state'] : null,
                    'ip' => isset($payload['ip']) ? (string) $payload['ip'] : null,
                    'rssi' => isset($payload['rssi']) ? (int) $payload['rssi'] : null,
                    'firmware_version' => isset($payload['firmware_version']) ? (string) $payload['firmware_version'] : null,
                    'last_seen_at' => now(),
                ]
            );

            $this->broadcastSafely(new IotDeviceUpdated([
                'device_id' => $device->device_id,
                'online' => true,
                'state' => $device->state,
                'ip' => $device->ip,
                'rssi' => $device->rssi,
                'last_seen_at' => $device->last_seen_at?->toDateTimeString(),
            ]));
        }, 0);

        $mqtt->subscribe(MqttTopics::calibrationProgress(), function (string $topic, string $message): void {
            $payload = json_decode($message, true);
            if (!is_array($payload)) {
                return;
            }

            $session = $this->findSession($payload['session_id'] ?? null);
            if (!$session) {
                return;
            }

            if ($session->status === IotCalibrationSession::STATUS_PENDING) {
                $session->update(['status' => IotCalibrationSession::STATUS_IN_PROGRESS]);
            }

            $sample = isset($payload['sample']) ? (int) $payload['sample'] : null;
            $of = isset($payload['of']) ? (int) $payload['of'] : $session->samples_requested;
            $stage = isset($payload['stage']) ? (string) $payload['stage'] : 'sampling';
            $message = isset($payload['message']) ? (string) $payload['message'] : null;

            $this->info("[MQTT] kalibrasi progress {$session->nominal}: {$stage} {$sample}/{$of}");

            $this->broadcastSafely(new IotCalibrationUpdated([
                'action' => 'progress',
                'session_id' => $session->session_id,
                'device_id' => $session->device_id,
                'nominal' => $session->nominal,
                'stage' => $stage,
                'sample' => $sample,
                'of' => $of,
                'message' => $message,
            ]));
        }, 0);

        $mqtt->subscribe(MqttTopics::calibrationResult(), function (string $topic, string $message) use ($mqtt, $calibrationService): void {
            $payload = json_decode($message, true);
            if (!is_array($payload)) {
                $this->warn("[MQTT] calibration.result payload bukan JSON valid: {$message}");
                return;
            }

            $session = $this->findSession($payload['session_id'] ?? null);
            if (!$session) {
                $this->warn('[MQTT] calibration.result: session tidak ditemukan.');
                return;
            }

            if (!in_array($session->status, IotCalibrationSession::ACTIVE_STATUSES, true)) {
                $this->warn("[MQTT] calibration.result diabaikan, status session: {$session->status}");
                return;
            }

            try {
                $error = $payload['error'] ?? null;
                if (is_string($error) && $error !== '') {
                    throw new \RuntimeException($error);
                }

                $calibrationService->processResult($session, $payload['samples'] ?? []);
                $snapshot = json_decode($calibrationService->snapshotJson($session->device_id), true);

                $mqtt->publish(
                    MqttTopics::calibration(),
                    json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    0,
                    true
                );
                $this->info("[MQTT] kalibrasi {$session->nominal} tersimpan & dikirim balik ke ESP32 (retained).");
            } catch (\Throwable $e) {
                $session->update([
                    'status' => IotCalibrationSession::STATUS_FAILED,
                    'error' => $e->getMessage(),
                    'finished_at' => now(),
                ]);
                $this->warn('[MQTT] kalibrasi gagal: '.$e->getMessage());
                $this->broadcastSafely(new IotCalibrationUpdated([
                    'action' => 'failed',
                    'session_id' => $session->session_id,
                    'device_id' => $session->device_id,
                    'nominal' => $session->nominal,
                    'message' => $e->getMessage(),
                ]));
            }
        }, 0);
    }

    private function findSession(mixed $sessionId): ?IotCalibrationSession
    {
        if (!is_string($sessionId) || $sessionId === '') {
            return null;
        }

        return IotCalibrationSession::where('session_id', $sessionId)->first();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function publishJson(MqttClient $mqtt, string $topic, array $payload, bool $retain = false): void
    {
        $mqtt->publish(
            $topic,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            0,
            $retain
        );
    }

    private function broadcastSafely(object $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $e) {
            $this->warn('[MQTT] broadcast gagal: '.$e->getMessage());
        }
    }
}
