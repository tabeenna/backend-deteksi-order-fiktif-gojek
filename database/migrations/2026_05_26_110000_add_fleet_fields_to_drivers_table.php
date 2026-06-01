<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'driver_status')) {
                // on_trip | available | offline
                $table->string('driver_status')->default('available')->after('status');
            }
            if (!Schema::hasColumn('drivers', 'rating')) {
                $table->decimal('rating', 3, 2)->default(5.00)->after('driver_status');
            }
            if (!Schema::hasColumn('drivers', 'fictive_order_rate')) {
                // percentage of suspected fictive orders e.g. 4.2
                $table->decimal('fictive_order_rate', 5, 2)->default(0.00)->after('rating');
            }
            if (!Schema::hasColumn('drivers', 'recent_flag')) {
                $table->string('recent_flag')->nullable()->after('fictive_order_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['driver_status', 'rating', 'fictive_order_rate', 'recent_flag']);
        });
    }
};
