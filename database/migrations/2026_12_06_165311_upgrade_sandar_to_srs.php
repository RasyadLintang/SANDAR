<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedSmallInteger('prep_minutes')->default(10); // estimasi waktu penyiapan
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->unique(); // referensi transaksi payment gateway
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true); // admin bisa menonaktifkan akun penjual
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('cascade');
            $table->string('title');
            $table->string('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Status lama "Selesai" sekarang bernama "Diambil" (sesuai alur di PDF)
        DB::table('orders')->where('status', 'Selesai')->update(['status' => 'Diambil']);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['payment_reference']);
            $table->dropColumn('payment_reference');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn('prep_minutes');
        });

        DB::table('orders')->where('status', 'Diambil')->update(['status' => 'Selesai']);
    }
};