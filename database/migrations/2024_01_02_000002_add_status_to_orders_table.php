<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 16)->default('pending')->after('source');
            $table->timestamp('confirmed_at')->nullable()->after('status');
            $table->index('status');
        });

        // Existing historical orders are treated as already handled so they
        // don't flood the new "incoming orders" panel or retroactively touch stock.
        DB::table('orders')->update([
            'status' => 'confirmed',
            'confirmed_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'confirmed_at']);
        });
    }
};
