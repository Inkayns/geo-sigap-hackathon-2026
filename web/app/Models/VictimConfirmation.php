<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VictimConfirmation extends Model
{
    protected $table = 'victim_confirmations';
    public $timestamps = false;

    protected $fillable = [
        'beacon_uid',
        'reporter_name',
        'phone',
        'email',
        'condition_status',
        'injured_count',
        'casualty_count',
        'latitude',
        'longitude',
        'location_label',
        'notes',
        'event_level',
        'event_title',
        'source_platform',
    ];

    protected $casts = [
        'injured_count' => 'integer',
        'casualty_count' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'event_level' => 'integer',
    ];
}
