<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotDevice extends Model
{
    protected $fillable = [
        'device_id',
        'name',
        'state',
        'ip',
        'rssi',
        'firmware_version',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'rssi' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function isOnline(int $thresholdSeconds = 35): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subSeconds($thresholdSeconds));
    }
}
