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
            if (!Schema::hasColumn('drivers', 'operational_city')) {
                $table->string('operational_city')->nullable()->after('registration_status');
            }

            if (!Schema::hasColumn('drivers', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable()->after('operational_city');
            }

            if (!Schema::hasColumn('drivers', 'vehicle_brand')) {
                $table->string('vehicle_brand')->nullable()->after('vehicle_type');
            }

            if (!Schema::hasColumn('drivers', 'vehicle_model')) {
                $table->string('vehicle_model')->nullable()->after('vehicle_brand');
            }

            if (!Schema::hasColumn('drivers', 'plate_number')) {
                $table->string('plate_number')->nullable()->after('vehicle_model');
            }

            if (!Schema::hasColumn('drivers', 'vehicle_year')) {
                $table->string('vehicle_year')->nullable()->after('plate_number');
            }

            if (!Schema::hasColumn('drivers', 'vehicle_color')) {
                $table->string('vehicle_color')->nullable()->after('vehicle_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            foreach ([
                'operational_city',
                'vehicle_type',
                'vehicle_brand',
                'vehicle_model',
                'plate_number',
                'vehicle_year',
                'vehicle_color',
            ] as $column) {
                if (Schema::hasColumn('drivers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};