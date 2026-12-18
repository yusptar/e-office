<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Saran dan paraf Waka, terpisah dari disposisi Karumkit. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('surat_masuk', 'waka_kode')) {
            Schema::table('surat_masuk', function (Blueprint $table) {
                $table->longText('waka')->nullable();
                $table->string('waka_kode', 64)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropColumn(['waka', 'waka_kode']);
        });
    }
};
