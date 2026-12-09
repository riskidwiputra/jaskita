<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom untuk pemilih jas 3D di landing page. Semuanya opsional.
 * lebar_dada = lingkar dada yang pas untuk jas ini (cm), panjang_badan = panjang jas (cm).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->string('foto', 255)->nullable()->after('keterangan');
            $table->string('video', 255)->nullable()->after('foto');
            $table->decimal('lebar_dada', 5, 1)->nullable()->after('video');
            $table->decimal('panjang_badan', 5, 1)->nullable()->after('lebar_dada');
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['foto', 'video', 'lebar_dada', 'panjang_badan']);
        });
    }
};
