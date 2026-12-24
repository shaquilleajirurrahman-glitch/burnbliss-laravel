<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Akun pelanggan opsional (terpisah dari users internal). Tamu tetap bisa checkout tanpa akun.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable(); // dinormalisasi: 08xxxxxxxxxx
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // Token reset password pelanggan (tabel terpisah agar tidak bentrok dengan email akun internal).
        Schema::create('customer_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');
        Schema::dropIfExists('customers');
    }
};
