<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_order_id')->constrained('driver_orders')->cascadeOnDelete();
            $table->string('status');
            $table->timestamp('logged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_order_status_logs');
    }
};