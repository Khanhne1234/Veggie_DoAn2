<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->string('location_version', 10)->nullable();
            $table->string('province_code', 20)->nullable();
            $table->string('province_name')->nullable();
            $table->string('district_code', 20)->nullable();
            $table->string('district_name')->nullable();
            $table->string('ward_code', 20)->nullable();
            $table->string('ward_name')->nullable();
            $table->string('street_address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipping_addresses', function (Blueprint $table) {
            $table->dropColumn(['location_version', 'province_code', 'province_name', 'district_code', 'district_name', 'ward_code', 'ward_name', 'street_address']);
        });
    }
};
