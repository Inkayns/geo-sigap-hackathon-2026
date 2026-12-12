<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertDispatchLog extends Model
{
    protected $table = 'alert_dispatch_logs';
    public $timestamps = false;

    protected $fillable = [
        'event_ref',
        'hazard_type',
        'citizen_id',
        'zone_id',
        'delivery_mode',
        'channel',
        'target_contact',
        'message_preview',
        'delivery_status',
        'error_message',
    ];
}
