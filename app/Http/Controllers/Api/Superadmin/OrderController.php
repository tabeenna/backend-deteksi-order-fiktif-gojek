<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DriverOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * GET /api/superadmin/orders
     */
    public function index(Request $request)
    {
        $query = DriverOrder::with('driver.user');

        if ($request->filled('service')) {
            $query->where('service', $request->service);
        }
        if ($request->filled('status')) {
            $query->where('risk_level', $request->status);
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q
                ->where('order_code', 'like', "%$s%")
                ->orWhere('customer_name', 'like', "%$s%")
            );
        }

        $orders = $query->orderByDesc('created_at')
            ->paginate($request->input('per_page', 15));

        $orders->getCollection()->transform(fn($o) => $this->formatOrder($o));

        return response()->json([
            'message' => 'Data order berhasil diambil.',
            'data'    => [
                'stats'  => $this->getStats(),
                'orders' => $orders,
            ],
        ]);
    }

    /**
     * GET /api/superadmin/orders/stats
     */
    public function stats()
    {
        return response()->json([
            'message' => 'Statistik order berhasil diambil.',
            'data'    => $this->getStats(),
        ]);
    }

    /**
     * GET /api/superadmin/orders/{id}
     */
    public function show(int $id)
    {
        $order = DriverOrder::with(['driver.user', 'chats', 'note', 'reports', 'statusLogs'])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail order berhasil diambil.',
            'data'    => $this->formatOrder($order, detailed: true),
        ]);
    }

    /**
     * PATCH /api/superadmin/orders/{id}/action
     *
     * Handles the three action dropdown options from v7 frontend:
     *   - order_taken          → marks order as accepted normally
     *   - order_taken_with_otp → marks order as accepted with OTP verification
     *   - order_cancelled      → cancels the order
     *
     * Body: { "action": "order_taken" | "order_taken_with_otp" | "order_cancelled" }
     */
    public function updateAction(Request $request, int $id)
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:order_taken,order_taken_with_otp,order_cancelled'],
        ]);

        $order = DriverOrder::findOrFail($id);

        $statusMap = [
            'order_taken'          => 'Order Normal',
            'order_taken_with_otp' => 'Perlu verifikasi OTP/QR',
            'order_cancelled'      => 'Dibatalkan Otomatis',
        ];

        $newStatus = $statusMap[$validated['action']];
        $order->update(['status' => $newStatus]);

        // Log this action in audit_logs
        AuditLog::create([
            'user_id'         => Auth::id(),
            'actor'           => Auth::user()?->name ?? 'Superadmin',
            'action_type'     => strtoupper(str_replace('_', ' ', $validated['action'])),
            'entity_modified' => "Order: {$order->order_code}",
            'location'        => $order->pickup ?? '-',
            'risk_level'      => $order->risk_level,
            'description'     => "Order {$order->order_code} status updated to: {$newStatus}",
        ]);

        return response()->json([
            'message' => 'Status order berhasil diperbarui.',
            'data'    => $this->formatOrder($order->fresh()),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function getStats(): array
    {
        $totalToday     = DriverOrder::whereDate('created_at', today())->count();
        $totalLastMonth = DriverOrder::whereMonth('created_at', now()->subMonth()->month)->count();

        $cancelledToday   = DriverOrder::whereDate('created_at', today())
            ->where('status', 'like', '%batal%')->count();
        $cancellationRate = $totalToday > 0
            ? round(($cancelledToday / $totalToday) * 100, 2) : 0;

        $avgRiskScore = round(
            DriverOrder::whereDate('created_at', today())->avg('risk_score') ?? 0, 1
        );

        return [
            'total_volume'      => DriverOrder::count(),
            'total_today'       => $totalToday,
            'total_last_month'  => $totalLastMonth,
            'cancellation_rate' => $cancellationRate,
            'avg_risk_score'    => $avgRiskScore,
        ];
    }

    private function formatOrder(DriverOrder $order, bool $detailed = false): array
    {
        $base = [
            'id'             => $order->id,
            'order_code'     => $order->order_code,
            'customer'       => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'driver'         => $order->driver?->full_name ?? '-',
            'driver_id'      => $order->driver_id,
            'restaurant'     => $order->pickup,
            'destination'    => $order->destination,
            'service'        => $order->service,
            'amount'         => $order->fare_amount,
            'amount_display' => 'Rp ' . number_format($order->fare_amount, 0, ',', '.'),
            'risk_score'     => $order->risk_score,
            'risk_level'     => $order->risk_level,
            'status'         => $order->status,
            'payment_method' => $order->payment_method,
            'created_at'     => $order->created_at?->format('Y-m-d H:i:s'),
            'date_display'   => $order->created_at?->translatedFormat('M jS Y') ?? '-',
            // Available action values for the frontend dropdown
            'available_actions' => [
                ['value' => 'order_taken',          'label' => 'Order Taken'],
                ['value' => 'order_taken_with_otp', 'label' => 'Order Taken with OTP'],
                ['value' => 'order_cancelled',      'label' => 'Order Cancelled'],
            ],
        ];

        if ($detailed) {
            $base['pickup']           = $order->pickup;
            $base['pickup_note']      = $order->pickup_note;
            $base['destination_note'] = $order->destination_note;
            $base['distance']         = $order->distance;
            $base['eta_pickup']       = $order->eta_pickup;
            $base['eta_destination']  = $order->eta_destination;
            $base['account_age']      = $order->account_age;
            $base['cancel_rate']      = $order->cancel_rate;
            $base['recommendation']   = $order->recommendation;
            $base['indicators']       = $order->indicators ?? [];
            $base['chats']            = $order->chats ?? [];
            $base['note']             = $order->note;
            $base['reports']          = $order->reports ?? [];
            $base['status_logs']      = $order->statusLogs ?? [];
        }

        return $base;
    }
}
