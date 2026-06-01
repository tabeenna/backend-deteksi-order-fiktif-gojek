<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DriverOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'city',
        'status',

        'otp_code',
        'otp_verified_at',

        'birth_date',
        'gender',
        'address',

        'vehicle_type',
        'vehicle_brand',
        'vehicle_model',
        'plate_number',
        'vehicle_year',
        
        'ktp_number',
        'ktp_photo',
        'face_photo',

        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'operational_city',

        'registration_status',
        'driver_status',
        'rating',
        'fictive_order_rate',
        'recent_flag',
        'last_activity',
    ];


    protected $casts = [
        'otp_verified_at' => 'datetime',
        'birth_date' => 'date',
        'rating' => 'decimal:2',
        'fictive_order_rate' => 'decimal:2',
    ];


    public function orders()
    {
        return $this->hasMany(DriverOrder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}