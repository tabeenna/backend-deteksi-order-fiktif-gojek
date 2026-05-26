<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverOrderReport extends Model
{
    protected $fillable = [
        'driver_order_id',
        'report_code',
        'reason',
        'status',
        'reported_at',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DriverOrder::class, 'driver_order_id');
    }
}