<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotCalibrationSession extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public const ACTIVE_STATUSES = [self::STATUS_PENDING, self::STATUS_IN_PROGRESS];

    protected $fillable = [
        'session_id',
        'device_id',
        'nominal',
        'status',
        'samples_requested',
        'samples',
        'result',
        'error',
        'started_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'samples_requested' => 'integer',
            'samples' => 'array',
            'result' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by');
    }
}
