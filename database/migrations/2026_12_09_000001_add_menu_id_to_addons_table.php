<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            // Add-on sekarang milik satu menu (dibuat oleh penjual pemilik menu).
            // nullable supaya data add-on lama (global) tidak error saat migrate.
            $table->foreignId('menu_id')
                ->nullable()
                ->after('id')
                ->constrained('menus')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('menu_id');
        });
    }
};
