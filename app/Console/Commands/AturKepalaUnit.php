<?php

namespace App\Console\Commands;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KepalaUnitRangkap;
use App\Support\NotaDinasSurat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengatur akun kepala unit dari storage/app/kepala-unit.csv.
 * Tanpa --simpan perintah ini hanya menampilkan rencana.
 */
class AturKepalaUnit extends Command
{
    protected $signature = 'kepala-unit:atur
        {--simpan : Simpan ke database. Tanpa ini hanya menampilkan rencana}
        {--role= : ID role untuk akun yang baru dibuat}';

    protected $description = 'Mengatur akun kepala unit (penanda tangan nota dinas) dari data nominatif';

    public function handle()
    {
        $berkas = storage_path('app/kepala-unit.csv');
        if (! is_file($berkas)) {
            $this->error("File tidak ditemukan: {$berkas}");

            return 1;
        }

        [$orang, $masalah] = $this->baca($berkas);
        [$rencana, $masalahAkun] = $this->rencanakan($orang);
        $masalah = array_merge($masalah, $masalahAkun);
        $this->tampilkan($rencana, $masalah);

        $baru = count(array_filter($rencana, fn ($r) => ! $r['akun']));
        $role = $this->option('role') ? Jabatan::where('id', $this->option('role'))->first() : null;
        if ($baru && ! $role) {
            $this->line('');
            $this->warn("{$baru} akun baru memerlukan role. Pilih ID dari daftar ini, lalu tambahkan --role=ID");
            $this->table(['ID', 'Role', 'Bisa buka Nota Dinas'], array_map(
                fn ($j) => [$j->id, $j->nama_jabatan, $this->bisaNotaDinas($j) ? 'ya' : 'tidak'],
                [...Jabatan::query()->get()]
            ));
        }
        if ($role && ! $this->bisaNotaDinas($role)) {
            $this->error("Role {$role->nama_jabatan} tidak punya akses menu Nota Dinas. Pilih role lain.");

            return 1;
        }

        if (! $this->option('simpan')) {
            $this->info('Ini baru rencana, belum ada yang disimpan. Tambahkan --simpan untuk menyimpan.');

            return 0;
        }
        if ($baru && ! $role) {
            $this->error('Belum ada yang disimpan karena role belum dipilih.');

            return 1;
        }
        if (! $rencana || ! $this->confirm(count($rencana) . ' akun akan diatur. Simpan sekarang?')) {
            $this->info('Tidak ada yang disimpan.');

            return 0;
        }

        $this->simpan($rencana, $role);

        return 0;
    }

    /** Satu orang bisa punya beberapa baris: satu unit utama dan unit rangkapan. */
    private function baca($berkas)
    {
        $f = fopen($berkas, 'r');
        $kepala = array_map(fn ($k) => trim($k, "\xEF\xBB\xBF \""), fgetcsv($f, 0, ';', '"', ''));
        $unit = NotaDinasSurat::daftarUnit();
        $orang = [];
        $masalah = [];
        $dipakai = [];
        while (($isi = fgetcsv($f, 0, ';', '"', '')) !== false) {
            if (count($isi) !== count($kepala)) {
                continue;
            }
            $b = array_map('trim', array_combine($kepala, $isi));
            $nrp = self::angka($b['pangkat_nrp']);
            if ($nrp === '' || ! in_array($b['unit'], $unit, true) || isset($dipakai[$b['unit']])) {
                $masalah[] = [$b['unit'], $b['nama'], $nrp === '' ? 'NRP/NIP kosong' : (isset($dipakai[$b['unit']]) ? 'unit tertulis dua kali' : 'unit tidak ada di config/unit-kerja.php')];
                continue;
            }
            $dipakai[$b['unit']] = true;
            $orang[$nrp][$b['rangkap'] === 'ya' ? 'rangkap' : 'utama'][] = $b;
        }
        fclose($f);

        return [$orang, $masalah];
    }

    private function rencanakan(array $orang)
    {
        $semua = [...Karyawan::query()->get()];
        $rencana = [];
        $masalah = [];
        foreach ($orang as $nrp => $data) {
            $nrp = (string) $nrp;
            $utama = $data['utama'][0] ?? null;
            if (! $utama || count($data['utama']) > 1) {
                $b = $utama ?: $data['rangkap'][0];
                $masalah[] = [$b['unit'], $b['nama'], 'harus punya tepat satu unit utama'];
                continue;
            }

            [$akun, $cocok] = $this->cariAkun($semua, $nrp, $utama['nama']);
            if ($cocok === 'ganda') {
                $masalah[] = [$utama['unit'], $utama['nama'], 'ada lebih dari satu akun yang cocok, atur manual di List Users'];
                continue;
            }

            $lain = $this->kepalaLain($semua, $utama['unit'], $akun);
            if ($lain) {
                $masalah[] = [$utama['unit'], $utama['nama'], "kepala unit sudah diisi {$lain->nama_lengkap}"];
                continue;
            }

            $rangkap = [];
            foreach ($data['rangkap'] ?? [] as $r) {
                $lain = $this->kepalaLain($semua, $r['unit'], null);
                if ($lain) {
                    $masalah[] = [$r['unit'], $r['nama'], "kepala unit sudah diisi {$lain->nama_lengkap}"];
                } else {
                    $rangkap[] = $r;
                }
            }
            $rencana[] = compact('nrp', 'utama', 'rangkap', 'akun', 'cocok');
        }

        return [$rencana, $masalah];
    }

