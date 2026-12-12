<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PopulationZone extends Model
{
    protected $table = 'population_zones';
    public $timestamps = false;

    protected $fillable = [
        'zone_code',
        'zone_category',
        'kecamatan',
        'desa',
        'kab_kota',
        'provinsi',
        'latitude',
        'longitude',
        'total_penduduk',
        'jumlah_kk',
        'kelompok_rentan',
        'titik_kumpul_resmi',
        'titik_kumpul_lat',
        'titik_kumpul_lng',
        'kapasitas_pengungsi',
        'gunung_referensi',
        'jarak_gunung_km',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'total_penduduk' => 'integer',
        'jumlah_kk' => 'integer',
        'kelompok_rentan' => 'integer',
        'titik_kumpul_lat' => 'float',
        'titik_kumpul_lng' => 'float',
        'kapasitas_pengungsi' => 'integer',
        'jarak_gunung_km' => 'float',
    ];

    public function citizens(): HasMany
    {
        return $this->hasMany(CitizenRegistry::class, 'zone_id');
    }
}
