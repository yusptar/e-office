<template>
  <!-- Samakan tata letaknya dengan resources/views/pdf/nota-dinas.php dan surat-keluar-instansi.php -->
  <div ref="bingkai" class="w-full overflow-hidden bg-white border border-gray-300" :style="{ height: tinggi + 'px' }">
    <article ref="kertas" :class="['nd-kertas', { 'sp-kertas': suratB }]" :style="{ transform: `scale(${skala})` }" aria-label="Pratinjau surat">
      <template v-if="suratB">
        <div class="flex justify-between">
          <div class="nd-kop sp-kop">KESEHATAN DAERAH MILITER V/BRAWIJAYA<br>RUMAH SAKIT Tk. II dr. SOEPRAOEN</div>
          <div style="padding-top: 13pt;">Malang, {{ surat.tanggal }}</div>
        </div>
        <table class="sp-kepala">
          <tbody>
            <tr><td style="width: 2.25cm;">Nomor</td><td style="width: .25cm;">:</td><td>{{ surat.no_surat }}</td></tr>
            <tr><td>Klasifikasi</td><td>:</td><td>{{ surat.klasifikasi }}</td></tr>
            <tr><td>Lampiran</td><td>:</td><td>{{ surat.lampiran }}</td></tr>
            <tr><td>Perihal</td><td>:</td><td class="nd-garis" v-html="html(surat.perihal) || '&nbsp;'"></td></tr>
          </tbody>
        </table>
        <table class="sp-tujuan">
          <tbody>
            <tr><td style="width: 1cm;"></td><td>Kepada</td></tr>
            <tr><td>Yth.</td><td v-html="html(surat.kepada) || '&nbsp;'"></td></tr>
            <tr><td></td><td>di</td></tr>
            <tr><td></td><td style="padding-bottom: 0;" v-html="html(surat.tempat)"></td></tr>
          </tbody>
        </table>
      </template>
      <template v-else>
      <div class="nd-kop">RUMAH SAKIT Tk. II dr. SOEPRAOEN<br>{{ (surat.nama_unit || '').toUpperCase() }}</div>

      <div class="nd-judul">NOTA DINAS<br>Nomor {{ surat.no_surat }}</div>

      <table class="nd-kepala">
        <tbody>
          <tr><td style="width: 3.1cm;">Kepada&nbsp; Yth</td><td style="width: .6cm;">:</td><td v-html="html(surat.kepada)"></td></tr>
          <tr><td>Dari</td><td>:</td><td>{{ surat.dari }}</td></tr>
          <tr><td>Perihal</td><td>:</td><td class="nd-garis" v-html="html(surat.perihal) || '&nbsp;'"></td></tr>
        </tbody>
      </table>

      </template>

      <div v-for="(poin, i) in surat.poin" :key="i" class="nd-poin">
        <template v-if="poin.judul">
          <p><span class="nd-no">{{ i + 1 }}.</span><span v-html="html(poin.judul.replace(/[: ]+$/, ''))"></span>{{ suratB ? ' :' : ':' }}</p>
          <p v-if="poin.teks" class="nd-isi" v-html="html(poin.teks)"></p>
        </template>
        <p v-else><span class="nd-no">{{ i + 1 }}.</span><span v-html="html(poin.teks)"></span></p>
        <table v-if="suratB && pasangan(poin.sub).length" class="sp-pasangan">
          <tbody>
            <tr v-for="([label, isi], j) in pasangan(poin.sub)" :key="j"><td style="width: .6cm;">{{ huruf(j) }}.</td><td style="width: 2.6cm; padding-right: .2cm;" v-html="html(label)"></td><td style="width: .35cm;">:</td><td v-html="html(isi)"></td></tr>
          </tbody>
        </table>
        <p v-for="(sub, j) in poin.sub" v-else :key="j" class="nd-sub"><span class="nd-no">{{ huruf(j) }}.</span><span v-html="html(sub)"></span></p>
        <table v-if="poin.tabel" class="nd-tabel">
          <thead><tr><th class="nd-tengah">No</th><th v-for="(k, x) in poin.tabel.kolom" :key="x" v-html="html(k)"></th></tr></thead>
          <tbody>
            <tr v-for="(baris, b) in poin.tabel.baris" :key="b"><td class="nd-tengah">{{ b + 1 }}</td><td v-for="(k, x) in poin.tabel.kolom" :key="x" v-html="html(baris[x]) || '&nbsp;'"></td></tr>
          </tbody>
        </table>
      </div>

      <div class="nd-ttd">
        <template v-if="!suratB">Malang, {{ surat.tanggal }}<br></template>
        {{ surat.dari }},<br>
        <span v-if="urlQr" class="nd-qr">
          <qrcode-vue :value="urlQr" :size="113" :margin="2" level="H" render-as="svg" />
          <img :src="logo" alt="" class="nd-qr-logo">
        </span>
        <span v-else class="nd-qr nd-qr-kosong">{{ suratB ? 'TTE Karumkit' : 'TTE kepala unit' }}</span>
        <div v-if="urlQr" class="nd-ket">{{ surat.keterangan_tte }}</div>
        {{ surat.ttd_nama }}<br>
        {{ surat.ttd_pangkat_nrp }}
      </div>

      <div v-if="suratB" class="sp-bawah">
        <div style="width: 9.6cm;">
          <template v-if="surat.tembusan && surat.tembusan.length">
            Tembusan :
            <div class="sp-daftar"><div v-for="(t, i) in surat.tembusan" :key="i"><span class="nd-no">{{ i + 1 }}.</span><span v-html="html(t)"></span></div></div>
          </template>
        </div>
        <table class="sp-cap">
          <tbody>
            <tr><th colspan="3">TELAH DITELITI OLEH :</th></tr>
            <tr><th style="width: 2.2cm;">PEJABAT</th><th style="width: 1.6cm;">PARAF</th><th>TANGGAL</th></tr>
            <tr v-for="[pejabat, pada] in surat.diteliti || [['Kaurpers'], ['Kasituud'], ['Waka']]" :key="pejabat"><td style="text-align: left;">{{ pejabat }}</td><td>{{ pada ? '✓' : '' }}</td><td>{{ pada }}</td></tr>
          </tbody>
        </table>
      </div>

      <div v-else-if="surat.tembusan && surat.tembusan.length" class="nd-tembusan">
        Tembusan :
        <div class="nd-daftar">
          <div v-for="(t, i) in surat.tembusan" :key="i"><span class="nd-no">{{ i + 1 }}.</span><span v-html="html(t)"></span></div>
        </div>
      </div>
    </article>
  </div>
