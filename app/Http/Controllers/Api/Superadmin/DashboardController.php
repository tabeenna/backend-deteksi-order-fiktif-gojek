<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\DriverOrder;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/superadmin/dashboard
     * Returns all data needed for the superadmin homepage.
     *
     * Changes from v7 frontend:
     * - operational_status replaced with low_risk_accounts count
     * - audit log response no longer includes entity_modified
     */
    public function index(Request $request)
    {
        $totalOrdersToday = DriverOrder::whereDate('created_at', today())->count();

        $highRiskToday = DriverOrder::whereDate('created_at', today())
            ->where('risk_level', 'Tinggi')->count();
        $fraudRate = $totalOrdersToday > 0
            ? round(($highRiskToday / $totalOrdersToday) * 100, 2) : 0;

        $avgRiskScore = round(
            DriverOrder::whereDate('created_at', today())->avg('risk_score') ?? 0, 1
        );

        $alertsHandled = DriverOrder::whereDate('updated_at', today())
            ->whereIn('risk_level', ['Sedang', 'Tinggi'])->count();

        $pendingAlerts = DriverOrder::whereIn('risk_level', ['Sedang', 'Tinggi'])
            ->whereNotIn('status', ['Dibatalkan Otomatis', 'Selesai'])->count();

        // NEW: count of user accounts currently on low risk (risk_score < 40 or Rendah)
        $lowRiskAccounts = DriverOrder::where('risk_level', 'Rendah')
            ->distinct('driver_id')
            ->count('driver_id');

        $totalDrivers = Driver::count();
        $lowRiskPercent = $totalDrivers > 0
            ? round(($lowRiskAccounts / $totalDrivers) * 100, 1) : 0;

        // Fraud alerts
        $fraudAlerts = DriverOrder::with('driver.user')
            ->whereIn('risk_level', ['Sedang', 'Tinggi'])
            ->orderByDesc('risk_score')
            ->take(10)
            ->get()
            ->map(fn($order) => $this->formatAlert($order));

        // Recent events — entity_modified removed to match v7
        $recentEvents = AuditLog::latest()
            ->take(10)
            ->get()
            ->map(fn($log) => $this->formatLog($log));

        return response()->json([
            'message' => 'Data dashboard superadmin berhasil diambil.',
            'data' => [
                'stats' => [
                    'total_orders_today' => $totalOrdersToday,
                    'fraud_rate'         => $fraudRate,
                    'avg_risk_score'     => $avgRiskScore,
                    'alerts_handled'     => $alertsHandled,
                    'pending_alerts'     => $pendingAlerts,
                    // replaces operational_status
                    'low_risk_accounts'         => $lowRiskAccounts,
                    'low_risk_accounts_percent' => $lowRiskPercent,
                    'total_drivers'             => $totalDrivers,
                ],
                'fraud_alerts'  => $fraudAlerts,
                'recent_events' => $recentEvents,
            ],
        ]);
    }

    /**
     * GET /api/superadmin/dashboard/stats
     */
    public function stats()
    {
        $totalOrdersToday = DriverOrder::whereDate('created_at', today())->count();
        $highRiskToday    = DriverOrder::whereDate('created_at', today())
            ->where('risk_level', 'Tinggi')->count();
        $fraudRate        = $totalOrdersToday > 0
            ? round(($highRiskToday / $totalOrdersToday) * 100, 2) : 0;
        $avgRiskScore     = round(
            DriverOrder::whereDate('created_at', today())->avg('risk_score') ?? 0, 1
        );
        $alertsHandled    = DriverOrder::whereDate('updated_at', today())
            ->whereIn('risk_level', ['Sedang', 'Tinggi'])->count();
        $pendingAlerts    = DriverOrder::whereIn('risk_level', ['Sedang', 'Tinggi'])
            ->whereNotIn('status', ['Dibatalkan Otomatis', 'Selesai'])->count();

        $totalDrivers    = Driver::count();
        $lowRiskAccounts = DriverOrder::where('risk_level', 'Rendah')
            ->distinct('driver_id')->count('driver_id');
        $lowRiskPercent  = $totalDrivers > 0
            ? round(($lowRiskAccounts / $totalDrivers) * 100, 1) : 0;

        return response()->json([
            'message' => 'Statistik berhasil diambil.',
            'data' => [
                'total_orders_today'        => $totalOrdersToday,
                'fraud_rate'                => $fraudRate,
                'avg_risk_score'            => $avgRiskScore,
                'alerts_handled'            => $alertsHandled,
                'pending_alerts'            => $pendingAlerts,
                'low_risk_accounts'         => $lowRiskAccounts,
                'low_risk_accounts_percent' => $lowRiskPercent,
                'total_drivers'             => $totalDrivers,
            ],
        ]);
    }

    /**
     * GET /api/superadmin/fraud-alerts
     */
    public function fraudAlerts(Request $request)
    {
        $alerts = DriverOrder::with('driver.user')
            ->whereIn('risk_level', ['Sedang', 'Tinggi'])
            ->orderByDesc('risk_score')
            ->paginate($request->input('per_page', 15));

        $alerts->getCollection()->transform(fn($order) => $this->formatAlert($order));

        return response()->json([
            'message' => 'Daftar fraud alert berhasil diambil.',
            'data'    => $alerts,
        ]);
    }

    /**
     * GET /api/superadmin/audit-logs
     * entity_modified and details removed to match v7 frontend.
     */
    public function auditLogs(Request $request)
    {
        $query = AuditLog::latest();

        if ($request->filled('action_type') && $request->action_type !== 'All') {
            $query->where('action_type', $request->action_type);
        }

        $logs = $query->paginate($request->input('per_page', 20));
        $logs->getCollection()->transform(fn($log) => $this->formatLog($log));

        return response()->json([
            'message' => 'Audit log berhasil diambil.',
            'data'    => $logs,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function formatAlert(DriverOrder $order): array
    {
        return [
            'id'         => $order->id,
            'order_code' => $order->order_code,
            'customer'   => $order->customer_name,
            'driver'     => $order->driver?->full_name ?? '-',
            'risk_score' => $order->risk_score,
            'risk_level' => $order->risk_level,
            'category'   => $this->inferCategory($order),
            'amount'     => 'Rp ' . number_format($order->fare_amount, 0, ',', '.'),
            'status'     => $order->status,
            'created_at' => $order->created_at?->diffForHumans(),
        ];
    }

    /**
     * Formats an audit log entry.
     * entity_modified excluded — removed from v7 frontend table.
     */
    private function formatLog(AuditLog $log): array
    {
        return [
            'id'          => $log->id,
            'timestamp'   => $log->created_at->format('H:i:s'),
            'date'        => $log->created_at->format('Y-m-d'),
            'actor'       => $log->actor,
            'action_type' => $log->action_type,
            'location'    => $log->location,
            'risk_level'  => $log->risk_level,
            'time_ago'    => $log->created_at->diffForHumans(),
        ];
    }

    private function inferCategory(DriverOrder $order): string
    {
        if (!$order->indicators || count($order->indicators) === 0) {
            return 'Tidak Diketahui';
        }
        $first = strtolower($order->indicators[0]);
        if (str_contains($first, 'koordinat') || str_contains($first, 'lokasi')) return 'Koordinat Palsu';
        if (str_contains($first, 'batal')) return 'Pola Pembatalan Tinggi';
        if (str_contains($first, 'akun baru') || str_contains($first, 'akun aktif')) return 'Akun Baru Mencurigakan';
        if (str_contains($first, 'waktu')) return 'Pola Waktu Aneh';
        return 'Aktivitas Mencurigakan';
    }
}
