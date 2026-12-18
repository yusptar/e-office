<?php
/**
 * Template PDF nota dinas (dirender dompdf). Variabel: $surat (array), $qr dan $logo (data URI).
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
  @page { margin: 2cm 2cm 2cm 2.5cm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 11.5pt; line-height: 1.45; color: #000; margin: 0; }
  table { border-collapse: collapse; }
  td { padding: 0; vertical-align: top; }
  p { margin: 0; }
  .kop { width: 8cm; text-align: center; line-height: 1.25; border-bottom: 0.8pt solid #000; padding-bottom: 6pt; text-transform: uppercase; }
  .kop .tk { text-transform: none; }
  .judul { text-align: center; line-height: 1.3; margin-top: 22pt; }
  .kepala { width: 16.5cm; margin-top: 14pt; }
  .kepala .label { width: 3.1cm; }
  .kepala .titik { width: 0.6cm; }
  .garis { border-bottom: 0.8pt solid #000; padding-bottom: 6pt; }
  .poin { margin-top: 15pt; text-align: justify; }
  /* Nomor diletakkan absolut supaya sejajar dengan teksnya (inline-block di dompdf naik beberapa pt) */
  .baris { position: relative; text-indent: 1.25cm; word-wrap: break-word; }
  .no { position: absolute; top: 0; left: 0; text-indent: 0; }
  .isi { margin-left: 1.25cm; text-indent: 1.25cm; word-wrap: break-word; }
  .sub { margin-left: 1.25cm; }
  .tabel { width: 15.25cm; margin: 6pt 0 0 1.25cm; line-height: 1.3; text-align: left; }
  .tabel th, .tabel td { border: 0.8pt solid #000; padding: 3pt 5pt; word-wrap: break-word; }
  .tabel th { font-weight: bold; text-align: center; vertical-align: middle; }
  .tabel tr { page-break-inside: avoid; }
  .tabel .tengah { width: 1cm; text-align: center; }
  .ttd { width: 8cm; margin-top: 18pt; margin-left: 8.5cm; text-align: center; line-height: 1.3; page-break-inside: avoid; }
  .ttd .qr { position: relative; width: 3cm; height: 3cm; margin: 5pt auto 3pt auto; }
  .ttd .qr img { position: absolute; top: 0; left: 0; width: 3cm; height: 3cm; }
  .ttd .qr img.logo { top: 1.05cm; left: 1.1625cm; width: 0.675cm; height: 0.9cm; }
  .ttd .ket { font-size: 7.5pt; color: #333; margin-bottom: 4pt; }
  .tembusan { margin-top: 24pt; page-break-inside: avoid; }
  .tembusan .tembus { position: relative; padding-left: 1.25cm; word-wrap: break-word; }
  .tembusan .daftar { width: 10cm; border-bottom: 0.8pt solid #000; padding-bottom: 5pt; margin-top: 4pt; }
</style>
</head>
<body>
  <div class="kop">RUMAH SAKIT <span class="tk">Tk. II dr.</span> SOEPRAOEN<br><?= e($surat['nama_unit']) ?></div>

  <div class="judul">NOTA DINAS<br>Nomor <?= e($surat['no_surat']) ?></div>

  <table class="kepala">
    <tr><td class="label">Kepada&nbsp; Yth</td><td class="titik">:</td><td><?= S::html($surat['kepada']) ?></td></tr>
    <tr><td class="label">Dari</td><td class="titik">:</td><td><?= e($surat['dari']) ?></td></tr>
    <tr><td class="label">Perihal</td><td class="titik">:</td><td class="garis"><?= S::html($surat['perihal']) ?></td></tr>
  </table>

  <?php foreach ($surat['poin'] as $i => $poin): ?>
    <div class="poin">
      <?php if (($poin['judul'] ?? '') !== ''): ?>
        <p class="baris"><span class="no"><?= $i + 1 ?>.</span><?= S::html(rtrim($poin['judul'], ': ')) ?>:</p>
        <?php if (($poin['teks'] ?? '') !== ''): ?><p class="isi"><?= S::html($poin['teks']) ?></p><?php endif ?>
      <?php else: ?>
        <p class="baris"><span class="no"><?= $i + 1 ?>.</span><?= S::html($poin['teks'] ?? '') ?></p>
      <?php endif ?>
      <?php foreach ($poin['sub'] ?? [] as $j => $sub): ?>
        <p class="baris sub"><span class="no"><?= S::huruf($j) ?>.</span><?= S::html($sub) ?></p>
      <?php endforeach ?>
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
    Malang, <?= e($surat['tanggal']) ?><br>
    <?= e($surat['dari']) ?>,<br>
    <div class="qr"><img src="<?= $qr ?>" alt="QR TTE"><?php if (! empty($logo)): ?><img class="logo" src="<?= $logo ?>" alt=""><?php endif ?></div>
    <div class="ket"><?= e($surat['keterangan_tte'] ?? S::KETERANGAN_INTERNAL) ?></div>
    <?= e($surat['ttd_nama']) ?><br>
    <?= e($surat['ttd_pangkat_nrp']) ?>
  </div>

  <?php if (! empty($surat['tembusan'])): ?>
    <div class="tembusan">
      Tembusan :
      <div class="daftar">
        <?php foreach ($surat['tembusan'] as $i => $t): ?>
          <div class="tembus"><span class="no"><?= $i + 1 ?>.</span><?= S::html($t) ?></div>
        <?php endforeach ?>
      </div>
    </div>
  <?php endif ?>
</body>
</html>
