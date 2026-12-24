<?php

namespace App\Support;

class MqttTopics
{
    public static function prefix(): string
    {
        return trim((string) config('services.mqtt.prefix', 'smart-savings'), '/');
    }

    public static function test(): string
    {
        return self::prefix().'/test';
    }

    public static function espTest(): string
    {
        return self::prefix().'/esp32/test';
    }

    public static function studentCheck(): string
    {
        return self::prefix().'/student/check';
    }

    public static function deposit(): string
    {
        return self::prefix().'/deposit';
    }

    public static function espResponse(): string
    {
        return self::prefix().'/esp32/response';
    }

    public static function deviceStatus(): string
    {
        return self::prefix().'/esp32/status';
    }

    public static function calibration(): string
    {
        return self::prefix().'/esp32/calibration';
    }

    public static function calibrationStart(): string
    {
        return self::prefix().'/esp32/calibration/start';
    }

    public static function calibrationCancel(): string
    {
        return self::prefix().'/esp32/calibration/cancel';
    }

    public static function calibrationProgress(): string
    {
        return self::prefix().'/esp32/calibration/progress';
    }

    public static function calibrationResult(): string
    {
        return self::prefix().'/esp32/calibration/result';
    }
}
