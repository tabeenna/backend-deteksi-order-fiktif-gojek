<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $logs = [
            [
                'actor'           => 'Superadmin: Denis',
                'action_type'     => 'ACCESS_REVOKED',
                'entity_modified' => 'User: ID_9921_Beta',
                'location'        => 'Jakarta',
                'risk_level'      => 'HIGH',
                'description'     => 'Access revoked due to suspicious login pattern.',
                'created_at'      => now()->setTime(14, 22, 8),
            ],
            [
                'actor'           => 'Superadmin: Farel',
                'action_type'     => 'CONFIG_CHANGED',
                'entity_modified' => 'Sensitivity: Level 4 → 5',
                'location'        => 'Tangerang',
                'risk_level'      => 'MEDIUM',
                'description'     => 'Fraud sensitivity threshold updated from level 4 to 5.',
                'created_at'      => now()->setTime(14, 15, 30),
            ],
            [
                'actor'           => 'Superadmin: Belva',
                'action_type'     => 'REPORT_GENERATED',
                'entity_modified' => 'Entity: Transactions_Q3',
                'location'        => 'Jakarta',
                'risk_level'      => 'LOW',
                'description'     => 'Quarterly transaction fraud report generated.',
                'created_at'      => now()->setTime(13, 58, 12),
            ],
            [
                'actor'           => 'Admin: Adrian',
                'action_type'     => 'LOGIN_BLOCKED',
                'entity_modified' => 'Account: Driver_PX_02',
                'location'        => 'Depok',
                'risk_level'      => 'HIGH',
                'description'     => 'Login attempt blocked after 5 failed tries.',
                'created_at'      => now()->setTime(13, 40, 45),
            ],
            [
                'actor'           => 'Admin: Bintang',
                'action_type'     => 'PROFILE_VIEW',
                'entity_modified' => 'User: X_Cust_88',
                'location'        => 'Bogor',
                'risk_level'      => 'LOW',
                'description'     => 'User profile accessed for manual review.',
                'created_at'      => now()->setTime(13, 35, 10),
            ],
        ];

        foreach ($logs as $log) {
            AuditLog::create($log);
        }
    }
}
