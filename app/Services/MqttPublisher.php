<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttPublisher
{
    /**
     * Publish satu pesan MQTT dengan koneksi singkat.
     */
    public function publish(string $topic, string $payload, bool $retain = false, int $qos = 0): bool
    {
        $host = (string) config('services.mqtt.host');
        $port = (int) config('services.mqtt.port');
        $clientId = (string) config('services.mqtt.client_id').'-pub-'.substr(md5(uniqid('', true)), 0, 6);

        try {
            $mqtt = new MqttClient($host, $port, $clientId);
            $settings = (new ConnectionSettings())
                ->setConnectTimeout(3)
                ->setKeepAliveInterval(10)
                ->setReconnectAutomatically(false);

            $mqtt->connect($settings, true);
            $mqtt->publish($topic, $payload, $qos, $retain);
            $mqtt->disconnect();

            return true;
        } catch (\Throwable $e) {
            Log::warning("[MQTT] publish {$topic} gagal: ".$e->getMessage());

            return false;
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function publishJson(string $topic, array $payload, bool $retain = false, int $qos = 0): bool
    {
        return $this->publish(
            $topic,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $retain,
            $qos
        );
    }
}