</template>

<script>
  import { computed, ref, onMounted, onBeforeUnmount, onUpdated } from 'vue';
  import QrcodeVue from 'qrcode.vue';

  const LEBAR_A4 = 794;

  export default {
    name: 'NotaDinasKertas',
    components: { QrcodeVue },
    props: {
      surat: {
        type: Object,
        required: true
      },
      urlQr: {
        type: String,
        default: () => null
      }
    },
    setup(props) {
      const suratB = computed(() => props.surat.jenis === 'surat_b');
      const bingkai = ref(null);
      const kertas = ref(null);
      const skala = ref(1);
      const tinggi = ref(0);
      const logo = `${window.baseUrl}/img/logo-qr-tte.jpg`;
      let pengamat = null;

      function ukur() {
        if (!bingkai.value || !kertas.value) return;
        skala.value = Math.min(1, bingkai.value.clientWidth / LEBAR_A4);
        tinggi.value = Math.ceil(kertas.value.offsetHeight * skala.value) + 2;
      }

      onMounted(() => {
        ukur();
        pengamat = new ResizeObserver(ukur);
        pengamat.observe(bingkai.value);
        pengamat.observe(kertas.value);
      });
      onUpdated(ukur);
      onBeforeUnmount(() => pengamat && pengamat.disconnect());

      // Teks pengguna diamankan dulu, baru *kata* dijadikan miring
      function html(teks) {
        return _.escape((teks || '').trim())
          .replace(/\*([^*\r\n]+)\*/g, '<i>$1</i>')
          .replace(/\r\n|\r|\n/g, '<br>');
      }

      function huruf(indeks) {
        let hasil = '';
        for (let i = indeks + 1; i > 0; i = Math.floor((i - 1) / 26)) {
          hasil = String.fromCharCode(97 + ((i - 1) % 26)) + hasil;
        }
        return hasil;
      }

      // Sub poin "Hari : Senin" ditata sejajar, aturannya sama dengan NotaDinasSurat::pasangan()
      function pasangan(sub) {
        const hasil = (sub || []).map((t) => (t || '').trim().match(/^([^:\r\n]{1,25}?)\s*:\s+(\S[\s\S]*)$/));
        return hasil.length > 1 && hasil.every(Boolean) ? hasil.map((m) => [m[1], m[2]]) : [];
      }

      return { suratB, logo, bingkai, kertas, skala, tinggi, html, huruf, pasangan };
    }
  }
