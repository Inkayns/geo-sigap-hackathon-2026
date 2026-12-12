<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiUsageLog extends Model
{
    protected $table = 'api_usage_logs';
    public $timestamps = false;

    protected $fillable = [
        'method',
        'endpoint',
        'query_string',
        'status_code',
        'duration_ms',
        'ip_address',
        'source_type',
        'user_agent',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'duration_ms' => 'integer',
    ];
}
