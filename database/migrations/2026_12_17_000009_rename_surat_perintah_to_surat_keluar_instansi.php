<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Template ini ternyata untuk Surat B (surat keluar ke instansi), bukan Surat Perintah. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('surat_perintah') && ! Schema::hasTable('surat_keluar_instansi')) {
            Schema::rename('surat_perintah', 'surat_keluar_instansi');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('surat_keluar_instansi')) {
            Schema::rename('surat_keluar_instansi', 'surat_perintah');
        }
    }
};
