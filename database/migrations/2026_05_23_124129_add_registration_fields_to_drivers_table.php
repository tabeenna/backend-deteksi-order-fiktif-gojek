<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('otp_code')->nullable()->after('status');
            $table->timestamp('otp_verified_at')->nullable()->after('otp_code');

            $table->date('birth_date')->nullable()->after('otp_verified_at');
            $table->string('gender')->nullable()->after('birth_date');
            $table->text('address')->nullable()->after('gender');

            $table->string('ktp_number')->nullable()->after('address');
            $table->string('ktp_photo')->nullable()->after('ktp_number');
            $table->string('face_photo')->nullable()->after('ktp_photo');

            $table->string('bank_name')->nullable()->after('face_photo');
            $table->string('bank_account_name')->nullable()->after('bank_name');
            $table->string('bank_account_number')->nullable()->after('bank_account_name');

            $table->string('operational_city')->nullable()->after('bank_account_number');

            $table->string('registration_status')
                ->default('pending_otp')
                ->after('operational_city');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn([
                'otp_code',
                'otp_verified_at',
                'birth_date',
                'gender',
                'address',
                'ktp_number',
                'ktp_photo',
                'face_photo',
                'bank_name',
                'bank_account_name',
                'bank_account_number',
                'operational_city',
                'registration_status',
            ]);
        });
    }
};