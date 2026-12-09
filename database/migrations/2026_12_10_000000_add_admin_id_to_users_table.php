<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('users', 'admin_id')) {
            Schema::table('users', function (Blueprint $t) {
                $t->unsignedBigInteger('admin_id')->nullable()->after('role');
            });
        }
        try {
            Schema::table('users', function (Blueprint $t) {
                $t->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // foreign key sudah ada, lewati
        }
    }
    public function down(): void {
        try {
            Schema::table('users', function (Blueprint $t) { $t->dropForeign(['admin_id']); });
        } catch (\Throwable $e) {}
        if (Schema::hasColumn('users', 'admin_id')) {
            Schema::table('users', function (Blueprint $t) { $t->dropColumn('admin_id'); });
        }
    }
};