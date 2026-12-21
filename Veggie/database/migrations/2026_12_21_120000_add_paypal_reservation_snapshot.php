<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('paypal_payment_attempts', function (Blueprint $table) {
            $table->json('reservation_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('paypal_payment_attempts', function (Blueprint $table) {
            $table->dropColumn('reservation_snapshot');
        });
    }
};
