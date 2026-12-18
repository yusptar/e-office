<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kasi TUUD yang menanggapi surat, untuk cap "Telah diteliti oleh". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->string('tuud_nama')->nullable();
            $table->timestamp('tuud_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropColumn(['tuud_nama', 'tuud_pada']);
        });
    }
};
