<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverOrder;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    /**
     * GET /api/superadmin/drivers
     *
     * v7 changes:
     * - fictive_order_rate / fictive_display removed from response
     * - recent_flag renamed to last_activity
     */
    public function index(Request $request)
    {
        $query = Driver::with('user');

        if ($request->filled('status')) {
            $query->where('driver_status', $request->status);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q
                ->where('full_name', 'like', "%$s%")
                ->orWhere('id', 'like', "%$s%")
            );
        }

        $drivers = $query->orderByDesc('updated_at')
            ->paginate($request->input('per_page', 10));

        $drivers->getCollection()->transform(fn($d) => $this->formatDriver($d));

        return response()->json([
            'message' => 'Data driver berhasil diambil.',
            'data'    => [
                'stats'   => $this->getStats(),
                'drivers' => $drivers,
            ],
        ]);
    }

    /**
     * GET /api/superadmin/drivers/stats
     */
    public function stats()
    {
        return response()->json([
            'message' => 'Statistik driver berhasil diambil.',
            'data'    => $this->getStats(),
        ]);
    }

    /**
     * GET /api/superadmin/drivers/{id}
     */
    public function show(int $id)
    {
        $driver = Driver::with(['user', 'orders' => fn($q) => $q->orderByDesc('created_at')->take(10)])
            ->findOrFail($id);

        $recentOrders = $driver->orders->map(fn($order) => [
            'id'         => $order->id,
            'order_code' => $order->order_code,
            'customer'   => $order->customer_name,
            'service'    => $order->service,
            'amount'     => 'Rp ' . number_format($order->fare_amount, 0, ',', '.'),
            'risk_level' => $order->risk_level,
            'risk_score' => $order->risk_score,
            'status'     => $order->status,
            'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
        ]);

        return response()->json([
            'message' => 'Detail driver berhasil diambil.',
            'data'    => [
                'driver'        => $this->formatDriver($driver, detailed: true),
                'recent_orders' => $recentOrders,
            ],
        ]);
    }

    /**
     * PATCH /api/superadmin/drivers/{id}/status
     */
    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'driver_status' => ['required', 'string', 'in:on_trip,available,offline,suspended'],
        ]);

        $driver = Driver::findOrFail($id);
        $driver->update(['driver_status' => $validated['driver_status']]);

        return response()->json([
            'message' => 'Status driver berhasil diperbarui.',
            'data'    => $this->formatDriver($driver->fresh()),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function getStats(): array
    {
        return [
            'active_drivers'  => Driver::where('driver_status', 'on_trip')->count(),
            'standby_drivers' => Driver::where('driver_status', 'available')->count(),
            'total_drivers'   => Driver::count(),
        ];
    }

    private function formatDriver(Driver $driver, bool $detailed = false): array
    {
        $base = [
            'id'               => $driver->id,
            'driver_uid'       => 'DRV-' . str_pad($driver->id, 5, '0', STR_PAD_LEFT) . '-ID',
            'full_name'        => $driver->full_name,
            'phone'            => $driver->phone,
            'city'             => $driver->city,
            'operational_city' => $driver->operational_city,
            'vehicle_type'     => $driver->vehicle_type,
            'plate_number'     => $driver->plate_number,
            'driver_status'    => $driver->driver_status ?? 'available',
            'rating'           => (float) ($driver->rating ?? 5.00),
            // last_activity replaces recent_flag (v7 change)
            'last_activity'    => $driver->last_activity ?? $driver->recent_flag ?? 'Just active',
            'registration_status' => $driver->registration_status,
            'status'           => $driver->status,
        ];

        if ($detailed) {
            $base['email']               = $driver->user?->email;
            $base['vehicle_brand']       = $driver->vehicle_brand;
            $base['vehicle_model']       = $driver->vehicle_model;
            $base['bank_name']           = $driver->bank_name;
            $base['bank_account_name']   = $driver->bank_account_name;
            $base['bank_account_number'] = $driver->bank_account_number;
            $base['ktp_number']          = $driver->ktp_number;
            $base['gender']              = $driver->gender;
            $base['address']             = $driver->address;
            $base['created_at']          = $driver->created_at?->format('Y-m-d H:i:s');
        }

        return $base;
    }
}
