<?php
/** Lembar disposisi cetak (dirender dompdf, kertas A4), mengikuti formulir Word RS. Variabel: $d dari LembarDisposisi::data(). */
$paraf = function ($p) use ($d) {
    if (! $p) {
        return '';
    }
    $logo = $d['logo'] ? '<img class="logo" src="' . $d['logo'] . '" alt="">' : '';

    return '<table class="paraf"><tr><td class="kode"><div class="qr"><img src="' . $p['qr'] . '" alt="QR">' . $logo . '</div></td>'
        . '<td>Diparaf oleh<br><b>' . e($p['nama']) . '</b><br>' . e($p['pangkat']) . '<br>' . e($p['waktu']) . '</td></tr></table>';
};
$catatan = fn ($t) => '<div style="font-size: ' . $t['ukuran'] . 'pt;">' . $t['html'] . '</div>';
// Catatan panjang: seluruh lembar dirapatkan supaya tetap satu halaman A4
$rapat = min($d['saran_waka']['ukuran'], $d['saran_kasi']['ukuran'], $d['disposisi']['ukuran']) < 8;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Lembar Disposisi <?= e($d['agenda']) ?></title>
<style>
  @page { margin: 1.2cm 1.5cm 1cm 1.5cm; }
  body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 9.5pt; line-height: 1.08; color: #000; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: 1.1pt 5pt; vertical-align: top; text-align: left; font-weight: normal; }
  .kop { width: 8.7cm; text-align: center; font-weight: bold; font-size: 11pt; border-bottom: 1pt solid #000; padding-bottom: 5pt; }
  .judul { margin: 8pt 0 8pt 0; text-align: center; font-size: 12pt; }
  .terima td { border-bottom: 0.6pt solid #000; }
  .terima .label { width: 2.6cm; }
  .terima .label2 { width: 1.9cm; }
  .terima .isi2 { width: 4.6cm; }
  .yth { margin: 7pt 0; font-size: 11pt; }
  .yth td { padding: 1pt 0; word-wrap: break-word; }
  .yth .label { width: 2.5cm; }
  .yth .titik { width: 0.35cm; }
  .kotak { margin-bottom: 7pt; }
  .kotak .setengah { width: 8.6cm; }
  .kotak .isi { width: 7.85cm; }
  .kotak td, .kotak th { border: 0.7pt solid #000; word-wrap: break-word; }
  .kotak th { text-align: center; font-weight: bold; font-size: 10.5pt; padding: 1.5pt; }
  .kotak .no { width: 0.75cm; text-align: center; padding-left: 0; padding-right: 0; }
  .karumkit { margin: -0.7pt 0 0 0; page-break-inside: avoid; }
  .cek { width: 8.5pt; height: 8.5pt; margin-right: 2pt; }
  .kotak .polos td { border: 0; padding: 0; }
  .kotak .polos .kanan { width: 7.6cm; }
  .paraf { margin-top: 5pt; }
  .kotak .paraf td { border: 0; padding: 0; font-size: 8.5pt; vertical-align: middle; }
  .paraf .kode { width: 2.5cm; }
  .qr { position: relative; width: 2.3cm; height: 2.3cm; }
  .qr img { position: absolute; top: 0; left: 0; width: 2.3cm; height: 2.3cm; }
  .qr img.logo { top: 0.805cm; left: 0.891cm; width: 0.5175cm; height: 0.69cm; }
<?php if ($rapat): ?>
  @page { margin-top: 0.8cm; margin-bottom: 0.6cm; }
  body { font-size: 8.5pt; line-height: 1.05; }
  td, th { padding-top: 0.8pt; padding-bottom: 0.8pt; }
  .judul { margin: 5pt 0; }
  .yth { margin: 4pt 0; font-size: 10pt; }
  .kotak { margin-bottom: 5pt; }
<?php endif ?>
</style>
</head>
<body>
  <div class="kop">KESEHATAN DAERAH MILITER V/BRAWIJAYA<br>RUMAH SAKIT Tk. II dr. SOEPRAOEN</div>

  <div class="judul"><b>LEMBAR DISPOSISI</b><br>Nomor : <?= e($d['agenda']) ?></div>

  <table class="terima">
    <tr><td class="label">Terima dari</td><td colspan="3">: <?= e($d['terima_dari']) ?></td></tr>
    <tr><td class="label">Tanggal Terima</td><td>: <?= e($d['tanggal_terima']) ?></td><td class="label2">Pukul</td><td class="isi2">: <?= e($d['pukul']) ?></td></tr>
    <tr><td class="label">Nomor Surat</td><td>: <?= e($d['no_surat']) ?></td><td class="label2">Tanggal</td><td class="isi2">: <?= e($d['tanggal_surat']) ?></td></tr>
  </table>

  <table class="yth">
    <tr><td class="label">Yth.</td><td class="titik">:</td><td><b>Kepala Rumah Sakit Tk. II dr. Soepraoen</b></td></tr>
    <tr><td class="label">Perihal</td><td class="titik">:</td><td><?= $d['perihal'] ?></td></tr>
  </table>

  <table class="kotak">
    <tr><th class="setengah">SARAN Waka :</th><th class="setengah">SARAN KASI TUUD :</th></tr>
    <tr><td style="height: 4cm;"><?= $catatan($d['saran_waka']) ?><?= $paraf($d['paraf_waka']) ?></td><td style="height: 4cm;"><?= $catatan($d['saran_kasi']) ?></td></tr>
  </table>

  <table class="kotak">
    <tr><th colspan="4">DITERUSKAN KEPADA :</th></tr>
    <?php foreach ($d['diteruskan'] as $baris): ?>
      <tr><?php foreach ($baris as [$no, $isi]): ?><td class="no"><?= $no ?></td><td class="isi"><?= $isi ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
  </table>

  <table class="kotak" style="margin-bottom: 0;">
    <?php foreach ($d['tindakan'] as $baris): ?>
      <tr><?php foreach ($baris as [$no, $isi]): ?><td class="no"><?= $no ?></td><td class="isi"><?= $isi ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
  </table>
  <table class="kotak karumkit">
    <tr><th>DISPOSISI KARUMKIT :</th></tr>
    <tr><td style="height: 2.7cm;"><table class="polos"><tr><td><?= $catatan($d['disposisi']) ?></td><td class="kanan"><?= $paraf($d['paraf_karumkit']) ?></td></tr></table></td></tr>
  </table>
</body>
</html>
