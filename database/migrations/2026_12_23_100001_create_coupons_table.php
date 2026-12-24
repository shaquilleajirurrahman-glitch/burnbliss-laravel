<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique(); // disimpan huruf besar
            $table->enum('jenis', ['persen', 'nominal']); // App\Enums\CouponType
            $table->unsignedInteger('nilai'); // persen (1-100) atau rupiah
            $table->unsignedInteger('min_belanja')->default(0); // dihitung dari item non-paket
            $table->date('berlaku_sampai'); // berlaku sampai akhir hari ini
            $table->unsignedInteger('batas_pemakaian')->default(0); // 0 = tanpa batas
            $table->boolean('aktif')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
