<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kuota harian bawaan PER VARIAN (isian "Kuota harian varian" di form produk).
 * Dipakai pada tanggal yang belum punya baris di daily_quotas; Koordinator tetap bisa
 * menimpanya untuk tanggal tertentu di halaman Kuota Produksi. Varian yang sudah ada
 * mendapat 30 pcs, sama dengan angka global sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedSmallInteger('kuota_harian')->default(30)->after('stok');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('kuota_harian');
        });
    }
};
