<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('paypal_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('paypal_order_id')->nullable()->unique();
            $table->string('capture_id')->nullable()->unique();
            $table->uuid('capture_request_id')->unique();
            $table->timestamp('capture_requested_at')->nullable();
            $table->uuid('lease_token')->nullable();
            $table->timestamp('lease_until')->nullable();
            $table->string('status')->default('creating');
            $table->string('quote_fingerprint', 64);
            $table->unsignedBigInteger('address_id');
            $table->string('discount_code')->nullable();
            $table->decimal('amount_vnd', 15, 2);
            $table->decimal('amount_usd', 12, 2);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paypal_payment_attempts');
    }
};
