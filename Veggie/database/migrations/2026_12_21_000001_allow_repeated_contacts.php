<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropUnique(['phone_number']);
        });
    }

    public function down(): void
    {
        foreach (['email', 'phone_number'] as $column) {
            if (DB::table('contacts')->select($column)->groupBy($column)->havingRaw('COUNT(*) > 1')->exists()) {
                throw new \RuntimeException('Không thể khôi phục ràng buộc duy nhất vì đã có liên hệ trùng.');
            }
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->unique('email');
            $table->unique('phone_number');
        });
    }
};
