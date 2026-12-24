<?php

namespace App\Services;

use App\Events\IotCalibrationUpdated;
use App\Models\IotCalibration;
use App\Models\IotCalibrationSession;
use RuntimeException;

class CalibrationService
{
    public const NOMINALS = [1000, 2000, 5000, 10000];
    public const SAMPLES_PER_CALIBRATION = 8;
    public const MIN_TOLERANCE = 0.03;

    /**
     * Proses sampel mentah dari ESP32, simpan kalibrasi, broadcast event selesai.
     *
     * @param array<int, array<string, mixed>> $samples
     */
    public function processResult(IotCalibrationSession $session, array $samples): IotCalibration
    {
        if (count($samples) < 2) {
            throw new RuntimeException('Sampel kalibrasi kurang (minimal 2 sampel).');
        }

        $rows = [];
        foreach ($samples as $sample) {
            if (!is_array($sample)) {
                throw new RuntimeException('Format sampel tidak valid.');
            }
            $r = (float) ($sample['r'] ?? 0);
            $g = (float) ($sample['g'] ?? 0);
            $b = (float) ($sample['b'] ?? 0);
            $c = (float) ($sample['c'] ?? 0);

            if ($c <= 0.0 || $r <= 0.0 || $g <= 0.0 || $b <= 0.0) {
                throw new RuntimeException('Nilai frekuensi sampel harus lebih dari 0.');
            }

            $rows[] = [
                'r' => $r,
                'g' => $g,
                'b' => $b,
                'c' => $c,
                'rr' => $r / $c,
                'rg' => $g / $c,
                'rb' => $b / $c,
            ];
        }

        $count = count($rows);
        $avgR = array_sum(array_column($rows, 'r')) / $count;
        $avgG = array_sum(array_column($rows, 'g')) / $count;
        $avgB = array_sum(array_column($rows, 'b')) / $count;
        $avgC = array_sum(array_column($rows, 'c')) / $count;
        $ratioR = array_sum(array_column($rows, 'rr')) / $count;
        $ratioG = array_sum(array_column($rows, 'rg')) / $count;
        $ratioB = array_sum(array_column($rows, 'rb')) / $count;

        $maxDistance = 0.0;
        foreach ($rows as $row) {
            $distance = sqrt(
                ($row['rr'] - $ratioR) ** 2 +
                ($row['rg'] - $ratioG) ** 2 +
                ($row['rb'] - $ratioB) ** 2
            );
            $maxDistance = max($maxDistance, $distance);
        }

        $tolerance = round(max(self::MIN_TOLERANCE, $maxDistance * 1.5), 4);

        $calibration = IotCalibration::updateOrCreate(
            [
                'device_id' => $session->device_id,
                'nominal' => $session->nominal,
            ],
            [
                'sample_count' => $count,
                'avg_r' => round($avgR, 2),
                'avg_g' => round($avgG, 2),
                'avg_b' => round($avgB, 2),
                'avg_c' => round($avgC, 2),
                'ratio_r' => round($ratioR, 5),
                'ratio_g' => round($ratioG, 5),
                'ratio_b' => round($ratioB, 5),
                'tolerance' => $tolerance,
                'updated_by' => $session->started_by,
            ]
        );

        $result = $this->calibrationToArray($calibration);

        $session->update([
            'status' => IotCalibrationSession::STATUS_COMPLETED,
            'samples' => $samples,
            'result' => $result,
            'error' => null,
            'finished_at' => now(),
        ]);

        broadcast(new IotCalibrationUpdated([
            'action' => 'completed',
            'session_id' => $session->session_id,
            'device_id' => $session->device_id,
            'nominal' => $session->nominal,
            'calibration' => $result,
            'message' => 'Kalibrasi Rp '.number_format($session->nominal, 0, ',', '.').' berhasil disimpan.',
        ]));

        return $calibration;
    }

    /**
     * Snapshot kalibrasi aktif untuk dikirim ke ESP32 (retained MQTT).
     *
     * @return array<string, mixed>
     */
    public function snapshot(string $deviceId): array
    {
        $items = IotCalibration::where('device_id', $deviceId)
            ->orderBy('nominal')
            ->get()
            ->map(fn (IotCalibration $cal) => [
                'nominal' => $cal->nominal,
                'r' => $cal->ratio_r,
                'g' => $cal->ratio_g,
                'b' => $cal->ratio_b,
                'tolerance' => $cal->tolerance,
            ])
            ->values()
            ->all();

        return [
            'type' => 'calibration',
            'device_id' => $deviceId,
            'items' => $items,
        ];
    }

    public function snapshotJson(string $deviceId): string
    {
        return json_encode($this->snapshot($deviceId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return array<string, mixed>
     */
    public function calibrationToArray(IotCalibration $cal): array
    {
        return [
            'id' => $cal->id,
            'device_id' => $cal->device_id,
            'nominal' => $cal->nominal,
            'sample_count' => $cal->sample_count,
            'avg_r' => $cal->avg_r,
            'avg_g' => $cal->avg_g,
            'avg_b' => $cal->avg_b,
            'avg_c' => $cal->avg_c,
            'ratio_r' => $cal->ratio_r,
            'ratio_g' => $cal->ratio_g,
            'ratio_b' => $cal->ratio_b,
            'tolerance' => $cal->tolerance,
            'updated_at' => $cal->updated_at?->toDateTimeString(),
        ];
    }
}
