<?php

namespace App\Support;

use App\Models\SuratMasuk;

/** Unit penerima surat, disusun dari disposisi Karumkit dan tembusan nota dinas. */
class UsulanDistribusi
{
    public static function dari(SuratMasuk $surat)
    {
        $peta = config('distribusi.unit', []);
        $tujuan = [];
        $tanpaUnit = [];
        foreach (array_filter(explode('; ', (string) $surat->asal_surat)) as $nama) {
            $unit = $peta[$nama] ?? (in_array($nama, NotaDinasSurat::daftarUnit(), true) ? [$nama] : []);
            $unit ? array_push($tujuan, ...$unit) : $tanpaUnit[] = $nama;
        }

        $tembusan = [];
        $teksTembusan = ($templat = $surat->templat()) ? ($templat->tembusan ?: []) : [];
        foreach ($teksTembusan as $teks) {
            $unit = self::cariUnit($teks);
            $unit ? array_push($tembusan, ...$unit) : $tanpaUnit[] = "{$teks} (tembusan)";
        }
        $tujuan = array_values(array_unique($tujuan));

        return [
            'tujuan' => $tujuan,
            'tembusan' => array_values(array_diff(array_unique($tembusan), $tujuan)),
            'tanpa_unit' => array_values(array_unique($tanpaUnit)),
        ];
    }

    /** Tembusan diketik bebas, misalnya "Kasi TUUD Rumkit Tk.II dr. Soepraoen". Kata terpanjang yang cocok menang. */
    public static function cariUnit($teks)
    {
        $teks = self::rapikan($teks);
        $calon = [];
        foreach (NotaDinasSurat::daftarUnit() as $unit) {
            $calon[self::rapikan($unit)] = [$unit];
        }
        foreach (config('distribusi.unit', []) as $nama => $unit) {
            $calon[self::rapikan($nama)] = $unit;
        }
        foreach (config('distribusi.kata_tembusan', []) as $kata => $unit) {
            $calon[self::rapikan($kata)] = $unit;
        }

        $hasil = [];
        $panjang = 0;
        foreach ($calon as $kata => $unit) {
            $kata = (string) $kata;
            if (strlen($kata) > $panjang && strpos(" {$teks} ", " {$kata} ") !== false) {
                $hasil = $unit;
                $panjang = strlen($kata);
            }
        }

        return $hasil;
    }

    private static function rapikan($teks)
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $teks)));
    }
}
