<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Surat Perintah (Sprin) memakai tabel yang sama dengan nota dinas. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('nota_dinas', 'jenis')) {
            Schema::table('nota_dinas', function (Blueprint $table) {
                // nota_dinas | sprin
                $table->string('jenis', 20)->default('nota_dinas')->index();
                // Sprin: klasifikasi, lampiran, tempat, kasi_tuud
                $table->json('rincian')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'rincian']);
        });
    }
};
