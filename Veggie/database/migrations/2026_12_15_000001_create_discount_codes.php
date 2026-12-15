<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('type', ['fixed', 'percent']);
            $table->decimal('value', 12, 2);
            $table->unsignedInteger('usage_limit');
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('discount_code')->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
        });
        DB::table('permissions')->updateOrInsert(['name' => 'manage_discounts']);
        $permission = DB::table('permissions')->where('name', 'manage_discounts')->value('id');
        foreach (DB::table('roles')->whereIn('name', ['admin', 'staff'])->pluck('id') as $role) {
            DB::table('role_permissions')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'manage_discounts')->delete();
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount_code', 'discount_amount']);
        });
        Schema::dropIfExists('discount_codes');
    }
};
