<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SarBeacon extends Model
{
    protected $table = 'sar_beacons';
    public $timestamps = false;

    protected $fillable = [
        'beacon_uid',
        'source_platform',
        'user_label',
        'device_info',
        'event_id',
        'event_title',
        'hazard_type',
        'last_lat',
        'last_lng',
        'location_label',
        'accuracy_m',
        'battery_pct',
        'schedule_mode',
        'alarm_phase',
        'status',
        'notes',
        'triggered_at',
        'last_heartbeat_at',
        'escalated_at',
        'dismissed_at',
    ];

    protected $casts = [
        'last_lat' => 'float',
        'last_lng' => 'float',
        'accuracy_m' => 'integer',
        'battery_pct' => 'integer',
        'alarm_phase' => 'integer',
    ];
}
