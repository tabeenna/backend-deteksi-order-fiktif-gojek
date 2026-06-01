<?php

namespace Database\Seeders;

use App\Models\Driver;
use Illuminate\Database\Seeder;

class DriverFleetSeeder extends Seeder
{
    public function run(): void
    {
        $profiles = [
            [
                'driver_status'      => 'on_trip',
                'rating'             => 4.92,
                'fictive_order_rate' => 0.8,
                'recent_flag'        => 'No flags in last 48h',
                'last_activity'      => 'Just active',
            ],
            [
                'driver_status'      => 'available',
                'rating'             => 3.15,
                'fictive_order_rate' => 24.5,
                'recent_flag'        => 'No flags in last 24h',
                'last_activity'      => '2 hours ago',
            ],
            [
                'driver_status'      => 'available',
                'rating'             => 4.88,
                'fictive_order_rate' => 4.2,
                'recent_flag'        => 'Rapid pickup anomaly (2h ago)',
                'last_activity'      => '35 minutes ago',
            ],
        ];

        $drivers = Driver::all();

        foreach ($drivers as $index => $driver) {
            $profile = $profiles[$index % count($profiles)];
            $driver->update($profile);
        }
    }
}
