<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drivers')) {
            return;
        }

        Schema::table('drivers', function (Blueprint $table) {
            // OTP
            if (!Schema::hasColumn('drivers', 'otp_verified_at')) {
                $table->timestamp('otp_verified_at')->nullable();
            }

            // Profil operasional
            if (!Schema::hasColumn('drivers', 'operational_city')) {
                $table->string('operational_city')->nullable();
            }

            // Kendaraan
            if (!Schema::hasColumn('drivers', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'vehicle_brand')) {
                $table->string('vehicle_brand')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'vehicle_model')) {
                $table->string('vehicle_model')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'plate_number')) {
                $table->string('plate_number')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'vehicle_year')) {
                $table->string('vehicle_year')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'vehicle_color')) {
                $table->string('vehicle_color')->nullable();
            }

            // Foto wajah / dokumen
            if (!Schema::hasColumn('drivers', 'face_photo')) {
                $table->string('face_photo')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'ktp_photo')) {
                $table->string('ktp_photo')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'sim_photo')) {
                $table->string('sim_photo')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'stnk_photo')) {
                $table->string('stnk_photo')->nullable();
            }

            // Rekening bank
            if (!Schema::hasColumn('drivers', 'bank_name')) {
                $table->string('bank_name')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'bank_account_name')) {
                $table->string('bank_account_name')->nullable();
            }

            if (!Schema::hasColumn('drivers', 'bank_account_number')) {
                $table->string('bank_account_number')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('drivers')) {
            return;
        }

        Schema::table('drivers', function (Blueprint $table) {
            foreach ([
                'otp_verified_at',
                'operational_city',
                'vehicle_type',
                'vehicle_brand',
                'vehicle_model',
                'plate_number',
                'vehicle_year',
                'vehicle_color',
                'face_photo',
                'ktp_photo',
                'sim_photo',
                'stnk_photo',
                'bank_name',
                'bank_account_name',
                'bank_account_number',
            ] as $column) {
                if (Schema::hasColumn('drivers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};