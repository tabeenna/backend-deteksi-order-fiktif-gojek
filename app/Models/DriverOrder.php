<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DriverOrder extends Model
{
    protected $fillable = [
        'order_code',
        'driver_id',
        'service',
        'customer_name',
        'customer_phone',
        'pickup',
        'pickup_note',
        'pickup_lat',
        'pickup_lng',
        'destination',
        'destination_note',
        'destination_lat',
        'destination_lng',
        'driver_lat',
        'driver_lng',
        'fare_amount',
        'distance',
        'eta_pickup',
        'eta_destination',
        'risk_score',
        'risk_level',
        'status',
        'account_age',
        'cancel_rate',
        'payment_method',
        'recommendation',
        'indicators',
        'route_coords',
    ];

    protected $casts = [
        'indicators' => 'array',
        'route_coords' => 'array',
        'pickup_lat' => 'float',
        'pickup_lng' => 'float',
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'driver_lat' => 'float',
        'driver_lng' => 'float',
    ];

    public function chats(): HasMany
    {
        return $this->hasMany(DriverOrderChat::class);
    }

    public function note(): HasOne
    {
        return $this->hasOne(DriverOrderNote::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DriverOrderReport::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(DriverOrderStatusLog::class);
    }
}