<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IotFunction extends Model
{
    protected $table = 'iot_functions';

    protected $fillable = [
        'kode_fungsi',
        'nama_fungsi',
        'deskripsi',
        'butuh_kartu_terdaftar',
        'is_active',
    ];

    protected $casts = [
        'butuh_kartu_terdaftar' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function devices()
    {
        return $this->hasMany(IotDevice::class, 'id_fungsi');
    }
}
