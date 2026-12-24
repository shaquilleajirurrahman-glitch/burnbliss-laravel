<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * total_harga = jumlah yang dibayar (setelah diskon). diskon dicatat terpisah; subtotal = total_harga + diskon.
     * Pesanan tamu: customer_id kosong.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->after('total_harga')->constrained()->restrictOnDelete();
            $table->string('kode_kupon', 30)->nullable()->after('coupon_id'); // snapshot kode saat checkout
            $table->unsignedInteger('diskon')->default(0)->after('kode_kupon');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['kode_kupon', 'diskon']);
        });
    }
};
