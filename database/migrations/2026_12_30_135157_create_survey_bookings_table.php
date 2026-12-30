<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('visitor_name', 120);
            $table->string('visitor_phone', 20);
            $table->date('scheduled_date');
            $table->time('scheduled_time');
            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'rescheduled',
                'completed',
                'cancelled',
            ])->default('pending');
            $table->string('active_slot_key', 64)->nullable()->unique();
            $table->string('approved_day_key', 40)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'scheduled_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_bookings');
    }
};