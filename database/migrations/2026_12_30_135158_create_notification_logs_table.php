<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 30)->default('whatsapp');
            $table->string('provider', 40);
            $table->string('recipient_phone', 20);
            $table->string('template_name', 80);
            $table->text('message');
            $table->nullableMorphs('notifiable');
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->json('provider_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};