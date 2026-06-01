<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor')->default('System');       // e.g. "Nabila Putri" or "System"
            $table->string('action_type');                    // ACCESS_REVOKED, CONFIG_CHANGED, etc.
            $table->string('entity_modified')->nullable();    // e.g. "User: ID_9921_Beta"
            $table->string('location')->nullable();           // e.g. "Jakarta"
            $table->string('risk_level')->nullable();         // HIGH, MEDIUM, LOW, NONE
            $table->text('description')->nullable();          // free-text detail
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
