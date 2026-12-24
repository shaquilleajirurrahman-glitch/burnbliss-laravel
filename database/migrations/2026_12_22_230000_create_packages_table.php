<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paket bundling: harga khusus untuk beberapa item sekaligus. Tidak punya stok/kuota harian
     * dan tidak terkena kupon. Isi paket berupa teks (satu baris = satu butir isi).
     */
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->text('deskripsi')->nullable();
            $table->text('isi'); // satu baris per butir isi paket
            $table->unsignedInteger('harga');
            $table->unsignedInteger('harga_normal'); // jumlah harga satuan, dasar "Hemat"
            $table->string('badge', 30)->nullable();
            $table->string('gambar')->nullable();
            $table->boolean('aktif')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
