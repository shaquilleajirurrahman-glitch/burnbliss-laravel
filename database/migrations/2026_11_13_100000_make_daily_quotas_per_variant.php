<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kuota produksi harian dipecah per VARIAN (Original, Oreo, Matcha, Brownie), bukan total satu hari.
 * Satu baris = satu tanggal + satu varian. Pemakaian dihitung ulang dari pesanan yang sudah ada
 * (semantik sama seperti sebelumnya: semua pesanan pada tanggal ambil tersebut). Kuota khusus lama
 * yang berlaku untuk seluruh produk tidak bisa dibagi ke varian, jadi tidak dibawa; tanggal tanpa
 * baris memakai kuota default per varian (config burnbliss.kuota_default).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('daily_quotas');

        Schema::create('daily_quotas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedInteger('kuota_maksimal');
            $table->unsignedInteger('kuota_terpakai')->default(0);
            $table->timestamps();

            $table->unique(['tanggal', 'product_variant_id']);
        });

        $default = (int) config('burnbliss.kuota_default', 30);

        $pemakaian = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('orders.tanggal_ambil as tanggal, order_items.product_variant_id as variant_id, SUM(order_items.jumlah) as total')
            ->groupBy('orders.tanggal_ambil', 'order_items.product_variant_id')
            ->get();

        foreach ($pemakaian->chunk(200) as $kelompok) {
            DB::table('daily_quotas')->insert($kelompok->map(fn ($baris) => [
                'tanggal' => $baris->tanggal,
                'product_variant_id' => $baris->variant_id,
                'kuota_maksimal' => max($default, (int) $baris->total),
                'kuota_terpakai' => (int) $baris->total,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_quotas');

        Schema::create('daily_quotas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedInteger('kuota_maksimal');
            $table->unsignedInteger('kuota_terpakai')->default(0);
            $table->timestamps();
        });
    }
};
