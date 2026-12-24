<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotCalibration extends Model
{
    protected $fillable = [
        'device_id',
        'nominal',
        'sample_count',
        'avg_r',
        'avg_g',
        'avg_b',
        'avg_c',
        'ratio_r',
        'ratio_g',
        'ratio_b',
        'tolerance',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'sample_count' => 'integer',
            'avg_r' => 'float',
            'avg_g' => 'float',
            'avg_b' => 'float',
            'avg_c' => 'float',
            'ratio_r' => 'float',
            'ratio_g' => 'float',
            'ratio_b' => 'float',
            'tolerance' => 'float',
        ];
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
