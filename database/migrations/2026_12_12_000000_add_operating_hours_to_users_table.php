<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'open_time')) {
                $t->string('open_time', 5)->default('07:00');
            }
            if (!Schema::hasColumn('users', 'close_time')) {
                $t->string('close_time', 5)->default('18:00');
            }
            if (!Schema::hasColumn('users', 'last_order_time')) {
                $t->string('last_order_time', 5)->default('17:30');
            }
            if (!Schema::hasColumn('users', 'is_open')) {
                $t->boolean('is_open')->default(true);
            }
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $t) {
            foreach (['open_time', 'close_time', 'last_order_time', 'is_open'] as $c) {
                if (Schema::hasColumn('users', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
