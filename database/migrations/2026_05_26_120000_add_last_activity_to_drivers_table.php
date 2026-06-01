<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'last_activity')) {
                // Human-readable string e.g. "Just active", "2 hours ago", "Yesterday, 18:05"
                $table->string('last_activity')->nullable()->after('recent_flag');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('last_activity');
        });
    }
};
