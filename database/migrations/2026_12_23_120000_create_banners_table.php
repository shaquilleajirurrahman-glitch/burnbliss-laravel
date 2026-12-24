<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 60); // label kecil + tab slide di Beranda
            $table->string('judul_besar', 100)->nullable();
            $table->string('deskripsi', 255)->nullable();
            $table->string('teks_tombol', 40);
            $table->string('tautan', 60);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->date('mulai_tayang');
            $table->boolean('aktif')->default(true);
            $table->string('gambar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
