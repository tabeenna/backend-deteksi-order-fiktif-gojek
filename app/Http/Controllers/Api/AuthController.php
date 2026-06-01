<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function getNextRoute(?Driver $driver, string $role = 'driver'): string
    {
        if ($role === 'admin') {
            return '/admin';
        }

        if ($role === 'superadmin') {
            return '/superadmin';
        }

        if (!$driver) {
            return '/driver';
        }

        return match ($driver->registration_status) {
            'pending_otp' => '/verify-otp',
            'otp_verified' => '/complete-profile',
            'profile_completed' => '/upload-ktp',
            'ktp_uploaded' => '/upload-face',
            'face_uploaded' => '/bank-detail',
            'bank_completed' => '/registration-success',
            'active' => '/driver',
            default => '/driver',
        };
    }

    public function registerDriver(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $otpCode = '123456';

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'driver',
            ]);

            $driver = Driver::create([
                'user_id' => $user->id,
                'full_name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? 'Malang',
                'status' => 'pending',
                'otp_code' => $otpCode,
                'registration_status' => 'pending_otp',
            ]);

            $token = $user->createToken('driver-token')->plainTextToken;

            return [
                'user' => $user,
                'driver' => $driver,
                'token' => $token,
                'otp_simulation' => $otpCode,
                'next_route' => $this->getNextRoute($driver, 'driver'),
            ];
        });

        return response()->json([
            'message' => 'Akun driver berhasil dibuat. Silakan verifikasi OTP.',
            'data' => $result,
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $user->load('driver');

        $token = $user->createToken($user->role . '-token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $user,
                'driver' => $user->driver,
                'token' => $token,
                'next_route' => $this->getNextRoute($user->driver, $user->role),
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $user->load('driver');

        return response()->json([
            'message' => 'Data akun berhasil diambil.',
            'data' => [
                'user' => $user,
                'driver' => $user->driver,
                'next_route' => $this->getNextRoute($user->driver, $user->role),
            ],
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $driver = $user->driver;

        if (!$driver) {
            return response()->json([
                'message' => 'Data driver tidak ditemukan.',
            ], 404);
        }

        if ($driver->otp_code !== $validated['otp_code']) {
            return response()->json([
                'message' => 'Kode OTP tidak sesuai.',
            ], 422);
        }

        $driver->update([
            'otp_verified_at' => now(),
            'registration_status' => 'otp_verified',
        ]);

        return response()->json([
            'message' => 'OTP berhasil diverifikasi.',
            'data' => [
                'user' => $user,
                'driver' => $driver->fresh(),
                'next_route' => $this->getNextRoute($driver->fresh(), 'driver'),
            ],
        ]);
    }

    public function completeProfile(Request $request)
{
    $validated = $request->validate([
        'operational_city' => ['required', 'string', 'max:100'],
        'vehicle_type' => ['required', 'string', 'max:50'],
        'vehicle_brand' => ['required', 'string', 'max:100'],
        'vehicle_model' => ['required', 'string', 'max:100'],
        'plate_number' => ['required', 'string', 'max:30'],
        'vehicle_year' => ['required', 'string', 'max:10'],
    ]);

    $user = $request->user();
    $driver = $user->driver;

    if (!$driver) {
        return response()->json([
            'message' => 'Data driver tidak ditemukan.',
        ], 404);
    }

    $driver->update([
        'city' => $validated['operational_city'],
        'operational_city' => $validated['operational_city'],
        'vehicle_type' => $validated['vehicle_type'],
        'vehicle_brand' => $validated['vehicle_brand'],
        'vehicle_model' => $validated['vehicle_model'],
        'plate_number' => $validated['plate_number'],
        'vehicle_year' => $validated['vehicle_year'],
        'registration_status' => 'profile_completed',
    ]);

    return response()->json([
        'message' => 'Data operasional dan kendaraan berhasil disimpan.',
        'data' => [
            'user' => $user->fresh(),
            'driver' => $driver->fresh(),
            'next_route' => $this->getNextRoute($driver->fresh(), 'driver'),
        ],
    ]);
}

    public function uploadKtp(Request $request)
    {
        $validated = $request->validate([
            'ktp_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $user = $request->user();
        $driver = $user->driver;

        if (!$driver) {
            return response()->json([
                'message' => 'Data driver tidak ditemukan.',
            ], 404);
        }

        $path = $validated['ktp_photo']->store('driver-documents/ktp', 'public');

        $driver->update([
            'ktp_photo' => $path,
            'registration_status' => 'ktp_uploaded',
        ]);

        return response()->json([
            'message' => 'Foto KTP berhasil diunggah.',
            'data' => [
                'driver' => $driver->fresh(),
                'next_route' => $this->getNextRoute($driver->fresh(), 'driver'),
            ],
        ]);
    }

    public function uploadFace(Request $request)
    {
        $validated = $request->validate([
            'face_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $user = $request->user();
        $driver = $user->driver;

        if (!$driver) {
            return response()->json([
                'message' => 'Data driver tidak ditemukan.',
            ], 404);
        }

        $path = $validated['face_photo']->store('driver-documents/faces', 'public');

        $driver->update([
            'face_photo' => $path,
            'registration_status' => 'face_uploaded',
        ]);

        return response()->json([
            'message' => 'Foto wajah berhasil diunggah.',
            'data' => [
                'driver' => $driver->fresh(),
                'next_route' => $this->getNextRoute($driver->fresh(), 'driver'),
            ],
        ]);
    }

    public function bankDetail(Request $request)
{
    $validated = $request->validate([
        'bank_name' => ['required', 'string', 'max:100'],
        'bank_account_name' => ['required', 'string', 'max:100'],
        'bank_account_number' => ['required', 'string', 'max:50'],
        'operational_city' => ['nullable', 'string', 'max:100'],
    ]);

    $user = $request->user();
    $driver = $user->driver;

    if (!$driver) {
        return response()->json([
            'message' => 'Data driver tidak ditemukan.',
        ], 404);
    }

    $driver->update([
        'bank_name' => $validated['bank_name'],
        'bank_account_name' => $validated['bank_account_name'],
        'bank_account_number' => $validated['bank_account_number'],
        'operational_city' => $validated['operational_city'] ?? $driver->operational_city ?? $driver->city ?? 'Malang',
        'registration_status' => 'active',
        'status' => 'active',
    ]);

    return response()->json([
        'message' => 'Data bank berhasil disimpan. Akun driver sudah aktif.',
        'data' => [
            'user' => $user->fresh(),
            'driver' => $driver->fresh(),
            'next_route' => '/driver',
        ],
    ]);
}

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}