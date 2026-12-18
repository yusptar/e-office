<template>
  <div v-if="bisa" class="flex flex-wrap items-center justify-end gap-3">
    <p v-if="pesan" class="mr-auto field-message" role="alert">{{ pesan }}</p>
    <button type="button" class="btn-ui btn-ghost" :disabled="proses" @click="jalankan('unduh')">Unduh PDF</button>
    <button type="button" class="btn-ui btn-soft" :disabled="proses" @click="jalankan('cetak')">{{ proses ? 'Menyiapkan PDF' : 'Cetak' }}</button>
  </div>
</template>

<script>
  // pdf-lib dimuat hanya saat dipakai, supaya halaman lain tidak ikut berat
  let pustaka = null;
  function muatPdfLib() {
    if (window.PDFLib) return Promise.resolve(window.PDFLib);
    pustaka = pustaka || new Promise((berhasil, gagal) => {
      const s = document.createElement('script');
      s.src = `${window.baseUrl}/js/pdf-lib.min.js`;
      s.onload = () => berhasil(window.PDFLib);
      s.onerror = () => { pustaka = null; s.remove(); gagal(new Error('pdf-lib')); };
      document.head.appendChild(s);
    });
    return pustaka;
  }
  // Halaman selain A4 (misalnya hasil pindai F4) diperkecil atau diperbesar lalu diletakkan di tengah kertas A4
  const A4 = [595.28, 841.89];
  function jadikanA4(hal) {
    const { width: w, height: h, x, y } = hal.getCropBox();
    const [lebar, tinggi] = w > h ? [A4[1], A4[0]] : A4;
    if (Math.abs(w - lebar) < 3 && Math.abs(h - tinggi) < 3) return;
    const f = Math.min(lebar / w, tinggi / h);
    hal.scaleContent(f, f);
    hal.scaleAnnotations(f, f);
    const kotak = [x * f - (lebar - w * f) / 2, y * f - (tinggi - h * f) / 2, lebar, tinggi];
    ['setMediaBox', 'setCropBox', 'setBleedBox', 'setTrimBox', 'setArtBox'].forEach((n) => hal[n](...kotak));
  }
  const ambil = async (url) => (await window.axios.get(url, { responseType: 'arraybuffer' })).data;

  export default {
    name: 'CetakSurat',
    props: {
      surat: { type: Object, required: true }
    },
    data() {
      return { proses: false, pesan: '' };
    },
    computed: {
      bisa() {
        return this.surat.status == 2 && this.surat.paraf == 1 && !!this.surat.waka;
      },
      nama() {
        return `Disposisi ${(this.surat.no_surat || '').replace(/[^A-Za-z0-9]+/g, '-')}`;
      }
    },
    methods: {
      // Lembar disposisi di depan, lalu semua halaman surat
      async gabungkan() {
        const { PDFDocument } = await muatPdfLib();
        const hasil = await PDFDocument.load(await ambil(route('admin.surat.lembar-disposisi', { pengajuan: this.surat.slug })));
        const file = this.surat.file_surat || '';
        if (file.toLowerCase().endsWith('.pdf')) {
          try {
            const asli = await PDFDocument.load(await ambil(route('admin.surat.cetak-surat', { pengajuan: this.surat.slug })));
            (await hasil.copyPages(asli, asli.getPageIndices())).forEach((h) => jadikanA4(hasil.addPage(h)));
          } catch (e) {
            this.pesan = 'File suratnya terkunci atau tidak bisa dibaca, jadi PDF ini hanya berisi lembar disposisi.';
          }
        } else {
          this.pesan = file ? 'Surat ini berupa file Word, jadi PDF ini hanya berisi lembar disposisi.' : '';
        }
        hasil.setTitle(this.nama, { showInWindowTitleBar: true });
        return new Blob([await hasil.save()], { type: 'application/pdf' });
      },
      async jalankan(aksi) {
        this.proses = true;
        this.pesan = '';
        // Tab dibuka sebelum menunggu, kalau tidak akan diblokir browser
        const tab = aksi === 'cetak' ? window.open('', '_blank') : null;
        if (tab) tab.document.title = 'Menyiapkan PDF';
        try {
          const url = URL.createObjectURL(await this.gabungkan());
          if (tab) {
            tab.location.href = url;
          } else {
            const a = document.createElement('a');
            a.href = url;
            a.download = `${this.nama}.pdf`;
            document.body.appendChild(a);
            a.click();
            a.remove();
          }
          setTimeout(() => URL.revokeObjectURL(url), 10 * 60 * 1000);
        } catch (e) {
          if (tab) tab.close();
          this.pesan = 'PDF belum bisa dibuat. Muat ulang halaman lalu coba lagi.';
        } finally {
          this.proses = false;
        }
      }
    }
  }
</script>
