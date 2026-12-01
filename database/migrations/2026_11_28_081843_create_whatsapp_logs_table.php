<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // create_whatsapp_logs_table
public function up(): void
{
    Schema::create('whatsapp_logs', function (Blueprint $table) {
        $table->id();
        $table->string('type', 20)->default('manual'); // progress, reminder, chatbot, manual
        $table->string('target', 20);
        $table->text('message');
        $table->string('status', 10)->default('pending'); // pending, sent, failed
        $table->text('response')->nullable();
        $table->timestamps();
    });
}
public function down(): void
{
    Schema::dropIfExists('whatsapp_logs');
}
};