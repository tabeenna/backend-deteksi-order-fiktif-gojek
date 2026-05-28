<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drivers')) {
            Schema::create('drivers', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('user_id')->nullable();

                $table->string('full_name')->nullable();
                $table->string('phone')->nullable();
                $table->string('city')->nullable();

                $table->string('status')->default('pending');
                $table->string('otp_code')->nullable();
                $table->string('registration_status')->default('pending_otp');

                // Cadangan field kendaraan, biar halaman driver/account tidak error
                $table->string('vehicle_type')->nullable();
                $table->string('vehicle_brand')->nullable();
                $table->string('vehicle_plate')->nullable();
                $table->string('vehicle_color')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};