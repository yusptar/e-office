<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * Aturan penulisan nota dinas: nomor, tanggal, teks miring, dan QR TTE.
 */
class NotaDinasSurat
{
    private const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    private const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'Nopember', 'Desember'];

    /** Contoh: B/ND-100/XI/2026/Instalwatlan */
    public static function nomor($urut, \DateTimeInterface $tanggal, $unit)
    {
        return sprintf('B/ND-%d/%s/%s/%s', $urut, self::ROMAWI[(int) $tanggal->format('n') - 1], $tanggal->format('Y'), self::kodeUnit($unit));
    }

    /** Contoh: B/2707/XII/2026 */
    public static function nomorSuratB($urut, \DateTimeInterface $tanggal)
    {
        return sprintf('B/%d/%s/%s', $urut, self::ROMAWI[(int) $tanggal->format('n') - 1], $tanggal->format('Y'));
    }

    /**
     * Sub poin berbentuk "Hari : Senin" ditata sejajar titik duanya, asalkan semua sub di poin itu berbentuk sama.
     * Samakan aturannya dengan resources/js/Components/Surat/NotaDinasKertas.vue.
     */
    public static function pasangan(array $sub)
    {
        $hasil = [];
        foreach ($sub as $teks) {
            if (! preg_match('/^([^:\r\n]{1,25}?)\s*:\s+(\S.*)$/su', trim((string) $teks), $cocok)) {
                return [];
            }
            $hasil[] = [$cocok[1], $cocok[2]];
        }

        return count($hasil) > 1 ? $hasil : [];
    }

    /** Garis miring di nama unit diganti supaya tidak tercampur dengan pemisah nomor. */
    public static function kodeUnit($unit)
    {
        return preg_replace('#\s*/\s*#', '-', trim((string) $unit));
    }

    /** Daftar unit untuk pilihan. Unit lama milik akun/surat tetap disertakan. */
    public static function daftarUnit(...$tambahan)
    {
        $daftar = array_values(config('unit-kerja', []));
        foreach ($tambahan as $unit) {
            if ($unit && ! in_array($unit, $daftar, true)) {
                array_unshift($daftar, $unit);
            }
        }

        return $daftar;
    }

    /** Contoh: 26 Nopember 2026 */
    public static function tanggal(\DateTimeInterface $tanggal)
    {
        return $tanggal->format('j') . ' ' . self::BULAN[(int) $tanggal->format('n') - 1] . ' ' . $tanggal->format('Y');
    }

    /** Amankan teks pengguna, lalu ubah *kata* menjadi miring dan baris baru menjadi <br>. */
    public static function html($teks)
    {
        $aman = htmlspecialchars(trim((string) $teks), ENT_QUOTES, 'UTF-8');
        $aman = preg_replace('/\*([^*\r\n]+)\*/u', '<i>$1</i>', $aman);

        return preg_replace('/\r\n|\r|\n/', '<br>', $aman);
    }

    /** a, b, ... z, aa, ab */
    public static function huruf($indeks)
    {
        $huruf = '';
        for ($i = $indeks + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $huruf = chr(97 + ($i - 1) % 26) . $huruf;
        }

        return $huruf;
    }

    // Tanda centang sebagai gambar SVG, karena font standar PDF tidak memilikinya
    public const CENTANG = '<img class="cek" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgdmlld0JveD0iMCAwIDIwIDIwIj48cGF0aCBkPSJNMiAxMSBMNSA4IEw4LjUgMTEuNSBMMTYuNSAyLjUgTDE5IDUgTDguNSAxNy41IFoiIGZpbGw9IiMwMDAwMDAiLz48L3N2Zz4=" alt="v">';

    public const KETERANGAN_INTERNAL = 'Ditandatangani secara elektronik melalui E-Office';
    public const KETERANGAN_BSRE = 'Ditandatangani secara elektronik menggunakan sertifikat elektronik yang diterbitkan oleh BSrE, BSSN';

    /** Logo di tengah QR. JPEG supaya dompdf tidak memerlukan GD. */
    public static function logoQr()
    {
        $berkas = public_path('img/logo-qr-tte.jpg');

        return is_file($berkas) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($berkas)) : null;
    }

    /** QR sebagai gambar SVG (data URI) supaya tidak bergantung pada GD/Imagick. */
    public static function qr($isi, $kecil = false)
    {
        // Koreksi tinggi supaya tetap terbaca walau tengahnya tertutup logo. QR kecil memakai Q agar kotaknya lebih besar.
        $koreksi = $kecil ? ErrorCorrectionLevel::Q() : ErrorCorrectionLevel::H();
        $matriks = Encoder::encode($isi, $koreksi)->getMatrix();
        $ukuran = $matriks->getWidth();
        $kotak = '';
        for ($y = 0; $y < $ukuran; $y++) {
            for ($x = 0; $x < $ukuran; $x++) {
                if ($matriks->get($x, $y) === 1) {
                    $awal = $x;
                    while ($x + 1 < $ukuran && $matriks->get($x + 1, $y) === 1) {
                        $x++;
                    }
                    $kotak .= sprintf('<rect x="%d" y="%d" width="%d" height="1.02" fill="#000000"/>', $awal + 2, $y + 2, $x - $awal + 1);
                }
            }
        }
        $sisi = $ukuran + 4;
        $svg = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d"><rect x="0" y="0" width="%1$d" height="%1$d" fill="#ffffff"/>%2$s</svg>', $sisi, $kotak);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
