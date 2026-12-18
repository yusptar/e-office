<?php
/**
 * Template PDF Surat B / Surat Keluar Instansi (dirender dompdf, A4), mengikuti contoh Word dari RS.
 * Variabel: $surat (array), $qr (null sebelum ditandatangani Karumkit) dan $logo.
 * Kalau tata letaknya diubah, samakan juga resources/js/Components/Surat/NotaDinasKertas.vue.
 */
use App\Support\NotaDinasSurat as S;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($surat['no_surat']) ?></title>
<style>
  @page { margin: 1.2cm 1.5cm 1.2cm 2.5cm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.2; color: #000; margin: 0; }
  table { border-collapse: collapse; }
  td { padding: 0; vertical-align: top; }
  p { margin: 0; }
  .atas { width: 17cm; }
  .kop { width: 8.6cm; text-align: center; border-bottom: 0.8pt solid #000; padding-bottom: 5pt; }
  .tgl { text-align: right; padding-top: 13pt; }
  .kepala { margin-top: 20pt; width: 8.8cm; }
  .kepala .label { width: 2.25cm; }
  .kepala .titik { width: 0.25cm; }
  .garis { border-bottom: 0.8pt solid #000; padding-bottom: 6pt; }
  .tujuan { margin: -6pt 0 20pt 10.4cm; width: 6.6cm; }
  .tujuan .yth { width: 1cm; }
  .tujuan td { padding-bottom: 11pt; }
  .poin { margin-top: 13pt; text-align: justify; }
  .baris { position: relative; text-indent: 1cm; word-wrap: break-word; }
  .no { position: absolute; top: 0; left: 0; text-indent: 0; }
  .isi { margin-left: 1cm; text-indent: 1cm; word-wrap: break-word; margin-top: 10pt; }
  .sub { margin: 10pt 0 0 1cm; }
  .pasangan { margin: 11pt 0 0 1cm; width: 16cm; text-align: left; }
  .pasangan .huruf { width: 0.6cm; }
  .pasangan .label { width: 2.4cm; padding-right: 0.2cm; }
  .pasangan .titik { width: 0.35cm; }
  .tabel { width: 16cm; margin: 8pt 0 0 1cm; text-align: left; }
  .tabel th, .tabel td { border: 0.8pt solid #000; padding: 3pt 5pt; word-wrap: break-word; }
  .tabel th { font-weight: bold; text-align: center; vertical-align: middle; }
  .tabel tr { page-break-inside: avoid; }
  .tabel .tengah { width: 1cm; text-align: center; }
  .ttd { width: 8.6cm; margin-top: 14pt; margin-left: 8.4cm; text-align: center; page-break-inside: avoid; }
  .ttd .qr { position: relative; width: 2.6cm; height: 2.6cm; margin: 4pt auto 2pt auto; }
  .ttd .qr img { position: absolute; top: 0; left: 0; width: 2.6cm; height: 2.6cm; }
  .ttd .qr img.logo { top: 0.91cm; left: 1.0075cm; width: 0.585cm; height: 0.78cm; }
  .ttd .ket { font-size: 7.5pt; color: #333; margin-bottom: 3pt; }
  .bawah { width: 17cm; margin-top: 10pt; page-break-inside: avoid; }
  .bawah .kiri { width: 9.6cm; }
  .tembus { position: relative; padding-left: 0.75cm; word-wrap: break-word; }
  .daftar { border-bottom: 0.8pt solid #000; padding-bottom: 5pt; margin-top: 6pt; }
  .cap { width: 6.8cm; margin-left: 0.6cm; font-size: 8.5pt; color: #4a4f9e; }
  .cap td, .cap th { border: 1pt solid #6a70b8; padding: 2pt 4pt; }
  .cap th { text-align: center; font-weight: bold; }
  .cap .nama { color: #000; }
  .cap .isian { text-align: center; color: #000; }
  .cap img { width: 8.5pt; height: 8.5pt; }
</style>
</head>
<body>
  <table class="atas"><tr>
    <td style="width: 8.6cm;"><div class="kop">KESEHATAN DAERAH MILITER V/BRAWIJAYA<br>RUMAH SAKIT Tk. II dr. SOEPRAOEN</div></td>
    <td class="tgl">Malang, <?= e($surat['tanggal']) ?></td>
  </tr></table>

  <table class="kepala">
    <tr><td class="label">Nomor</td><td class="titik">:</td><td><?= e($surat['no_surat']) ?></td></tr>
    <tr><td class="label">Klasifikasi</td><td class="titik">:</td><td><?= e($surat['klasifikasi']) ?></td></tr>
    <tr><td class="label">Lampiran</td><td class="titik">:</td><td><?= e($surat['lampiran']) ?></td></tr>
    <tr><td class="label">Perihal</td><td class="titik">:</td><td class="garis"><?= S::html($surat['perihal']) ?></td></tr>
  </table>

  <table class="tujuan">
    <tr><td class="yth"></td><td>Kepada</td></tr>
    <tr><td class="yth">Yth.</td><td><?= S::html($surat['kepada']) ?></td></tr>
    <tr><td class="yth"></td><td>di</td></tr>
    <tr><td class="yth"></td><td style="padding-bottom: 0;"><?= S::html($surat['tempat']) ?></td></tr>
  </table>

  <?php foreach ($surat['poin'] as $i => $poin): ?>
    <div class="poin">
      <?php if (($poin['judul'] ?? '') !== ''): ?>
        <p class="baris"><span class="no"><?= $i + 1 ?>.</span><?= S::html(rtrim($poin['judul'], ': ')) ?> :</p>
        <?php if (($poin['teks'] ?? '') !== ''): ?><p class="isi"><?= S::html($poin['teks']) ?></p><?php endif ?>
      <?php else: ?>
        <p class="baris"><span class="no"><?= $i + 1 ?>.</span><?= S::html($poin['teks'] ?? '') ?></p>
      <?php endif ?>
      <?php if ($pasangan = S::pasangan($poin['sub'] ?? [])): ?>
        <table class="pasangan">
          <?php foreach ($pasangan as $j => [$label, $isi]): ?>
            <tr><td class="huruf"><?= S::huruf($j) ?>.</td><td class="label"><?= S::html($label) ?></td><td class="titik">:</td><td><?= S::html($isi) ?></td></tr>
          <?php endforeach ?>
        </table>
      <?php else: ?>
        <?php foreach ($poin['sub'] ?? [] as $j => $sub): ?>
          <p class="baris sub"><span class="no"><?= S::huruf($j) ?>.</span><?= S::html($sub) ?></p>
        <?php endforeach ?>
      <?php endif ?>
      <?php if (! empty($poin['tabel'])): ?>
        <table class="tabel">
          <thead><tr><th class="tengah">No</th><?php foreach ($poin['tabel']['kolom'] as $kolom): ?><th><?= S::html($kolom) ?></th><?php endforeach ?></tr></thead>
          <tbody>
            <?php foreach ($poin['tabel']['baris'] as $b => $baris): ?>
              <tr><td class="tengah"><?= $b + 1 ?></td><?php foreach ($baris as $sel): ?><td><?= S::html($sel) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php endif ?>
    </div>
  <?php endforeach ?>

  <div class="ttd">
    <?= e($surat['dari']) ?>,<br>
    <div class="qr"><?php if ($qr): ?><img src="<?= $qr ?>" alt="QR TTE"><?php if (! empty($logo)): ?><img class="logo" src="<?= $logo ?>" alt=""><?php endif ?><?php endif ?></div>
    <?php if ($qr): ?><div class="ket"><?= e($surat['keterangan_tte']) ?></div><?php endif ?>
    <?= e($surat['ttd_nama'] ?? '') ?><br>
    <?= e($surat['ttd_pangkat_nrp'] ?? '') ?>
  </div>

  <table class="bawah"><tr>
    <td class="kiri">
      <?php if (! empty($surat['tembusan'])): ?>
        Tembusan :
        <div class="daftar">
          <?php foreach ($surat['tembusan'] as $i => $t): ?>
            <div class="tembus"><span class="no"><?= $i + 1 ?>.</span><?= S::html($t) ?></div>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </td>
    <td>
      <table class="cap">
        <tr><th colspan="3">TELAH DITELITI OLEH :</th></tr>
        <tr><th style="width: 2.2cm;">PEJABAT</th><th style="width: 1.6cm;">PARAF</th><th>TANGGAL</th></tr>
        <?php foreach ($surat['diteliti'] as [$pejabat, $pada]): ?>
          <tr><td class="nama"><?= e($pejabat) ?></td><td class="isian"><?= $pada ? S::CENTANG : '&nbsp;' ?></td><td class="isian"><?= e((string) $pada) ?></td></tr>
        <?php endforeach ?>
      </table>
    </td>
  </tr></table>
</body>
</html>
