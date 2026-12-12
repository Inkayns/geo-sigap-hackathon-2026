<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenRegistry extends Model
{
    protected $table = 'citizens_registry';
    public $timestamps = false;

    protected $fillable = [
        'zone_id',
        'nama_lengkap',
        'nik_masked',
        'no_wa',
        'email',
        'kategori_rentan',
        'is_verified_live',
        'is_active',
    ];

    protected $casts = [
        'zone_id' => 'integer',
        'is_verified_live' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(PopulationZone::class, 'zone_id');
    }
}
