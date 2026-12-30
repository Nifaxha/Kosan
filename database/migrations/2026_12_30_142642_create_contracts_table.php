<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number', 40)->unique();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->restrictOnDelete();
            $table->string('template_version', 20)->default('1.0');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('billing_day_mode', ['contract_start', 'custom'])->default('contract_start');
            $table->unsignedTinyInteger('billing_day');
            $table->unsignedBigInteger('monthly_rent');
            $table->unsignedBigInteger('deposit_amount')->default(0);
            $table->longText('rendered_content');
            $table->enum('status', [
                'draft',
                'pending_signature',
                'active',
                'expired',
                'terminated',
            ])->default('draft');
            $table->string('signature_image_path')->nullable();
            $table->string('signed_pdf_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_user_agent', 255)->nullable();
            $table->char('document_hash', 64)->nullable();
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->text('termination_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'end_date']);
            $table->index(['tenant_id', 'status']);
            $table->index(['room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};