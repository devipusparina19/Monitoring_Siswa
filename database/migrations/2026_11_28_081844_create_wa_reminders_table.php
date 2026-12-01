<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // create_wa_reminders_table
public function up(): void
{
    Schema::create('wa_reminders', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->text('message');
        $table->unsignedTinyInteger('day_of_week')->nullable(); // 1=Senin ... 7=Minggu, null=setiap hari
        $table->time('send_time');
        $table->boolean('is_active')->default(true);
        $table->date('last_sent_on')->nullable();
        $table->timestamps();
    });
}
public function down(): void
{
    Schema::dropIfExists('wa_reminders');
}
};