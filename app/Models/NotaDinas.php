<?php

namespace App\Models;

class NotaDinas extends SuratTemplat
{
    public const JENIS = 'nota_dinas';
    public const RUTE_VERIFIKASI = 'nota-dinas.verifikasi';

    protected $table = 'nota_dinas';
}