</script>

<style>
  .nd-kertas { width: 794px; min-height: 1123px; padding: 2cm 2cm 2cm 2.5cm; transform-origin: top left; font-family: Helvetica, Arial, sans-serif; font-size: 11.5pt; line-height: 1.45; color: #000; overflow-wrap: break-word; }
  .nd-kertas td { vertical-align: top; }
  .nd-kop { width: 8cm; text-align: center; line-height: 1.25; border-bottom: 1px solid #000; padding-bottom: 6pt; }
  .nd-judul { text-align: center; line-height: 1.3; margin-top: 22pt; }
  .nd-kepala { width: 16.5cm; margin-top: 14pt; }
  .nd-garis { border-bottom: 1px solid #000; padding-bottom: 6pt; }
  .nd-poin { margin-top: 15pt; text-align: justify; }
  .nd-no { display: inline-block; width: 1.25cm; text-align: left; }
  .nd-isi { margin-left: 1.25cm; text-indent: 1.25cm; }
  .nd-sub { margin-left: 1.25cm; }
  .nd-tabel { width: 15.25cm; margin: 6pt 0 0 1.25cm; border-collapse: collapse; line-height: 1.3; text-align: left; }
  .nd-tabel th, .nd-tabel td { border: 1px solid #000; padding: 3pt 5pt; overflow-wrap: anywhere; }
  .nd-tabel th { font-weight: bold; text-align: center; vertical-align: middle; }
  .nd-tabel .nd-tengah { width: 1cm; text-align: center; }
  .nd-ttd { width: 8cm; margin-top: 18pt; margin-left: 8.5cm; text-align: center; line-height: 1.3; }
  .nd-qr { position: relative; display: block; width: 3cm; height: 3cm; margin: 5pt auto 3pt; }
  .nd-qr svg { display: block; width: 100%; height: 100%; }
  .nd-qr-logo { position: absolute; top: 35%; left: 38.75%; width: 22.5%; height: 30%; max-width: none; }
  .nd-qr-kosong { display: flex; align-items: center; justify-content: center; border: 1px dashed #8FA0A9; color: #5F737D; font-size: 8pt; line-height: 1.2; }
  .nd-ket { font-size: 7.5pt; color: #333; margin-bottom: 4pt; }
  .nd-tembusan { margin-top: 24pt; }
  .sp-kertas { padding: 1.2cm 1.5cm 1.2cm 2.5cm; font-size: 11pt; line-height: 1.2; }
  .sp-kop { width: 8.6cm; line-height: 1.2; padding-bottom: 5pt; }
  .sp-kepala { width: 8.8cm; margin-top: 20pt; }
  .sp-tujuan { width: 6.6cm; margin: -6pt 0 20pt 10.4cm; }
  .sp-tujuan td { padding-bottom: 11pt; }
  .sp-kertas .nd-poin { margin-top: 13pt; }
  .sp-kertas .nd-no { width: 1cm; }
  .sp-kertas .nd-isi { margin: 10pt 0 0 1cm; text-indent: 1cm; }
  .sp-kertas .nd-sub { margin: 10pt 0 0 1cm; }
  .sp-pasangan { width: 16cm; margin: 11pt 0 0 1cm; text-align: left; }
  .sp-kertas .nd-tabel { width: 16cm; margin: 8pt 0 0 1cm; line-height: 1.2; }
  .sp-kertas .nd-ttd { width: 8.6cm; margin: 14pt 0 0 8.4cm; line-height: 1.2; }
  .sp-kertas .nd-qr { width: 2.6cm; height: 2.6cm; margin: 4pt auto 2pt; }
  .sp-bawah { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 10pt; }
  .sp-daftar { border-bottom: 1px solid #000; padding-bottom: 5pt; margin-top: 6pt; }
  .sp-daftar > div { padding-left: .75cm; text-indent: -.75cm; }
  .sp-kertas .sp-daftar .nd-no { width: .75cm; text-indent: 0; }
  .sp-cap { width: 6.8cm; border-collapse: collapse; font-size: 8.5pt; text-align: center; }
  .sp-cap th, .sp-cap td { height: 15pt; padding: 2pt 4pt; border: 1.3px solid #6a70b8; }
  .sp-cap th { color: #4a4f9e; font-weight: bold; }
  .nd-daftar { width: 10cm; border-bottom: 1px solid #000; padding-bottom: 5pt; margin-top: 4pt; }
</style>
