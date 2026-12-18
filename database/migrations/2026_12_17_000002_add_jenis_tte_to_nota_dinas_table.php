<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mencatat surat mana yang memakai sertifikat elektronik BSrE. Kosong berarti TTE internal. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('nota_dinas', 'jenis_tte')) {
            Schema::table('nota_dinas', function (Blueprint $table) {
                $table->string('jenis_tte', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->dropColumn('jenis_tte');
        });
    }
};
