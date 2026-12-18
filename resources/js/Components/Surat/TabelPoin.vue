<template>
  <div ref="wadah">
    <div class="relative overflow-x-auto bg-white border border-gray-300 rounded-lg">
      <table class="w-full nd-isian" :style="{ minWidth: `${5.5 + tabel.kolom.length * 8}rem` }">
        <thead>
          <tr>
            <th class="w-10 text-center">No</th>
            <th v-for="(kolom, k) in tabel.kolom" :key="k">
              <div class="flex items-center">
                <input type="text" maxlength="60" class="font-semibold" v-model="tabel.kolom[k]" :placeholder="`Judul kolom ${k + 1}`" :aria-label="`Judul kolom ${k + 1}`" :disabled="disabled" @paste="tempel($event, -1, k)">
                <button v-if="tabel.kolom.length > 1" type="button" class="flex-none nd-hapus" :aria-label="`Hapus kolom ${kolom || k + 1}`" title="Hapus kolom" :disabled="disabled" @click="hapusKolom(k)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
              </div>
            </th>
            <th class="w-10"><span class="sr-only">Hapus baris</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(baris, b) in tabel.baris" :key="b">
            <td class="text-center text-gray-700">{{ b + 1 }}</td>
            <td v-for="(kolom, k) in tabel.kolom" :key="k">
              <textarea rows="1" maxlength="500" v-model="baris[k]" :aria-label="`${kolom || 'Kolom ' + (k + 1)}, baris ${b + 1}`" :disabled="disabled" @paste="tempel($event, b, k)"></textarea>
            </td>
            <td class="text-center">
              <button v-if="tabel.baris.length > 1" type="button" class="nd-hapus" :aria-label="`Hapus baris ${b + 1}`" title="Hapus baris" :disabled="disabled" @click="tabel.baris.splice(b, 1)">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-if="error || terpotong" class="mt-1 field-message" role="alert">{{ error || terpotong }}</p>
    <div class="flex flex-wrap items-center mt-2 gap-x-5 gap-y-2">
      <button v-if="tabel.baris.length < MAKS_BARIS" type="button" class="font-semibold text-blue-600 hover:underline" :disabled="disabled" @click="tambahBaris">Tambah baris</button>
      <button v-if="tabel.kolom.length < MAKS_KOLOM" type="button" class="font-semibold text-blue-600 hover:underline" :disabled="disabled" @click="tambahKolom">Tambah kolom</button>
      <span class="text-gray-600">Data dari Excel bisa langsung ditempel ke tabel.</span>
    </div>
  </div>
</template>

<script>
  import { ref, onMounted, onUpdated } from 'vue';

  // Samakan dengan validasi di NotaDinasController
  const MAKS_KOLOM = 8;
  const MAKS_BARIS = 100;

  // Salinan Excel: kolom dipisah tab, sel yang berisi baris baru diapit tanda kutip
  function bacaSalinan(teks) {
    const hasil = [['']];
    let kutip = false;
    const isi = teks.replace(/\r\n?/g, '\n').replace(/\n+$/, '');
    for (let i = 0; i < isi.length; i++) {
      const c = isi[i];
      const baris = hasil[hasil.length - 1];
      const akhir = baris.length - 1;
      if (kutip) {
        if (c === '"' && isi[i + 1] === '"') { baris[akhir] += '"'; i++; }
        else if (c === '"') kutip = false;
        else baris[akhir] += c;
      } else if (c === '"' && baris[akhir] === '' && /"(\t|\n|$)/.test(isi.slice(i + 1))) kutip = true;
      else if (c === '\t') baris.push('');
      else if (c === '\n') hasil.push(['']);
      else baris[akhir] += c;
    }
    return hasil;
  }

  export default {
    name: 'TabelPoin',
    props: {
      // Objek reaktif milik form: { kolom: [], baris: [[]] }
      tabel: {
        type: Object,
        required: true
      },
      error: {
        type: String,
        default: () => null
      },
      disabled: {
        type: Boolean,
        default: false
      }
    },
    setup(props) {
      const terpotong = ref('');
      const wadah = ref(null);

      // Sel meninggi mengikuti isinya; browser baru sudah menanganinya lewat CSS field-sizing
      function sesuaikanTinggi() {
        if (window.CSS && CSS.supports('field-sizing', 'content')) return;
        wadah.value.querySelectorAll('textarea').forEach((el) => {
          el.style.height = 'auto';
          el.style.height = `${el.scrollHeight}px`;
        });
      }
      onMounted(sesuaikanTinggi);
      onUpdated(sesuaikanTinggi);

      function tambahBaris() {
        props.tabel.baris.push(props.tabel.kolom.map(() => ''));
      }
      function tambahKolom() {
        props.tabel.kolom.push('');
        props.tabel.baris.forEach((baris) => baris.push(''));
      }
      function hapusKolom(k) {
        props.tabel.kolom.splice(k, 1);
        props.tabel.baris.forEach((baris) => baris.splice(k, 1));
      }
      function tempel(event, b, k) {
        const teks = event.clipboardData ? event.clipboardData.getData('text/plain') : '';
        terpotong.value = '';
        if (!/[\t\n]/.test(teks.trim())) return;
        event.preventDefault();

        const data = bacaSalinan(teks);
        const { kolom, baris } = props.tabel;
        const lebar = Math.max(...data.map((d) => d.length));
        while (kolom.length < Math.min(k + lebar, MAKS_KOLOM)) tambahKolom();
        while (baris.length < Math.min(b + data.length, MAKS_BARIS)) tambahBaris();
        data.forEach((sel, i) => sel.forEach((nilai, j) => {
          if (k + j >= MAKS_KOLOM || b + i >= MAKS_BARIS) return;
          if (b + i < 0) kolom[k + j] = nilai.trim().slice(0, 60);
          else baris[b + i][k + j] = nilai.trim().slice(0, 500);
        }));
        if (k + lebar > MAKS_KOLOM || b + data.length > MAKS_BARIS) {
          terpotong.value = `Sebagian data tidak masuk. Tabel memuat paling banyak ${MAKS_KOLOM} kolom dan ${MAKS_BARIS} baris.`;
        }
      }

      return { wadah, terpotong, tambahBaris, tambahKolom, hapusKolom, tempel, MAKS_KOLOM, MAKS_BARIS };
    }
  }
</script>

<style>
  .nd-isian th, .nd-isian td { border-bottom: 1px solid #DCE4E7; border-right: 1px solid #DCE4E7; padding: 0; vertical-align: middle; }
  .nd-isian th { background: #EEF3F4; text-align: left; font-weight: 600; }
  .nd-isian .text-center { text-align: center; }
  .nd-isian tr > :last-child { border-right: 0; }
  .nd-isian tbody tr:last-child td { border-bottom: 0; }
  .nd-isian input, .nd-isian textarea { display: block; width: 100%; min-width: 0; border: 0; background: transparent; padding: .55rem .6rem; font-size: inherit; line-height: 1.4; box-shadow: none; }
  .nd-isian textarea { resize: none; overflow: hidden; min-height: 2.5rem; field-sizing: content; }
  .nd-isian input:focus, .nd-isian textarea:focus { outline: 2px solid #0F5672; outline-offset: -2px; box-shadow: none; }
  .nd-hapus { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: .375rem; color: #5F737D; }
  .nd-hapus:hover, .nd-hapus:focus-visible { color: #B4322B; background: #FBECEA; }
</style>
