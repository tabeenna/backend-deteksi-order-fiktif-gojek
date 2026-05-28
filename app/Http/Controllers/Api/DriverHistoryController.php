<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DriverHistoryController extends Controller
{
    public function index()
    {
        $finalStatuses = [
            'completed',
            'Selesai',
            'cancelled',
            'driver_cancelled',
            'Dibatalkan Driver',
            'auto_cancelled',
            'Auto Cancel',
        ];

        $orders = DB::table('driver_orders')
            ->whereIn('status', $finalStatuses)
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'message' => 'Driver history retrieved successfully.',
            'data' => [
                'histories' => $orders->map(function ($order) {
                    return $this->formatHistory($order);
                })->values(),
                'summary' => [
                    'total' => $orders->count(),
                    'completed' => $orders->filter(function ($order) {
                        return in_array($order->status, ['completed', 'Selesai']);
                    })->count(),
                    'driver_cancelled' => $orders->filter(function ($order) {
                        return in_array($order->status, ['cancelled', 'driver_cancelled', 'Dibatalkan Driver']);
                    })->count(),
                    'auto_cancelled' => $orders->filter(function ($order) {
                        return in_array($order->status, ['auto_cancelled', 'Auto Cancel']);
                    })->count(),
                ],
            ],
        ]);
    }

    public function show($id)
    {
        $order = DB::table('driver_orders')->where('id', $id)->first();

        if (!$order) {
            return response()->json([
                'message' => 'Riwayat order tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Driver history detail retrieved successfully.',
            'data' => $this->formatHistory($order),
        ]);
    }

    private function formatHistory($order): array
    {
        $status = $this->formatStatus($order->status);

        $timeSource = $order->updated_at ?: $order->created_at;
        $time = $timeSource ? Carbon::parse($timeSource) : now();

        $fare = (int) ($order->fare_amount ?? 0);

        return [
            'id' => 'HIS-' . str_pad($order->id, 3, '0', STR_PAD_LEFT),
            'dbId' => $order->id,
            'orderId' => $order->order_code ?? 'ORD-' . str_pad($order->id, 3, '0', STR_PAD_LEFT),

            'service' => $order->service ?? '-',
            'customer' => $order->customer_name ?? '-',
            'route' => ($order->pickup ?? '-') . ' → ' . ($order->destination ?? '-'),
            'pickup' => $order->pickup ?? '-',
            'destination' => $order->destination ?? '-',

            'date' => $this->formatDate($time),
            'time' => $time->format('H:i'),
            'duration' => $this->getDuration($status),

            'distance' => $order->distance ?? '-',
            'fare' => 'Rp ' . number_format($fare, 0, ',', '.'),
            'payment' => $order->payment_method ?? '-',

            'riskLevel' => $order->risk_level ?? 'Rendah',
            'riskScore' => (int) ($order->risk_score ?? 0),
            'status' => $status,

            'verification' => $this->getVerification($status, $order->risk_level ?? 'Rendah'),
            'note' => $this->getNote($status, $order->risk_level ?? 'Rendah'),
            'timeline' => $this->getTimeline($status, $order->risk_level ?? 'Rendah'),
        ];
    }

    private function formatStatus($status): string
    {
        return match ($status) {
            'completed' => 'Selesai',
            'cancelled', 'driver_cancelled' => 'Dibatalkan Driver',
            'auto_cancelled' => 'Auto Cancel',
            default => $status,
        };
    }

    private function formatDate(Carbon $date): string
    {
        if ($date->isToday()) {
            return 'Hari ini';
        }

        if ($date->isYesterday()) {
            return 'Kemarin';
        }

        return $date->format('d M Y');
    }

    private function getDuration(string $status): string
    {
        if ($status === 'Selesai') {
            return '18 menit';
        }

        return '-';
    }

    private function getVerification(string $status, string $riskLevel): string
    {
        if ($status === 'Auto Cancel') {
            return 'Dibatalkan otomatis oleh sistem';
        }

        if ($status === 'Dibatalkan Driver') {
            return 'Order dibatalkan oleh driver';
        }

        if ($riskLevel === 'Sedang') {
            return 'OTP customer + scan QR saat serah terima';
        }

        return 'Tidak perlu verifikasi tambahan';
    }

    private function getNote(string $status, string $riskLevel): string
    {
        if ($status === 'Auto Cancel') {
            return 'Order tidak dilanjutkan karena skor risiko tinggi dan terindikasi tidak aman untuk driver.';
        }

        if ($status === 'Dibatalkan Driver') {
            return 'Driver membatalkan order karena order tidak dapat dilanjutkan.';
        }

        if ($riskLevel === 'Sedang') {
            return 'Order risiko sedang diselesaikan setelah customer menyelesaikan verifikasi tambahan.';
        }

        return 'Order berjalan normal dan selesai tanpa kendala.';
    }

    private function getTimeline(string $status, string $riskLevel): array
    {
        if ($status === 'Auto Cancel') {
            return [
                'Order masuk ke sistem',
                'Sistem mendeteksi skor risiko tinggi',
                'Order ditandai mencurigakan',
                'Order dibatalkan otomatis',
                'Order masuk ke riwayat auto cancel',
            ];
        }

        if ($status === 'Dibatalkan Driver') {
            return [
                'Order masuk ke sistem',
                'Driver melihat detail order',
                'Order tidak dilanjutkan',
                'Driver membatalkan order',
                'Order masuk ke riwayat pembatalan',
            ];
        }

        if ($riskLevel === 'Sedang') {
            return [
                'OTP dikirim ke customer',
                'Customer berhasil verifikasi OTP',
                'Driver menjalankan order',
                'QR customer diverifikasi saat serah terima',
                'Order selesai dan pendapatan masuk',
            ];
        }

        return [
            'Order diterima driver',
            'Driver menuju lokasi jemput',
            'Customer berhasil dijemput',
            'Perjalanan menuju tujuan',
            'Order selesai dan pendapatan masuk',
        ];
    }
}