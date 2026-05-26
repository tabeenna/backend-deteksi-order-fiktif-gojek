<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\DriverOrder;
use App\Models\DriverOrderChat;
use Illuminate\Database\Seeder;

class DriverOrderSeeder extends Seeder
{
    public function run(): void
    {
        $driver = Driver::query()->first();

        $orders = [
            [
                'order_code' => 'ORD-001',
                'service' => 'GoRide',
                'customer_name' => 'Raka Pratama',
                'customer_phone' => '+62 812-1100-2211',
                'pickup' => 'Mall Olympic Garden',
                'pickup_note' => 'Pintu utama dekat lobby barat',
                'pickup_lat' => -7.9797,
                'pickup_lng' => 112.6215,
                'destination' => 'Universitas Brawijaya',
                'destination_note' => 'Gerbang Veteran',
                'destination_lat' => -7.9526,
                'destination_lng' => 112.6118,
                'driver_lat' => -7.9850,
                'driver_lng' => 112.6200,
                'fare_amount' => 24000,
                'distance' => '4.2 km',
                'eta_pickup' => '6 menit',
                'eta_destination' => '14 menit',
                'risk_score' => 22,
                'risk_level' => 'Rendah',
                'status' => 'Aman',
                'account_age' => '1 tahun 4 bulan',
                'cancel_rate' => '2%',
                'payment_method' => 'GoPay',
                'recommendation' => 'Order dapat disetujui karena indikator risiko rendah dan pola pemesanan normal.',
                'indicators' => [
                    'Akun aktif lebih dari 1 tahun',
                    'Riwayat pembatalan rendah',
                    'Lokasi penjemputan normal',
                    'Metode pembayaran terverifikasi',
                ],
                'route_coords' => [
                    [-7.9850, 112.6200],
                    [-7.9797, 112.6215],
                    [-7.9705, 112.6195],
                    [-7.9612, 112.6165],
                    [-7.9526, 112.6118],
                ],
                'chat' => 'Halo kak, saya tunggu di titik jemput ya.',
            ],
            [
                'order_code' => 'ORD-002',
                'service' => 'GoFood',
                'customer_name' => 'User Baru',
                'customer_phone' => '+62 813-9090-8821',
                'pickup' => 'Restoran Cepat Saji',
                'pickup_note' => 'Ambil pesanan di kasir online order',
                'pickup_lat' => -7.9448,
                'pickup_lng' => 112.6160,
                'destination' => 'Alamat Customer',
                'destination_note' => 'QR customer discan saat makanan diserahkan',
                'destination_lat' => -7.9568,
                'destination_lng' => 112.6075,
                'driver_lat' => -7.9395,
                'driver_lng' => 112.6202,
                'fare_amount' => 18500,
                'distance' => '2.1 km',
                'eta_pickup' => '5 menit',
                'eta_destination' => '9 menit',
                'risk_score' => 58,
                'risk_level' => 'Sedang',
                'status' => 'Perlu Verifikasi Customer',
                'account_age' => '3 hari',
                'cancel_rate' => '18%',
                'payment_method' => 'Tunai',
                'recommendation' => 'Order perlu verifikasi customer. OTP dikirim ke customer terlebih dahulu, lalu QR discan saat driver sudah sampai dan akan menyerahkan makanan.',
                'indicators' => [
                    'Akun baru dibuat',
                    'Alamat tujuan perlu dipastikan',
                    'Riwayat transaksi masih sedikit',
                    'Perlu OTP customer dan scan QR saat serah terima makanan',
                ],
                'route_coords' => [
                    [-7.9395, 112.6202],
                    [-7.9448, 112.6160],
                    [-7.9493, 112.6124],
                    [-7.9531, 112.6095],
                    [-7.9568, 112.6075],
                ],
                'chat' => 'Halo kak, nanti kalau sudah dekat kabari ya.',
            ],
            [
                'order_code' => 'ORD-003',
                'service' => 'GoRide',
                'customer_name' => 'Akun Tanpa Nama Jelas',
                'customer_phone' => '-',
                'pickup' => 'Lokasi sepi',
                'pickup_note' => 'Titik jemput tidak umum',
                'pickup_lat' => -7.9340,
                'pickup_lng' => 112.6510,
                'destination' => 'Titik tidak sesuai peta',
                'destination_note' => 'Koordinat tidak konsisten',
                'destination_lat' => -7.9994,
                'destination_lng' => 112.6142,
                'driver_lat' => -7.9402,
                'driver_lng' => 112.6460,
                'fare_amount' => 42000,
                'distance' => '8.9 km',
                'eta_pickup' => '-',
                'eta_destination' => '-',
                'risk_score' => 84,
                'risk_level' => 'Tinggi',
                'status' => 'Dibatalkan Otomatis',
                'account_age' => '1 hari',
                'cancel_rate' => '45%',
                'payment_method' => 'Tunai',
                'recommendation' => 'Order otomatis dibatalkan oleh sistem karena skor risiko tinggi. Driver tidak dapat menerima atau melanjutkan order.',
                'indicators' => [
                    'Riwayat pembatalan tinggi',
                    'Lokasi penjemputan mencurigakan',
                    'Tujuan tidak sesuai pola normal',
                    'Identitas customer kurang jelas',
                ],
                'route_coords' => [
                    [-7.9402, 112.6460],
                    [-7.9340, 112.6510],
                    [-7.9550, 112.6400],
                    [-7.9780, 112.6280],
                    [-7.9994, 112.6142],
                ],
                'chat' => 'Chat dinonaktifkan karena order dibatalkan otomatis oleh sistem.',
            ],
        ];

        foreach ($orders as $item) {
            $chat = $item['chat'];
            unset($item['chat']);

            $order = DriverOrder::updateOrCreate(
                ['order_code' => $item['order_code']],
                [
                    ...$item,
                    'driver_id' => $driver?->id,
                ]
            );

            DriverOrderChat::firstOrCreate(
                [
                    'driver_order_id' => $order->id,
                    'sender' => $order->risk_level === 'Tinggi' ? 'system' : 'customer',
                    'message' => $chat,
                ],
                [
                    'sent_at' => now(),
                ]
            );
        }
    }
}