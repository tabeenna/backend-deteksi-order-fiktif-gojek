
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('driver_order_reports')) {
            Schema::create('driver_order_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('driver_order_id')->nullable();

                $table->text('reason')->nullable();
                $table->string('status')->default('reported');

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_order_reports');
    }
};