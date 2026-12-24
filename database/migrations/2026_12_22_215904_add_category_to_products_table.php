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
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->string('tagline', 60)->nullable()->after('deskripsi'); // label kecil di kartu, mis. "100% Elle & Vire"
            $table->string('badge', 30)->nullable()->after('tagline'); // mis. "Best Seller", "Favorit", "New"
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['tagline', 'badge']);
        });
    }
};
