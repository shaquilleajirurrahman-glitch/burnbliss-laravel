<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Varian penentu ketersediaan paket: paket dianggap "Habis hari ini" bila salah satu varian
     * penentunya kehabisan stok atau kuota pada tanggal ambil. Opsional; paket tanpa varian
     * penentu selalu tersedia. Paket tetap tidak punya stok/kuota sendiri.
     */
    public function up(): void
    {
        Schema::create('package_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->unique(['package_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_variants');
    }
};
