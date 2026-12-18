<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Tanda tangan PDF dengan sertifikat elektronik BSrE (BSSN) lewat Esign Client Service API v2.
 * Aktif begitu BSRE_URL diisi di .env. Setelah aktif, tidak ada jalan mundur ke TTE internal.
 */
class SertifikatBsre
{
    public static function aktif()
    {
        return (bool) config('services.bsre.url');
    }

    /**
     * Penanda tangan dikenali dari email yang terdaftar di BSrE. Passphrase hanya diteruskan,
     * tidak disimpan dan tidak dicatat di log.
     *
     * @return string isi PDF yang sudah bertanda tangan
     * @throws BsreDitolak bila BSrE menolak permintaan, misalnya passphrase salah
     */
    public static function tandaTangani($pdf, $email, #[\SensitiveParameter] $passphrase)
    {
        $atur = config('services.bsre');
        if (empty($atur['username']) || empty($atur['password'])) {
            throw new RuntimeException('BSRE_USERNAME atau BSRE_PASSWORD belum diisi di .env.');
        }

        try {
            $jawaban = Http::withBasicAuth($atur['username'], $atur['password'])
                ->acceptJson()
                ->timeout((int) $atur['timeout'])
                ->post(rtrim($atur['url'], '/') . '/api/v2/sign/pdf', [
                    'email' => $email,
                    'passphrase' => $passphrase,
                    'signatureProperties' => [['tampilan' => 'INVISIBLE', 'reason' => 'Nota dinas']],
                    'file' => [base64_encode($pdf)],
                ]);
        } catch (ConnectionException $e) {
            Log::error('BSrE tidak terhubung', ['pesan' => $e->getMessage()]);
            throw new BsreDitolak('Layanan BSrE tidak bisa dihubungi. Surat belum dikirim, coba lagi nanti.', false);
        }

        if (! $jawaban->successful()) {
            $pesan = $jawaban->json('error') ?: $jawaban->json('message');
            $pesan = is_string($pesan) ? mb_substr($pesan, 0, 200) : '';
            Log::warning('BSrE menolak tanda tangan', ['status' => $jawaban->status(), 'pesan' => $pesan]);
            // 401/403 berarti akun aplikasi yang ditolak, bukan passphrase kepala unit
            if (in_array($jawaban->status(), [401, 403], true) || $jawaban->status() >= 500) {
                throw new BsreDitolak('Layanan BSrE sedang bermasalah. Surat belum dikirim. Hubungi admin aplikasi.' . ($pesan ? " ({$pesan})" : ''), false);
            }
            throw new BsreDitolak('BSrE menolak tanda tangan' . ($pesan ? ": {$pesan}" : '. Periksa passphrase dan status sertifikat Anda.'), true);
        }

        $berkas = $jawaban->json('file');
        $hasil = base64_decode((string) (is_array($berkas) ? reset($berkas) : $berkas), true);
        // Jangan pernah menyimpan PDF yang ternyata belum bertanda tangan
        if (! $hasil || strncmp($hasil, '%PDF', 4) !== 0 || strpos($hasil, '/ByteRange') === false) {
            throw new RuntimeException('Jawaban BSrE tidak berisi PDF bertanda tangan.');
        }

        return $hasil;
    }
}
