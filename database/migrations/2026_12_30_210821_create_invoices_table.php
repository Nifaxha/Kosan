<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->date('due_date');
            $table->unsignedBigInteger('base_amount');
            $table->unsignedBigInteger('extra_amount')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->enum('status', ['unpaid', 'overdue', 'paid', 'void'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->enum('paid_method', ['qris_midtrans', 'cash'])->nullable();
            $table->string('receipt_number', 40)->nullable()->unique();
            $table->string('receipt_pdf_path')->nullable();
            $table->timestamp('reminder_h_minus_3_sent_at')->nullable();
            $table->timestamp('reminder_h_sent_at')->nullable();
            $table->timestamp('reminder_h_plus_3_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['contract_id', 'period_year', 'period_month'], 'invoices_contract_period_unique');
            $table->index(['status', 'due_date']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};