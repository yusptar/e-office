<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siapa yang memaraf, kapan, dan kode untuk QR verifikasinya. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('surat_masuk', 'paraf_kode')) {
            Schema::table('surat_masuk', function (Blueprint $table) {
                $table->unsignedBigInteger('paraf_oleh')->nullable();
                $table->string('paraf_nama')->nullable();
                $table->string('paraf_pangkat')->nullable();
                $table->string('paraf_jabatan')->nullable();
                $table->timestamp('paraf_pada')->nullable();
                $table->string('paraf_kode', 64)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropColumn(['paraf_oleh', 'paraf_nama', 'paraf_pangkat', 'paraf_jabatan', 'paraf_pada', 'paraf_kode']);
        });
    }
};
