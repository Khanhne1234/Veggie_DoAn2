<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('capture_id');
            $table->uuid('request_id')->unique();
            $table->uuid('processing_token')->nullable();
            $table->string('requested_by_type');
            $table->unsignedBigInteger('requested_by_user_id')->nullable();
            $table->string('paypal_refund_id')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('first_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
    }
};
