<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
                ], 401);
                }

        $driver = $user->driver ?? null;

        return response()->json([
            'message' => 'Data dashboard driver berhasil diambil.',
            'data' => [
                'driver' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'city' => $driver->operational_city ?? 'Malang',
                    'status' => $driver->status ?? 'active',
                ],

                'summary' => [
                    'today_earning' => 342500,
                    'completed_orders' => 14,
                    'incentive' => 50000,
                    'acceptance_rate' => 98,
                    'rating' => 5.0,
                    'active_time' => '04:12',
                    'cancellation_rate' => 0,
                ],

                'bonus' => [
                    'current_points' => 80,
                    'target_points' => 100,
                    'remaining_points' => 20,
                    'bonus_amount' => 100000,
                    'progress_percent' => 80,
                ],

                'activities' => [
                    [
                        'id' => 'ACT-001',
                        'service' => 'GoRide',
                        'title' => 'Pesanan Selesai',
                        'detail' => 'Lowokwaru ke Klojen',
                        'amount' => 24000,
                        'time' => '14:20',
                        'status' => 'Selesai',
                        'risk' => 'Rendah',
                    ],
                    [
                        'id' => 'ACT-002',
                        'service' => 'GoFood',
                        'title' => 'Pesanan Selesai',
                        'detail' => 'Suhat ke Dinoyo',
                        'amount' => 18500,
                        'time' => '13:45',
                        'status' => 'Selesai',
                        'risk' => 'Sedang',
                    ],
                    [
                        'id' => 'ACT-003',
                        'service' => 'GoSend',
                        'title' => 'Pesanan Selesai',
                        'detail' => 'Blimbing ke Klojen',
                        'amount' => 32000,
                        'time' => '12:10',
                        'status' => 'Selesai',
                        'risk' => 'Rendah',
                    ],
                ],

                'fraud_detection' => [
                    'status' => 'Aktif',
                    'total_analyzed' => 3,
                    'low_risk' => 1,
                    'medium_risk' => 1,
                    'high_risk' => 1,
                    'auto_cancel' => 1,
                ],

                'recommendations' => [
                    [
                        'number' => 1,
                        'title' => 'Prioritaskan Area Lowokwaru',
                        'short_desc' => 'Lowokwaru memiliki permintaan tertinggi saat ini.',
                        'desc' => 'Sistem menyarankan driver tetap aktif di Lowokwaru karena area kampus, kos, dan kuliner memiliki order paling tinggi.',
                    ],
                    [
                        'number' => 2,
                        'title' => 'Cek Order Risiko Sedang',
                        'short_desc' => 'Pastikan customer benar melalui OTP dan QR.',
                        'desc' => 'Order risiko sedang tetap bisa dilanjutkan, tetapi perlu OTP customer dan scan QR saat serah terima.',
                    ],
                    [
                        'number' => 3,
                        'title' => 'Kejar Bonus Harian',
                        'short_desc' => 'Tinggal 20 poin lagi untuk bonus Rp 100.000.',
                        'desc' => 'Driver sudah mencapai 80 poin. Sisa 20 poin lagi untuk membuka bonus tambahan.',
                    ],
                ],

                'busy_areas' => [
    'Lowokwaru' => [
        'level' => 'Sangat Ramai',
        'orders' => '32 order tersedia',
        'dominant' => 'GoFood dan GoRide',
        'note' => 'Area kampus, kos, dan kuliner sedang ramai. Cocok untuk driver yang ingin mengejar order cepat dan bonus harian.',
        'lat' => -7.9526,
        'lng' => 112.6118,
    ],
    'Klojen' => [
        'level' => 'Ramai',
        'orders' => '24 order tersedia',
        'dominant' => 'GoRide dan GoSend',
        'note' => 'Area pusat kota dan perkantoran memiliki permintaan stabil, terutama pada jam berangkat dan pulang kerja.',
        'lat' => -7.9819,
        'lng' => 112.6300,
    ],
    'Blimbing' => [
        'level' => 'Ramai',
        'orders' => '21 order tersedia',
        'dominant' => 'GoFood',
        'note' => 'Area permukiman dan pusat kuliner cukup aktif, terutama untuk pesanan makanan.',
        'lat' => -7.9366,
        'lng' => 112.6478,
    ],
    'Sukun' => [
        'level' => 'Sedang',
        'orders' => '15 order tersedia',
        'dominant' => 'GoRide',
        'note' => 'Permintaan order masih stabil, tetapi tidak sepadat area kampus dan pusat kota.',
        'lat' => -7.9994,
        'lng' => 112.6142,
    ],
],
            ],
        ]);
    }
}