<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotDevice extends Model
{
    protected $table = 'iot_devices';

    protected $fillable = [
        'device_id',
        'nama_device',
        'lokasi',
        'id_fungsi',
        'ip_address',
        'is_active',
        'last_seen_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function fungsi()
    {
        return $this->belongsTo(IotFunction::class, 'id_fungsi');
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(20));
    }
}