    private function cariAkun(array $semua, $nrp, $nama)
    {
        $lewatNrp = array_values(array_filter($semua, fn ($k) => trim((string) $k->username) === $nrp || self::angka($k->pangkat_nrp) === $nrp));
        if ($lewatNrp) {
            return count($lewatNrp) === 1 ? [$lewatNrp[0], 'NRP/NIP'] : [null, 'ganda'];
        }

        // Nama yang sama tetapi NRP/NIP-nya sudah tercatat berbeda berarti orang lain
        $lewatNama = array_values(array_filter(
            $semua,
            fn ($k) => self::namaInti($k->nama_lengkap) === self::namaInti($nama) && self::angka($k->pangkat_nrp) === ''
        ));
        if ($lewatNama) {
            return count($lewatNama) === 1 ? [$lewatNama[0], 'nama, periksa'] : [null, 'ganda'];
        }

        return [null, 'akun baru'];
    }

    private function kepalaLain(array $semua, $unit, $akun)
    {
        foreach ($semua as $k) {
            if ($k->is_kepala_unit && $k->status && $k->ruangan === $unit && (! $akun || $k->id !== $akun->id)) {
                return $k;
            }
        }

        return null;
    }

    private function tampilkan(array $rencana, array $masalah)
    {
        $baris = [];
        foreach ($rencana as $r) {
            $akun = $r['akun'];
            $baris[] = [
                $r['utama']['unit'] . ($r['rangkap'] ? ' + ' . implode(', ', array_column($r['rangkap'], 'unit')) : ''),
                $r['utama']['nama'],
                $r['cocok'],
                $akun ? "{$akun->username} / {$akun->nama_lengkap} / " . ($akun->ruangan ?: '-') . ($akun->status ? '' : ' (NONAKTIF)') : '-',
            ];
        }
        $this->table(['Unit', 'Kepala', 'Dicocokkan lewat', 'Akun sekarang (username / nama / unit)'], $baris);

        if ($masalah) {
            $this->warn('Dilewati, tidak akan diubah:');
            $this->table(['Unit', 'Nama', 'Sebab'], $masalah);
        }
        $ada = count(array_filter($rencana, fn ($r) => $r['akun']));
        $this->line("Akun diperbarui: {$ada}. Akun baru: " . (count($rencana) - $ada) . '. Dilewati: ' . count($masalah) . '.');
    }

    private function simpan(array $rencana, $role)
    {
        $sandi = [];
        $berkas = storage_path('app/akun-kepala-unit-' . date('Ymd-His') . '.csv');
        try {
            DB::transaction(function () use ($rencana, $role, &$sandi, $berkas) {
                foreach ($rencana as $r) {
                    $isi = [
                        'nama_lengkap' => $r['utama']['nama'],
                        'ruangan' => $r['utama']['unit'],
                        'is_kepala_unit' => true,
                        'nama_unit_kop' => $r['utama']['kop'],
                        'jabatan_ttd' => $r['utama']['jabatan'],
                        'pangkat_nrp' => $r['utama']['pangkat_nrp'],
                    ];
                    $akun = $r['akun'];
                    if ($akun) {
                        // Username, email, password, role, dan status aktif tidak disentuh
                        $akun->update($isi);
                    } else {
                        $password = Str::random(10);
                        $akun = Karyawan::create($isi + [
                            'username' => $r['nrp'],
                            'email' => $r['nrp'] . '@belum-diisi.invalid',
                            'password' => Hash::make($password),
                            'jabatan_id' => $role->id,
                            'status' => true,
                        ]);
                        $sandi[] = [$r['utama']['unit'], $r['utama']['nama'], $r['nrp'], $password];
                    }
                    foreach ($r['rangkap'] as $x) {
                        KepalaUnitRangkap::updateOrCreate(['ruangan' => $x['unit']], [
                            'user_id' => $akun->id,
                            'nama_unit_kop' => $x['kop'],
                            'jabatan_ttd' => $x['jabatan'],
                        ]);
                    }
                }
                if ($sandi) {
                    $this->tulisSandi($berkas, $sandi);
                }
            });
        } catch (Throwable $e) {
            if (is_file($berkas)) {
                unlink($berkas);
            }
            throw $e;
        }

        $this->info(count($rencana) . ' akun kepala unit sudah diatur.');
        if ($sandi) {
            $this->warn("Password awal akun baru ada di: {$berkas}");
            $this->warn('Bagikan ke pemiliknya, lalu hapus file itu.');
        }
    }

    // Username ditulis sebagai rumus teks supaya Excel tidak membulatkan angka NRP/NIP
    private function tulisSandi($berkas, array $sandi)
    {
        $teks = "\xEF\xBB\xBFunit;nama;username;password awal\r\n";
        foreach ($sandi as [$unit, $nama, $nrp, $password]) {
            $teks .= "\"{$unit}\";\"{$nama}\";\"=\"\"{$nrp}\"\"\";\"{$password}\"\r\n";
        }
        if (file_put_contents($berkas, $teks) === false) {
            throw new \RuntimeException('File password awal tidak bisa ditulis. Belum ada yang disimpan.');
        }
    }

    private function bisaNotaDinas($jabatan)
    {
        return in_array('module.surat.pengajuan.index', (array) $jabatan->hak_akses, true);
    }

    /** Ambil NRP/NIP dari teks seperti "Mayor Ckm NRP 11090012530987". */
    private static function angka($teks)
    {
        return preg_match('/(\d{8,})\D*$/', (string) $teks, $m) ? $m[1] : '';
    }

    /** Nama tanpa gelar, huruf kecil semua. */
    private static function namaInti($nama)
    {
        $nama = strtolower(trim(explode(',', (string) $nama)[0]));
        $nama = preg_replace('/^((prof|dr|drg|ns|apt)\.?\s+)+/', '', $nama);

        return preg_replace('/[^a-z]/', '', $nama);
    }
}
