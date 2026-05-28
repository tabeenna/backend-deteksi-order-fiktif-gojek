<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverOrder;
use App\Models\DriverOrderChat;
use App\Models\DriverOrderNote;
use App\Models\DriverOrderReport;
use App\Models\DriverOrderStatusLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
            ], 401);
        }

        /*
         * Orders page hanya menampilkan order yang masih aktif.
         * Order final akan pindah ke History.
         */
        $finalStatuses = [
            'Selesai',
            'Dibatalkan Driver',
            'Auto Cancel',
            'completed',
            'cancelled',
            'driver_cancelled',
            'auto_cancelled',
        ];

        $orders = DriverOrder::with(['chats', 'note', 'reports'])
            ->whereNotIn('status', $finalStatuses)
            ->latest()
            ->get();

        $formattedOrders = $orders
            ->map(fn ($order) => $this->formatOrder($order))
            ->values();

        return response()->json([
            'message' => 'Data order driver berhasil diambil.',
            'data' => [
                'summary' => [
                    'total_orders' => $orders->count(),
                    'low_risk' => $orders->where('risk_level', 'Rendah')->count(),
                    'medium_risk' => $orders->where('risk_level', 'Sedang')->count(),
                    'high_risk' => $orders->where('risk_level', 'Tinggi')->count(),
                ],
                'orders' => $formattedOrders,
            ],
        ]);
    }

    public function show(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail order berhasil diambil.',
            'data' => [
                'order' => $this->formatOrder($order),
            ],
        ]);
    }

    public function navigation(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Data navigasi order berhasil diambil.',
            'data' => [
                'order_id' => $order->order_code,
                'service' => $order->service,
                'pickup' => [
                    'name' => $order->pickup,
                    'note' => $order->pickup_note,
                    'lat' => $order->pickup_lat,
                    'lng' => $order->pickup_lng,
                ],
                'destination' => [
                    'name' => $order->destination,
                    'note' => $order->destination_note,
                    'lat' => $order->destination_lat,
                    'lng' => $order->destination_lng,
                ],
                'driver_position' => [
                    'lat' => $order->driver_lat,
                    'lng' => $order->driver_lng,
                ],
                'route' => $order->route_coords ?? [],
                'distance' => $order->distance,
                'eta_pickup' => $order->eta_pickup,
                'eta_destination' => $order->eta_destination,
            ],
        ]);
    }

    public function sendChat(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $chat = DriverOrderChat::create([
            'driver_order_id' => $order->id,
            'sender' => 'driver',
            'message' => $validated['message'],
            'sent_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => [
                'order_id' => $order->order_code,
                'chat' => $this->formatChat($chat),
            ],
        ]);
    }

    public function saveNote(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $note = DriverOrderNote::updateOrCreate(
            ['driver_order_id' => $order->id],
            ['note' => $validated['note']]
        );

        return response()->json([
            'message' => 'Catatan driver berhasil disimpan.',
            'data' => [
                'order_id' => $order->order_code,
                'note' => $note->note,
                'saved_at' => $note->updated_at?->toDateTimeString(),
            ],
        ]);
    }

    public function report(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $report = DriverOrderReport::firstOrCreate(
            ['driver_order_id' => $order->id],
            [
                'report_code' => 'RPT-' . now()->format('YmdHis') . '-' . strtoupper(str_replace('ORD-', '', $order->order_code)),
                'reason' => $validated['reason'] ?? 'Dilaporkan driver untuk review admin.',
                'status' => 'waiting_admin_review',
                'reported_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Order mencurigakan berhasil dilaporkan.',
            'data' => [
                'report_id' => $report->report_code,
                'order_id' => $order->order_code,
                'risk_level' => $order->risk_level,
                'risk_score' => $order->risk_score,
                'reason' => $report->reason,
                'status' => $report->status,
                'reported_at' => $report->reported_at?->toDateTimeString(),
            ],
        ]);
    }

    public function updateStatus(Request $request, string $orderId)
    {
        $order = $this->findOrder($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:accepted,cancelled,driver_cancelled,otp_sent,otp_verified,qr_scanned,to_pickup,arrived_pickup,on_trip,to_merchant,at_merchant,to_customer,at_customer,completed,auto_cancelled',
            ],
        ]);

        $readableStatus = $this->readableStatus($validated['status']);

        $order->update([
            'status' => $readableStatus,
            'updated_at' => now(),
        ]);

        /*
         * Status log hanya dibuat kalau tabelnya memang ada.
         * Ini mencegah error kalau migration status log belum tersedia.
         */
        if (Schema::hasTable('driver_order_status_logs')) {
            DriverOrderStatusLog::create([
                'driver_order_id' => $order->id,
                'status' => $validated['status'],
                'display_status' => $readableStatus,
                'logged_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Status order berhasil diperbarui.',
            'data' => [
                'order_id' => $order->order_code,
                'status' => $validated['status'],
                'display_status' => $readableStatus,
                'updated_at' => now()->toDateTimeString(),
            ],
        ]);
    }

    private function findOrder(string $orderId): ?DriverOrder
    {
        $query = DriverOrder::with(['chats', 'note', 'reports'])
            ->where('order_code', $orderId);

        if (is_numeric($orderId)) {
            $query->orWhere('id', (int) $orderId);
        }

        return $query->first();
    }

    private function formatOrder(DriverOrder $order): array
    {
        return [
            'id' => $order->order_code,
            'service' => $order->service,
            'customer' => $order->customer_name,
            'phone' => $order->customer_phone,
            'pickup' => $order->pickup,
            'pickupNote' => $order->pickup_note,
            'destination' => $order->destination,
            'destinationNote' => $order->destination_note,
            'fare' => 'Rp ' . number_format((int) $order->fare_amount, 0, ',', '.'),
            'fareAmount' => (int) $order->fare_amount,
            'distance' => $order->distance,
            'etaPickup' => $order->eta_pickup,
            'etaDestination' => $order->eta_destination,
            'riskScore' => (int) $order->risk_score,
            'riskLevel' => $order->risk_level,
            'status' => $order->status,
            'accountAge' => $order->account_age,
            'cancelRate' => $order->cancel_rate,
            'paymentMethod' => $order->payment_method,
            'recommendation' => $order->recommendation,
            'indicators' => $order->indicators ?? [],
            'pickupCoords' => [
                'lat' => $order->pickup_lat,
                'lng' => $order->pickup_lng,
            ],
            'destinationCoords' => [
                'lat' => $order->destination_lat,
                'lng' => $order->destination_lng,
            ],
            'driverCoords' => [
                'lat' => $order->driver_lat,
                'lng' => $order->driver_lng,
            ],
            'routeCoords' => $order->route_coords ?? [],
            'defaultChat' => $order->chats
                ->map(fn ($chat) => $this->formatChat($chat))
                ->values(),
            'savedNote' => $order->note?->note,
            'reported' => $order->reports->isNotEmpty(),
        ];
    }

    private function formatChat(DriverOrderChat $chat): array
    {
        return [
            'sender' => $chat->sender,
            'text' => $chat->message,
            'time' => $chat->sent_at?->format('H:i') ?? 'Baru saja',
        ];
    }

    private function readableStatus(string $status): string
    {
        return match ($status) {
            'accepted' => 'Diterima Driver',
            'cancelled' => 'Dibatalkan Driver',
            'driver_cancelled' => 'Dibatalkan Driver',
            'otp_sent' => 'OTP Dikirim ke Customer',
            'otp_verified' => 'Customer Terverifikasi',
            'qr_scanned' => 'QR Customer Valid',
            'to_pickup' => 'Menuju Lokasi Jemput',
            'arrived_pickup' => 'Sampai Lokasi Jemput',
            'on_trip' => 'Perjalanan Berlangsung',
            'to_merchant' => 'Menuju Restoran',
            'at_merchant' => 'Sampai Restoran',
            'to_customer' => 'Menuju Customer',
            'at_customer' => 'Sampai di Customer',
            'completed' => 'Selesai',
            'auto_cancelled' => 'Auto Cancel',
            default => $status,
        };
    }
}