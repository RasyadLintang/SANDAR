<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders', 'cash_amount')) $t->unsignedInteger('cash_amount')->nullable();
            if (!Schema::hasColumn('orders', 'qris_amount')) $t->unsignedInteger('qris_amount')->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $t) {
            if (Schema::hasColumn('orders', 'cash_amount')) $t->dropColumn('cash_amount');
            if (Schema::hasColumn('orders', 'qris_amount')) $t->dropColumn('qris_amount');
        });
    }
};