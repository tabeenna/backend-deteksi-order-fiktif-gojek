<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EarningsController extends Controller
{
    public function index(Request $request)
    {
        $completedStatuses = [
            'Selesai',
            'completed',
        ];

        $completedOrders = DriverOrder::whereIn('status', $completedStatuses)
            ->orderByDesc('updated_at')
            ->get();

        $todayOrders = $completedOrders->filter(function ($order) {
            $date = $order->updated_at ?: $order->created_at;

            if (!$date) {
                return false;
            }

            return Carbon::parse($date)->isToday();
        });

        $availableBalance = $completedOrders->sum(function ($order) {
            return (int) ($order->fare_amount ?? 0);
        });

        $todayEarnings = $todayOrders->sum(function ($order) {
            return (int) ($order->fare_amount ?? 0);
        });

        $completedOrdersToday = $todayOrders->count();

        /*
         * Untuk demo awal, insentif dibuat 0 dulu.
         * Nanti kalau mau ditambah aturan bonus, bisa dikembangkan.
         */
        $incentive = 0;

        return response()->json([
            'message' => 'Data earnings driver berhasil diambil.',
            'data' => [
                'summary' => [
                    'available_balance' => $availableBalance,
                    'available_balance_label' => $this->formatRupiah($availableBalance),

                    'today_earnings' => $todayEarnings,
                    'today_earnings_label' => $this->formatRupiah($todayEarnings),

                    'incentive' => $incentive,
                    'incentive_label' => $this->formatRupiah($incentive),

                    'completed_orders_today' => $completedOrdersToday,
                    'completed_orders_total' => $completedOrders->count(),
                ],

                'weeklyData' => $this->buildWeeklyData($completedOrders),

                'transactions' => $completedOrders->map(function ($order) {
                    return $this->formatTransaction($order);
                })->values(),
            ],
        ]);
    }

    private function formatTransaction($order): array
    {
        $date = $order->updated_at ?: $order->created_at;
        $time = $date ? Carbon::parse($date) : now();

        $amount = (int) ($order->fare_amount ?? 0);

        return [
            'id' => 'TRX-' . str_pad($order->id, 3, '0', STR_PAD_LEFT),
            'orderId' => $order->order_code,
            'service' => $order->service,
            'route' => ($order->pickup ?? '-') . ' → ' . ($order->destination ?? '-'),
            'amount' => '+ ' . $this->formatRupiah($amount),
            'amount_raw' => $amount,
            'time' => $time->format('H:i'),
            'date' => $time->format('d M Y'),
            'status' => 'Selesai',
            'type' => 'Order',
        ];
    }

    private function buildWeeklyData($completedOrders): array
    {
        $days = [
            ['key' => 1, 'label' => 'Sen'],
            ['key' => 2, 'label' => 'Sel'],
            ['key' => 3, 'label' => 'Rab'],
            ['key' => 4, 'label' => 'Kam'],
            ['key' => 5, 'label' => 'Jum'],
            ['key' => 6, 'label' => 'Sab'],
            ['key' => 0, 'label' => 'Min'],
        ];

        $amounts = [];

        foreach ($days as $day) {
            $amounts[$day['key']] = 0;
        }

        foreach ($completedOrders as $order) {
            $date = $order->updated_at ?: $order->created_at;

            if (!$date) {
                continue;
            }

            $carbonDate = Carbon::parse($date);

            if ($carbonDate->greaterThanOrEqualTo(now()->subDays(6)->startOfDay())) {
                $dayKey = (int) $carbonDate->format('w');
                $amounts[$dayKey] += (int) ($order->fare_amount ?? 0);
            }
        }

        $maxAmount = max(array_values($amounts));

        if ($maxAmount <= 0) {
            $maxAmount = 1;
        }

        return collect($days)->map(function ($day) use ($amounts, $maxAmount) {
            $amount = $amounts[$day['key']];

            return [
                'day' => $day['label'],
                'value' => (int) round(($amount / $maxAmount) * 100),
                'amount' => $amount,
                'amount_label' => $this->formatRupiah($amount),
            ];
        })->values()->toArray();
    }

    private function formatRupiah($amount): string
    {
        return 'Rp ' . number_format((int) $amount, 0, ',', '.');
    }
}