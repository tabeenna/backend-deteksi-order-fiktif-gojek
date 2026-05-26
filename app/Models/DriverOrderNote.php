<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverOrderNote extends Model
{
    protected $fillable = [
        'driver_order_id',
        'note',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DriverOrder::class, 'driver_order_id');
    }
}