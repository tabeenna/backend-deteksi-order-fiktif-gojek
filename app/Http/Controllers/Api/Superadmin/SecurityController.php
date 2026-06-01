<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecuritySetting;
use App\Services\FraudScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SecurityController extends Controller
{
    /**
     * GET /api/superadmin/security-settings
     * Returns all settings grouped to match the frontend layout.
     */
    public function index()
    {
        $all = SecuritySetting::all()->groupBy('group');

        $format = fn($group) => ($all[$group] ?? collect())->mapWithKeys(fn($s) => [
            $s->key => [
                'value'       => $this->castValue($s->value, $s->type),
                'label'       => $s->label,
                'description' => $s->description,
                'type'        => $s->type,
            ]
        ]);

        return response()->json([
            'message' => 'Security settings berhasil diambil.',
            'data'    => [
                'thresholds'   => $format('thresholds'),
                'weights'      => $format('weights'),
                'triggers'     => $format('triggers'),
                'auto_actions' => $format('auto_actions'),
                'alerts'       => $format('alerts'),
                // flat map for easy frontend consumption
                'flat'         => SecuritySetting::allAsArray(),
            ],
        ]);
    }

    /**
     * POST /api/superadmin/security-settings
     * Save all settings at once (matches the Save Changes button).
     *
     * Body (all optional, send only what changed):
     * {
     *   "low_to_medium": 31,
     *   "medium_to_high": 61,
     *   "weight_volume": 25,
     *   ...
     * }
     */
    public function update(Request $request)
    {
        $autoActionValues = ['none', 'flag', 'require_otp', 'auto_cancel', 'block'];
        $riskLevels       = ['Rendah', 'Sedang', 'Tinggi'];

        $validated = $request->validate([
            // Thresholds
            'low_to_medium'          => 'sometimes|integer|min:1|max:98',
            'medium_to_high'         => 'sometimes|integer|min:2|max:100',
            // Weights
            'weight_volume'          => 'sometimes|integer|min:0|max:100',
            'weight_cancellation'    => 'sometimes|integer|min:0|max:100',
            'weight_address'         => 'sometimes|integer|min:0|max:100',
            'weight_account_age'     => 'sometimes|integer|min:0|max:100',
            // Triggers
            'volume_orders_per_day'  => 'sometimes|integer|min:1',
            'cancellation_rate_pct'  => 'sometimes|integer|min:1|max:100',
            'address_change_count'   => 'sometimes|integer|min:1',
            'new_account_days'       => 'sometimes|integer|min:1|max:3650',
            // Auto-actions
            'auto_action_rendah'     => ['sometimes', Rule::in($autoActionValues)],
            'auto_action_sedang'     => ['sometimes', Rule::in($autoActionValues)],
            'auto_action_tinggi'     => ['sometimes', Rule::in($autoActionValues)],
            // Alerts
            'alert_enabled'          => 'sometimes|boolean',
            'alert_min_level'        => ['sometimes', Rule::in($riskLevels)],
            'alert_batch_count'      => 'sometimes|integer|min:1',
            'alert_batch_minutes'    => 'sometimes|integer|min:1|max:1440',
        ]);

        // Extra validation: low_to_medium must be less than medium_to_high
        $lowToMedium  = $validated['low_to_medium']  ?? SecuritySetting::get('low_to_medium', 31);
        $mediumToHigh = $validated['medium_to_high'] ?? SecuritySetting::get('medium_to_high', 61);
        if ($lowToMedium >= $mediumToHigh) {
            return response()->json([
                'message' => 'Low→Medium threshold must be less than Medium→High threshold.',
                'errors'  => ['low_to_medium' => ['Must be less than medium_to_high']],
            ], 422);
        }

        // Extra validation: weights must total 100 if all 4 are provided
        $weightKeys = ['weight_volume', 'weight_cancellation', 'weight_address', 'weight_account_age'];
        $allWeightsProvided = count(array_intersect(array_keys($validated), $weightKeys)) === 4;
        if ($allWeightsProvided) {
            $total = array_sum(array_intersect_key($validated, array_flip($weightKeys)));
            if ($total !== 100) {
                return response()->json([
                    'message' => "Factor weights must total 100. Got: {$total}.",
                    'errors'  => ['weights' => ["Total must be 100, got {$total}"]],
                ], 422);
            }
        }

        // Persist each setting
        foreach ($validated as $key => $value) {
            SecuritySetting::set($key, $value);
        }

        // Log the config change
        AuditLog::create([
            'user_id'         => Auth::id(),
            'actor'           => Auth::user()?->name ?? 'Superadmin',
            'action_type'     => 'CONFIG_CHANGED',
            'entity_modified' => 'Security Settings',
            'location'        => 'System',
            'risk_level'      => 'LOW',
            'description'     => 'Security settings updated: ' . implode(', ', array_keys($validated)),
        ]);

        return response()->json([
            'message' => 'Security settings berhasil disimpan.',
            'data'    => SecuritySetting::allAsArray(),
        ]);
    }

    /**
     * POST /api/superadmin/security-settings/reset
     * Reset all settings back to factory defaults.
     */
    public function reset()
    {
        $defaults = [
            'low_to_medium'         => 31,
            'medium_to_high'        => 61,
            'weight_volume'         => 25,
            'weight_cancellation'   => 25,
            'weight_address'        => 25,
            'weight_account_age'    => 25,
            'volume_orders_per_day' => 5,
            'cancellation_rate_pct' => 20,
            'address_change_count'  => 5,
            'new_account_days'      => 90,
            'auto_action_rendah'    => 'none',
            'auto_action_sedang'    => 'flag',
            'auto_action_tinggi'    => 'auto_cancel',
            'alert_enabled'         => true,
            'alert_min_level'       => 'Tinggi',
            'alert_batch_count'     => 5,
            'alert_batch_minutes'   => 10,
        ];

        foreach ($defaults as $key => $value) {
            SecuritySetting::set($key, $value);
        }

        AuditLog::create([
            'user_id'         => Auth::id(),
            'actor'           => Auth::user()?->name ?? 'Superadmin',
            'action_type'     => 'CONFIG_CHANGED',
            'entity_modified' => 'Security Settings',
            'location'        => 'System',
            'risk_level'      => 'LOW',
            'description'     => 'Security settings reset to factory defaults.',
        ]);

        return response()->json([
            'message' => 'Security settings berhasil direset ke default.',
            'data'    => SecuritySetting::allAsArray(),
        ]);
    }

    /**
     * POST /api/superadmin/security-settings/preview-score
     * Given a set of settings and a raw breakdown, preview what score + level would result.
     * Useful for the frontend preview bar.
     *
     * Body: { "low_to_medium": 25, "medium_to_high": 50, "score": 45 }
     */
    public function previewScore(Request $request)
    {
        $validated = $request->validate([
            'score'          => 'required|integer|min:0|max:100',
            'low_to_medium'  => 'required|integer|min:1|max:98',
            'medium_to_high' => 'required|integer|min:2|max:100',
        ]);

        $service = new FraudScoreService();
        $level   = $service->resolveLevel($validated['score'], [
            'low_to_medium'  => $validated['low_to_medium'],
            'medium_to_high' => $validated['medium_to_high'],
        ]);

        return response()->json([
            'message' => 'Preview score berhasil dihitung.',
            'data'    => [
                'score' => $validated['score'],
                'level' => $level,
            ],
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────

    private function castValue(string $value, string $type): mixed
    {
        return match ($type) {
            'integer' => (int) $value,
            'float'   => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default   => $value,
        };
    }
}
