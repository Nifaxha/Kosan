<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_id', 64)->unique();
            $table->enum('method', ['qris_midtrans', 'cash']);
            $table->unsignedBigInteger('amount');
            $table->enum('status', [
                'pending',
                'settlement',
                'expire',
                'cancel',
                'deny',
                'failure',
            ])->default('pending');
            $table->string('midtrans_transaction_id', 100)->nullable()->index();
            $table->string('qris_acquirer', 40)->nullable();
            $table->text('qr_string')->nullable();
            $table->text('qr_url')->nullable();
            $table->json('raw_charge_response')->nullable();
            $table->json('raw_webhook_payload')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};