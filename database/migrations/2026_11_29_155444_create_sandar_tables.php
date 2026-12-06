<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
    // Tabel Menus (pengganti tabel products)
    Schema::create('menus', function (Blueprint $table) {
        $table->id();
        $table->foreignId('seller_id')->constrained('users')->onDelete('cascade');
        $table->string('name');
        $table->integer('price');
        $table->integer('stock')->default(0);
        $table->boolean('is_available')->default(true);
        $table->string('image_url')->nullable();
        $table->timestamps();
    });

    // Tabel Add-ons (gorengan, topping, dll)
    Schema::create('addons', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->integer('price');
        $table->boolean('is_available')->default(true);
        $table->timestamps();
    });

    // Tabel Orders
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
        $table->string('queue_number')->nullable(); // Diisi otomatis saat bayar (mis. A-001)
        $table->string('pickup_time'); // Estimasi jam ambil (mis. "12:15")
        $table->integer('total_price');
        $table->string('status')->default('Menunggu Pembayaran');
        $table->string('payment_method')->nullable();
        $table->timestamp('paid_at')->nullable();
        $table->string('verification_code', 6)->nullable();
        $table->timestamps();
    });

    // Tabel Detail Item Pesanan
    Schema::create('order_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
        $table->foreignId('menu_id')->constrained('menus')->onDelete('cascade');
        $table->integer('quantity');
        $table->integer('price');
        $table->json('addons')->nullable(); // Menyimpan daftar add-on yang dipilih
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sandar_tables');
    }
};
