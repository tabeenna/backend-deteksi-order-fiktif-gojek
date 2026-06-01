<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverOrderStatusLog extends Model
{
    protected $fillable = [
        'driver_order_id',
        'status',
        'logged_at',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DriverOrder::class, 'driver_order_id');
    }
}