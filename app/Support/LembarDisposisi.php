<?php

namespace App\Support;

use App\Models\SuratMasuk;
use Illuminate\Support\Carbon;

/** Menyiapkan isi lembar disposisi cetak (resources/views/pdf/lembar-disposisi.php). */
class LembarDisposisi
{
    private const WAKIL = 'Agar diwakili oleh ';

    public static function data(SuratMasuk $surat)
    {
        $pilihan = self::pecah($surat->asal_surat);
        $tindakan = self::pecah($surat->rencana_aksi);
        $waka = $surat->waka ?: [];

        return [
            'agenda' => preg_replace('#\s*/\s*#', ' / ', $surat->no_agenda ?: '-'),
            'terima_dari' => ($waka['terima_dari'] ?? null) ?: ($surat->ruangan_val ?: '-'),
            'tanggal_terima' => NotaDinasSurat::tanggal($surat->created_at),
            'pukul' => $surat->created_at->format('H.i'),
            'no_surat' => $surat->no_surat,
            'tanggal_surat' => $surat->tanggal_surat ? NotaDinasSurat::tanggal(Carbon::parse($surat->tanggal_surat)) : '-',
            'perihal' => NotaDinasSurat::html($surat->perihal_surat),
            'saran_kasi' => self::teks($surat->catatan_kasi_tuud),
            'saran_waka' => self::teks($waka['saran'] ?? ''),
            'disposisi' => self::teks($surat->catatan_ka),
            'paraf_waka' => $surat->waka_kode ? self::paraf($surat->waka_kode, $waka['nama'], $waka['pangkat'] ?? '', Carbon::parse($waka['pada'])) : null,
            'paraf_karumkit' => $surat->paraf_kode ? self::paraf($surat->paraf_kode, $surat->paraf_nama, $surat->paraf_pangkat, $surat->paraf_pada) : null,
            'diteruskan' => self::diteruskan($pilihan),
            'tindakan' => self::tindakan($tindakan),
            'logo' => NotaDinasSurat::logoQr(),
        ];
    }

    /** Baris "Diteruskan kepada". Nama yang tidak ada di formulir masuk ke nomor 19. */
    public static function diteruskan(array $pilihan)
    {
        $dikenal = [];
        $baris = [];
        foreach (config('lembar-disposisi.diteruskan') as $pasangan) {
            $baris[] = array_map(function ($kolom) use ($pilihan, &$dikenal) {
                return [$kolom[0], self::tandai($kolom[1], $pilihan, $dikenal)];
            }, $pasangan);
        }
        $lain = array_diff($pilihan, $dikenal);
        if ($lain) {
            $akhir = count($baris) - 1;
            $baris[$akhir][1][1] = NotaDinasSurat::CENTANG . '<u>' . e(implode('; ', $lain)) . '</u>';
        }

        return $baris;
    }

    public static function tindakan(array $pilihan)
    {
        $kecil = array_map('strtolower', $pilihan);
        $dikenal = [];
        $baris = [];
        foreach (config('lembar-disposisi.tindakan') as $i => $pasangan) {
            foreach ($pasangan as $k => $teks) {
                $ada = in_array(strtolower($teks), $kecil, true);
                $dikenal[] = strtolower($teks);
                $baris[$i][$k] = [($i + 1 + $k * 7) . '.', $ada ? NotaDinasSurat::CENTANG . '<u>' . e($teks) . '</u>' : e($teks)];
            }
        }
        $lain = [];
        foreach ($pilihan as $p) {
            if (strpos($p, self::WAKIL) === 0) {
                $baris[5][1][1] = NotaDinasSurat::CENTANG . 'Agar diwakili Oleh : <u>' . e(substr($p, strlen(self::WAKIL))) . '</u>';
            } elseif (! in_array(strtolower($p), $dikenal, true)) {
                $lain[] = $p;
            }
        }
        if ($lain) {
            $baris[6][1][1] = NotaDinasSurat::CENTANG . '<u>' . e(implode('; ', $lain)) . '</u>';
        }

        return $baris;
    }

    private static function tandai($pola, array $pilihan, array &$dikenal)
    {
        $html = preg_replace_callback('/\{([^}|]+)(?:\|([^}]+))?\}/', function ($m) use ($pilihan, &$dikenal) {
            $nama = html_entity_decode($m[2] ?? $m[1], ENT_QUOTES);
            $dikenal[] = $nama;

            return in_array($nama, $pilihan, true) ? NotaDinasSurat::CENTANG . "<u>{$m[1]}</u>" : $m[1];
        }, e($pola));

        return nl2br(preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $html));
    }

    private static function paraf($kode, $nama, $pangkat, $pada)
    {
        return [
            'qr' => NotaDinasSurat::qr(route('paraf.verifikasi', [$kode]), true),
            'nama' => $nama,
            'pangkat' => $pangkat,
            'waktu' => NotaDinasSurat::tanggal($pada) . ' pukul ' . $pada->format('H.i'),
        ];
    }

    private static function pecah($teks)
    {
        return array_values(array_filter(array_map('trim', explode('; ', (string) $teks))));
    }

    /** Catatan panjang dikecilkan supaya lembarnya tetap satu halaman. */
    private static function teks($teks)
    {
        $panjang = mb_strlen((string) $teks) + 45 * substr_count((string) $teks, "\n");

        return [
            'html' => nl2br(e(trim((string) $teks))),
            'ukuran' => $panjang > 600 ? 7.5 : ($panjang > 300 ? 8.5 : 11),
        ];
    }
}
