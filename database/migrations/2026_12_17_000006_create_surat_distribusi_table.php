<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('surat_distribusi')) {
            Schema::create('surat_distribusi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('surat_masuk_id');
                $table->string('ruangan', 191)->index();
                // tujuan | tembusan
                $table->string('jenis', 20);
                $table->unsignedBigInteger('dikirim_oleh')->nullable();
                $table->timestamp('dibaca_pada')->nullable();
                $table->string('dibaca_oleh')->nullable();
                $table->timestamps();
                $table->unique(['surat_masuk_id', 'ruangan']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_distribusi');
    }
};
