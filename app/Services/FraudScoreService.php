<?php

namespace App\Services;

use App\Models\DriverOrder;
use App\Models\SecuritySetting;

class FraudScoreService
{
    private array $settings;

    public function __construct()
    {
        $this->settings = SecuritySetting::allAsArray();
    }

    /**
     * Calculate a fraud risk score (0–100) for a given order.
     * Updates the order's risk_score and risk_level in the database.
     */
    public function score(DriverOrder $order): array
    {
        $s = $this->settings;

        $scoreVolume       = $this->scoreVolume($order, $s);
        $scoreCancellation = $this->scoreCancellation($order, $s);
        $scoreAddress      = $this->scoreAddress($order, $s);
        $scoreAccountAge   = $this->scoreAccountAge($order, $s);

        // Weighted total (each factor normalized 0–1, then multiplied by its weight)
        $total = $scoreVolume + $scoreCancellation + $scoreAddress + $scoreAccountAge;
        $total = min(100, max(0, (int) round($total)));

        $level = $this->resolveLevel($total, $s);

        $order->update([
            'risk_score' => $total,
            'risk_level' => $level,
        ]);

        return [
            'risk_score'   => $total,
            'risk_level'   => $level,
            'breakdown'    => [
                'volume'       => round($scoreVolume, 1),
                'cancellation' => round($scoreCancellation, 1),
                'address'      => round($scoreAddress, 1),
                'account_age'  => round($scoreAccountAge, 1),
            ],
        ];
    }

    // ── Factor calculations ───────────────────────────────────────────────

    /**
     * High Volume: how many orders placed by this customer in last 24h.
     */
    private function scoreVolume(DriverOrder $order, array $s): float
    {
        $threshold = $s['volume_orders_per_day'] ?? 5;
        $weight    = $s['weight_volume'] ?? 25;

        $count = DriverOrder::where('customer_phone', $order->customer_phone)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        if ($count < $threshold) return 0;

        // Scale: at threshold = 50% of weight, doubles at 2× threshold
        $ratio = min($count / $threshold, 2) / 2;
        return $ratio * $weight;
    }

    /**
     * Frequent Cancellations: cancellation rate over last 7 days.
     */
    private function scoreCancellation(DriverOrder $order, array $s): float
    {
        $threshold = $s['cancellation_rate_pct'] ?? 20;
        $weight    = $s['weight_cancellation'] ?? 25;

        $total = DriverOrder::where('customer_phone', $order->customer_phone)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        if ($total === 0) return 0;

        $cancelled = DriverOrder::where('customer_phone', $order->customer_phone)
            ->where('created_at', '>=', now()->subDays(7))
            ->where('status', 'like', '%batal%')
            ->count();

        $rate = ($cancelled / $total) * 100;

        if ($rate < $threshold) return 0;

        $ratio = min($rate / 100, 1);
        return $ratio * $weight;
    }

    /**
     * Address Changes: unique pickup addresses in last 30 days.
     */
    private function scoreAddress(DriverOrder $order, array $s): float
    {
        $threshold = $s['address_change_count'] ?? 5;
        $weight    = $s['weight_address'] ?? 25;

        $uniqueAddresses = DriverOrder::where('customer_phone', $order->customer_phone)
            ->where('created_at', '>=', now()->subDays(30))
            ->distinct('pickup')
            ->count('pickup');

        if ($uniqueAddresses < $threshold) return 0;

        $ratio = min($uniqueAddresses / ($threshold * 2), 1);
        return $ratio * $weight;
    }

    /**
     * Account Age: how new the account is.
     */
    private function scoreAccountAge(DriverOrder $order, array $s): float
    {
        $windowDays = $s['new_account_days'] ?? 90;
        $weight     = $s['weight_account_age'] ?? 25;

        // account_age is stored in days on the order
        $ageDays = $order->account_age ?? $windowDays;

        if ($ageDays >= $windowDays) return 0;

        // Newer = higher score: 0 days = full weight, windowDays = 0
        $ratio = 1 - ($ageDays / $windowDays);
        return $ratio * $weight;
    }

    /**
     * Resolve risk level string from numeric score using live thresholds.
     */
    public function resolveLevel(int $score, ?array $s = null): string
    {
        $s = $s ?? $this->settings;
        $lowToMedium  = $s['low_to_medium']  ?? 31;
        $mediumToHigh = $s['medium_to_high'] ?? 61;

        if ($score >= $mediumToHigh) return 'Tinggi';
        if ($score >= $lowToMedium)  return 'Sedang';
        return 'Rendah';
    }
}
