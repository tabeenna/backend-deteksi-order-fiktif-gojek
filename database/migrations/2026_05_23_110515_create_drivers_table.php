<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();

            $table->string('service');
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();

            $table->string('pickup');
            $table->text('pickup_note')->nullable();
            $table->decimal('pickup_lat', 10, 7)->nullable();
            $table->decimal('pickup_lng', 10, 7)->nullable();

            $table->string('destination');
            $table->text('destination_note')->nullable();
            $table->decimal('destination_lat', 10, 7)->nullable();
            $table->decimal('destination_lng', 10, 7)->nullable();

            $table->decimal('driver_lat', 10, 7)->nullable();
            $table->decimal('driver_lng', 10, 7)->nullable();

            $table->integer('fare_amount')->default(0);
            $table->string('distance')->nullable();
            $table->string('eta_pickup')->nullable();
            $table->string('eta_destination')->nullable();

            $table->integer('risk_score')->default(0);
            $table->string('risk_level')->default('Rendah');
            $table->string('status')->default('Aman');

            $table->string('account_age')->nullable();
            $table->string('cancel_rate')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('recommendation')->nullable();
            $table->json('indicators')->nullable();
            $table->json('route_coords')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_orders');
    }
};