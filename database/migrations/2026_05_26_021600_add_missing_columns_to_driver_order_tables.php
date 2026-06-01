<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('driver_orders')) {
            Schema::table('driver_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_orders', 'order_code')) {
                    $table->string('order_code')->nullable()->unique()->after('id');
                }

                if (!Schema::hasColumn('driver_orders', 'driver_id')) {
                    $table->unsignedBigInteger('driver_id')->nullable()->after('order_code');
                }

                if (!Schema::hasColumn('driver_orders', 'service')) {
                    $table->string('service')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'customer_name')) {
                    $table->string('customer_name')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'customer_phone')) {
                    $table->string('customer_phone')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'pickup')) {
                    $table->string('pickup')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'pickup_note')) {
                    $table->text('pickup_note')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'pickup_lat')) {
                    $table->decimal('pickup_lat', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'pickup_lng')) {
                    $table->decimal('pickup_lng', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'destination')) {
                    $table->string('destination')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'destination_note')) {
                    $table->text('destination_note')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'destination_lat')) {
                    $table->decimal('destination_lat', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'destination_lng')) {
                    $table->decimal('destination_lng', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'driver_lat')) {
                    $table->decimal('driver_lat', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'driver_lng')) {
                    $table->decimal('driver_lng', 10, 7)->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'fare_amount')) {
                    $table->integer('fare_amount')->default(0);
                }

                if (!Schema::hasColumn('driver_orders', 'distance')) {
                    $table->string('distance')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'eta_pickup')) {
                    $table->string('eta_pickup')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'eta_destination')) {
                    $table->string('eta_destination')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'risk_score')) {
                    $table->integer('risk_score')->default(0);
                }

                if (!Schema::hasColumn('driver_orders', 'risk_level')) {
                    $table->string('risk_level')->default('Rendah');
                }

                if (!Schema::hasColumn('driver_orders', 'status')) {
                    $table->string('status')->default('Aman');
                }

                if (!Schema::hasColumn('driver_orders', 'account_age')) {
                    $table->string('account_age')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'cancel_rate')) {
                    $table->string('cancel_rate')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'payment_method')) {
                    $table->string('payment_method')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'recommendation')) {
                    $table->text('recommendation')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'indicators')) {
                    $table->json('indicators')->nullable();
                }

                if (!Schema::hasColumn('driver_orders', 'route_coords')) {
                    $table->json('route_coords')->nullable();
                }
            });
        }

        if (Schema::hasTable('driver_order_chats')) {
            Schema::table('driver_order_chats', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_order_chats', 'driver_order_id')) {
                    $table->unsignedBigInteger('driver_order_id')->nullable()->after('id');
                }

                if (!Schema::hasColumn('driver_order_chats', 'sender')) {
                    $table->string('sender')->default('driver');
                }

                if (!Schema::hasColumn('driver_order_chats', 'message')) {
                    $table->text('message')->nullable();
                }

                if (!Schema::hasColumn('driver_order_chats', 'sent_at')) {
                    $table->timestamp('sent_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('driver_order_notes')) {
            Schema::table('driver_order_notes', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_order_notes', 'driver_order_id')) {
                    $table->unsignedBigInteger('driver_order_id')->nullable()->after('id');
                }

                if (!Schema::hasColumn('driver_order_notes', 'note')) {
                    $table->text('note')->nullable();
                }
            });
        }

        if (Schema::hasTable('driver_order_reports')) {
            Schema::table('driver_order_reports', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_order_reports', 'driver_order_id')) {
                    $table->unsignedBigInteger('driver_order_id')->nullable()->after('id');
                }

                if (!Schema::hasColumn('driver_order_reports', 'report_code')) {
                    $table->string('report_code')->nullable()->unique();
                }

                if (!Schema::hasColumn('driver_order_reports', 'reason')) {
                    $table->text('reason')->nullable();
                }

                if (!Schema::hasColumn('driver_order_reports', 'status')) {
                    $table->string('status')->default('waiting_admin_review');
                }

                if (!Schema::hasColumn('driver_order_reports', 'reported_at')) {
                    $table->timestamp('reported_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('driver_order_status_logs')) {
            Schema::table('driver_order_status_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('driver_order_status_logs', 'driver_order_id')) {
                    $table->unsignedBigInteger('driver_order_id')->nullable()->after('id');
                }

                if (!Schema::hasColumn('driver_order_status_logs', 'status')) {
                    $table->string('status')->nullable();
                }

                if (!Schema::hasColumn('driver_order_status_logs', 'logged_at')) {
                    $table->timestamp('logged_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        //
    }
};