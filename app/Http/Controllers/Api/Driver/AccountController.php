<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
            ], 401);
        }

        $driver = DB::table('drivers')
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'message' => 'Data driver tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Data akun driver berhasil diambil.',
            'data' => $this->formatAccount($user, $driver),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
            ], 401);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'operational_city' => ['nullable', 'string', 'max:100'],
        ]);

        DB::table('users')
            ->where('id', $user->id)
            ->update([
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'updated_at' => now(),
            ]);

        DB::table('drivers')
            ->where('user_id', $user->id)
            ->update([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['operational_city'] ?? null,
                'operational_city' => $validated['operational_city'] ?? null,
                'updated_at' => now(),
            ]);

        $freshUser = DB::table('users')->where('id', $user->id)->first();
        $driver = DB::table('drivers')->where('user_id', $user->id)->first();

        return response()->json([
            'message' => 'Profil driver berhasil diperbarui.',
            'data' => $this->formatAccount($freshUser, $driver),
        ]);
    }

    public function updateVehicle(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
            ], 401);
        }

        $validated = $request->validate([
            'vehicle_type' => ['nullable', 'string', 'max:100'],
            'vehicle_brand' => ['nullable', 'string', 'max:100'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'plate_number' => ['nullable', 'string', 'max:50'],
            'vehicle_year' => ['nullable', 'string', 'max:10'],
            'vehicle_color' => ['nullable', 'string', 'max:50'],
        ]);

        DB::table('drivers')
            ->where('user_id', $user->id)
            ->update([
                'vehicle_type' => $validated['vehicle_type'] ?? null,
                'vehicle_brand' => $validated['vehicle_brand'] ?? null,
                'vehicle_model' => $validated['vehicle_model'] ?? null,
                'plate_number' => $validated['plate_number'] ?? null,
                'vehicle_year' => $validated['vehicle_year'] ?? null,
                'vehicle_color' => $validated['vehicle_color'] ?? null,
                'updated_at' => now(),
            ]);

        $freshUser = DB::table('users')->where('id', $user->id)->first();
        $driver = DB::table('drivers')->where('user_id', $user->id)->first();

        return response()->json([
            'message' => 'Data kendaraan berhasil diperbarui.',
            'data' => $this->formatAccount($freshUser, $driver),
        ]);
    }

    public function updateBank(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized. Silakan login ulang sebagai driver.',
            ], 401);
        }

        $validated = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ]);

        DB::table('drivers')
            ->where('user_id', $user->id)
            ->update([
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'updated_at' => now(),
            ]);

        $freshUser = DB::table('users')->where('id', $user->id)->first();
        $driver = DB::table('drivers')->where('user_id', $user->id)->first();

        return response()->json([
            'message' => 'Data rekening bank berhasil diperbarui.',
            'data' => $this->formatAccount($freshUser, $driver),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user && method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    private function formatAccount($user, $driver): array
    {
        $fullName = $driver->full_name ?? $user->name ?? 'Driver';

        return [
            'profile' => [
                'driver_id' => 'DRV-2026-' . str_pad($driver->id, 3, '0', STR_PAD_LEFT),
                'full_name' => $fullName,
                'initials' => $this->makeInitials($fullName),
                'email' => $user->email ?? '-',
                'phone' => $driver->phone ?? '-',
                'operational_city' => $driver->operational_city ?? $driver->city ?? 'Malang',
                'status' => $driver->status ?? 'Aktif',
                'registration_status' => $driver->registration_status ?? 'verified',
            ],

            'stats' => [
                'rating' => '5.0',
                'completed_orders' => DB::table('driver_orders')
                    ->whereIn('status', ['Selesai', 'completed'])
                    ->count(),
                'cancellation_rate' => '0%',
                'account_status' => 'Aktif',
            ],

            'vehicle' => [
                'vehicle_type' => $driver->vehicle_type ?? 'GoRide',
                'vehicle_brand' => $driver->vehicle_brand ?? '-',
                'vehicle_model' => $driver->vehicle_model ?? '-',
                'plate_number' => $driver->plate_number ?? '-',
                'vehicle_year' => $driver->vehicle_year ?? '-',
                'vehicle_color' => $driver->vehicle_color ?? '-',
                'status' => 'Aktif',
            ],

            'bank' => [
                'bank_name' => $driver->bank_name ?? '-',
                'bank_account_name' => $driver->bank_account_name ?? '-',
                'bank_account_number' => $driver->bank_account_number ?? '-',
                'bank_account_number_masked' => $this->maskAccountNumber($driver->bank_account_number ?? ''),
                'status' => 'Terverifikasi',
            ],

            'documents' => [
                [
                    'name' => 'KTP',
                    'status' => $driver->ktp_photo ? 'Terverifikasi' : 'Belum Upload',
                    'desc' => $driver->ktp_photo ? 'Identitas driver sudah valid.' : 'Dokumen KTP belum tersedia.',
                    'icon' => 'ID',
                ],
                [
                    'name' => 'Foto Wajah',
                    'status' => $driver->face_photo ? 'Terverifikasi' : 'Belum Upload',
                    'desc' => $driver->face_photo ? 'Foto wajah sesuai dengan data akun.' : 'Foto wajah belum tersedia.',
                    'icon' => 'FW',
                ],
                [
                    'name' => 'Data Kendaraan',
                    'status' => $driver->plate_number ? 'Aktif' : 'Belum Lengkap',
                    'desc' => $driver->plate_number ? 'Kendaraan siap digunakan untuk menerima order.' : 'Data kendaraan belum lengkap.',
                    'icon' => 'DK',
                ],
                [
                    'name' => 'Rekening Bank',
                    'status' => $driver->bank_account_number ? 'Terverifikasi' : 'Belum Lengkap',
                    'desc' => $driver->bank_account_number ? 'Rekening aktif untuk pencairan saldo.' : 'Data rekening belum lengkap.',
                    'icon' => 'RB',
                ],
            ],
        ];
    }

    private function makeInitials(string $name): string
    {
        $words = explode(' ', trim($name));

        if (count($words) === 1) {
            return strtoupper(substr($words[0], 0, 2));
        }

        return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    }

    private function maskAccountNumber(string $number): string
    {
        if (!$number) {
            return '••••';
        }

        if (strlen($number) <= 4) {
            return '•••• ' . $number;
        }

        return '•••• •••• ' . substr($number, -4);
    }
}