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
        Schema::table('detil_penjualans', function (Blueprint $table) {
            // Tambah kolom diskon setelah harga_produk
            // Gunakan integer biar fleksibel (bisa lebih besar dari 255)
            $table->integer('diskon')->default(0)->after('harga_produk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detil_penjualans', function (Blueprint $table) {
            $table->dropColumn('diskon');
        });
    }
};
