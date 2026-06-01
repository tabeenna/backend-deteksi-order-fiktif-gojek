<?php

namespace Database\Seeders;

use App\Models\SecuritySetting;
use Illuminate\Database\Seeder;

class SecuritySettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // ── 1. Risk Score Thresholds ─────────────────────────────────
            [
                'key'         => 'low_to_medium',
                'value'       => '31',
                'type'        => 'integer',
                'group'       => 'thresholds',
                'label'       => 'Low → Medium threshold',
                'description' => 'Orders scoring at or above this are flagged Sedang',
            ],
            [
                'key'         => 'medium_to_high',
                'value'       => '61',
                'type'        => 'integer',
                'group'       => 'thresholds',
                'label'       => 'Medium → High threshold',
                'description' => 'Orders scoring at or above this are flagged Tinggi',
            ],

            // ── 2. Factor Weights (must total 100) ────────────────────────
            [
                'key'         => 'weight_volume',
                'value'       => '25',
                'type'        => 'integer',
                'group'       => 'weights',
                'label'       => 'High Volume Orders weight',
                'description' => 'Points contributed by high order volume factor',
            ],
            [
                'key'         => 'weight_cancellation',
                'value'       => '25',
                'type'        => 'integer',
                'group'       => 'weights',
                'label'       => 'Frequent Cancellations weight',
                'description' => 'Points contributed by high cancellation rate factor',
            ],
            [
                'key'         => 'weight_address',
                'value'       => '25',
                'type'        => 'integer',
                'group'       => 'weights',
                'label'       => 'Address Changes weight',
                'description' => 'Points contributed by frequent address changes factor',
            ],
            [
                'key'         => 'weight_account_age',
                'value'       => '25',
                'type'        => 'integer',
                'group'       => 'weights',
                'label'       => 'New Account weight',
                'description' => 'Points contributed by new account age factor',
            ],

            // ── 3. Factor Trigger Thresholds ──────────────────────────────
            [
                'key'         => 'volume_orders_per_day',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'triggers',
                'label'       => 'High volume: orders per day',
                'description' => 'Flag if a user places this many orders in 24h',
            ],
            [
                'key'         => 'cancellation_rate_pct',
                'value'       => '20',
                'type'        => 'integer',
                'group'       => 'triggers',
                'label'       => 'Cancellation rate trigger (%)',
                'description' => 'Flag if cancellation rate exceeds this percentage',
            ],
            [
                'key'         => 'address_change_count',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'triggers',
                'label'       => 'Unique address changes',
                'description' => 'Flag if user has this many distinct addresses in 30 days',
            ],
            [
                'key'         => 'new_account_days',
                'value'       => '90',
                'type'        => 'integer',
                'group'       => 'triggers',
                'label'       => 'New account window (days)',
                'description' => 'Accounts younger than this receive the new-account risk score',
            ],

            // ── 4. Auto-Action Rules ──────────────────────────────────────
            [
                'key'         => 'auto_action_rendah',
                'value'       => 'none',
                'type'        => 'string',
                'group'       => 'auto_actions',
                'label'       => 'Auto-action for Rendah (Low)',
                'description' => 'Action taken automatically when order is low risk',
            ],
            [
                'key'         => 'auto_action_sedang',
                'value'       => 'flag',
                'type'        => 'string',
                'group'       => 'auto_actions',
                'label'       => 'Auto-action for Sedang (Medium)',
                'description' => 'Action taken automatically when order is medium risk',
            ],
            [
                'key'         => 'auto_action_tinggi',
                'value'       => 'auto_cancel',
                'type'        => 'string',
                'group'       => 'auto_actions',
                'label'       => 'Auto-action for Tinggi (High)',
                'description' => 'Action taken automatically when order is high risk',
            ],

            // ── 5. Alert Notification Settings ───────────────────────────
            [
                'key'         => 'alert_enabled',
                'value'       => 'true',
                'type'        => 'boolean',
                'group'       => 'alerts',
                'label'       => 'Enable fraud alerts',
                'description' => 'Send alerts to superadmins when risk events occur',
            ],
            [
                'key'         => 'alert_min_level',
                'value'       => 'Tinggi',
                'type'        => 'string',
                'group'       => 'alerts',
                'label'       => 'Minimum level to alert',
                'description' => 'Only notify for orders at or above this risk level',
            ],
            [
                'key'         => 'alert_batch_count',
                'value'       => '5',
                'type'        => 'integer',
                'group'       => 'alerts',
                'label'       => 'Batch alert threshold (orders)',
                'description' => 'Send critical alert if this many high-risk orders appear in the time window',
            ],
            [
                'key'         => 'alert_batch_minutes',
                'value'       => '10',
                'type'        => 'integer',
                'group'       => 'alerts',
                'label'       => 'Batch alert time window (minutes)',
                'description' => 'The time window for the batch alert threshold',
            ],
        ];

        foreach ($settings as $setting) {
            SecuritySetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
