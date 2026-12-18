<template>
  <form class="ld" @submit.prevent="$emit('kirim')">
    <header class="ld-kop">
      <p>KESEHATAN DAERAH MILITER V/BRAWIJAYA<br>RUMAH SAKIT Tk. II dr. SOEPRAOEN</p>
      <a v-if="surat.file_surat" :href="`${baseUrl}/storage/${surat.file_surat}`" target="_blank" rel="noopener" class="btn-ui btn-soft btn-sm">Lihat surat</a>
    </header>

    <div class="ld-judul">
      <h2>LEMBAR DISPOSISI</h2>
      <p>Nomor : {{ agendaTampil }}</p>
    </div>

    <dl class="ld-data">
      <div><dt>Terima dari</dt><dd>{{ surat.asal_surat || surat.ruangan_val || '-' }}</dd></div>
      <div><dt>Tanggal terima</dt><dd>{{ tanggalJam(surat.created_at) }}</dd></div>
      <div><dt>Nomor surat</dt><dd>{{ surat.no_surat || '-' }}</dd></div>
      <div><dt>Tanggal surat</dt><dd>{{ tanggalPanjang(surat.tanggal_surat) }}</dd></div>
      <div class="ld-lebar"><dt>Perihal</dt><dd class="font-semibold">{{ (surat.perihal_surat || '-').replace(/\*/g, '') }}</dd></div>
      <div v-if="!kasi" class="ld-lebar"><dt>Yth.</dt><dd class="font-semibold">{{ namaPimpinan }}</dd></div>
    </dl>

    <telah-diteliti v-if="surat.diteliti && !kasi" class="max-w-md mt-5" :paraf="surat.diteliti" />

    <!-- Diisi Kasi TUUD -->
    <template v-if="kasi">
      <div class="mt-5">
        <fieldset class="max-w-sm">
          <legend class="field-label">Sifat surat <span class="text-red-500">*</span></legend>
          <div class="ld-pilih">
            <label v-for="s in ['Biasa', 'Segera']" :key="s" :class="{ 'ld-aktif': form.sifat_surat === s }"><input type="radio" name="ld-sifat" :value="s" v-model="form.sifat_surat" :disabled="form.processing">{{ s }}</label>
          </div>
          <p v-if="form.errors.sifat_surat" class="mt-1 field-message">{{ form.errors.sifat_surat }}</p>
        </fieldset>
      </div>

      <section class="ld-kotak">
        <h3><label for="ld-saran">SARAN KASI TUUD</label></h3>
        <div class="p-4">
          <textarea id="ld-saran" rows="4" maxlength="1000" :class="['field', { 'field-error': form.errors.catatan_kasi_tuud }]" v-model="form.catatan_kasi_tuud" :disabled="form.processing"></textarea>
          <p v-if="form.errors.catatan_kasi_tuud" class="mt-1 field-message">{{ form.errors.catatan_kasi_tuud }}</p>

          <div class="flex flex-wrap items-center gap-3 mt-4">
            <label for="ld-jenis" class="field-label">Pilihan kalimat</label>
            <select id="ld-jenis" class="w-auto max-w-full field" v-model="jenis" :disabled="form.processing">
              <option v-for="t in semuaTemplate" :key="t.nama" :value="t.nama">{{ t.nama }}{{ t.nama === cocok.nama ? ' (sesuai perihal)' : '' }}</option>
            </select>
          </div>
          <div class="mt-3 space-y-2">
            <button v-for="kalimat in template.saran" :key="kalimat" type="button" :class="['ld-kalimat', { 'ld-aktif': form.catatan_kasi_tuud === kalimat }]" :aria-pressed="form.catatan_kasi_tuud === kalimat" :disabled="form.processing" @click="form.catatan_kasi_tuud = kalimat">{{ kalimat }}</button>
          </div>
        </div>
      </section>
      <p class="mt-4 text-gray-600">Setelah diajukan, surat dikirim ke Waka untuk diberi saran, lalu ke Karumkit untuk disposisi.</p>
    </template>

    <!-- Diisi pimpinan -->
    <template v-else>
      <section class="ld-kotak">
        <h3>SARAN KASI TUUD</h3>
        <p class="p-4 whitespace-pre-line">{{ surat.catatan_kasi_tuud || '-' }}</p>
      </section>

      <section v-if="surat.waka" class="ld-kotak">
        <h3>SARAN WAKA</h3>
        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:justify-between">
          <div class="min-w-0 space-y-2">
            <p class="whitespace-pre-line">{{ surat.waka.saran || 'Tidak ada catatan.' }}</p>
            <p v-if="surat.waka.tujuan" class="text-gray-700">Usulan diteruskan kepada: {{ surat.waka.tujuan }}</p>
            <p v-if="surat.waka.tindakan" class="text-gray-700">Usulan tindakan: {{ surat.waka.tindakan }}</p>
            <p v-if="!surat.waka_kode" class="text-gray-600">{{ surat.waka.nama }}, {{ tanggalJam(surat.waka.pada) }} (tanpa paraf)</p>
          </div>
          <paraf-qr waka :surat="surat" />
        </div>
      </section>

      <div v-if="!adaUsulanWaka && (cocok.ke.length || cocok.tindakan.length)" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 mt-5 rounded-lg bg-blue-50">
        <p class="flex-1 min-w-0 text-gray-800">Usulan sesuai perihal: {{ [...cocok.ke, ...cocok.tindakan].join(', ') }}</p>
        <button type="button" class="btn-ui btn-soft btn-sm" :disabled="form.processing" @click="pakaiUsulan">Pakai usulan</button>
      </div>

      <section class="ld-kotak">
        <h3>DITERUSKAN KEPADA<span v-if="surat.posisi_surat === 'Waka'" class="font-normal"> (boleh dikosongkan)</span></h3>
        <div class="ld-dua">
          <ul v-for="(kolom, k) in DITERUSKAN" :key="k">
            <li v-for="[no, baris] in kolom" :key="baris.utama">
              <span class="ld-no">{{ no }}.</span>
              <div class="min-w-0">
                <label class="ld-centang font-semibold"><input type="checkbox" :value="baris.utama" v-model="diteruskan" :disabled="form.processing">{{ baris.utama }}</label>
                <div v-if="baris.sub.length" class="ld-sub">
                  <label v-for="s in baris.sub" :key="s" class="ld-centang"><input type="checkbox" :value="namaSub(baris.utama, s)" v-model="diteruskan" :disabled="form.processing">{{ s }}</label>
                </div>
              </div>
            </li>
            <li v-if="k === 1">
              <span class="ld-no">19.</span>
              <input type="text" maxlength="100" class="field" v-model="lainnya" placeholder="Lainnya" aria-label="Diteruskan kepada lainnya" :disabled="form.processing">
            </li>
          </ul>
        </div>
        <p v-if="form.errors.asal_surat" class="px-4 pb-3 field-message">{{ form.errors.asal_surat }}</p>
      </section>

      <section class="ld-kotak">
        <h3>TINDAKAN<span v-if="surat.posisi_surat === 'Waka'" class="font-normal"> (boleh dikosongkan)</span></h3>
        <div class="ld-dua">
          <ul v-for="(kolom, k) in TINDAKAN" :key="k">
            <li v-for="(t, i) in kolom" :key="t">
              <span class="ld-no">{{ i + 1 + k * 7 }}.</span>
              <label class="ld-centang"><input type="checkbox" :value="t" v-model="tindakan" :disabled="form.processing">{{ t }}</label>
            </li>
            <template v-if="k === 1">
              <li><span class="ld-no">13.</span><input type="text" maxlength="80" class="field" v-model="diwakili" placeholder="Agar diwakili oleh" aria-label="Agar diwakili oleh" :disabled="form.processing"></li>
              <li><span class="ld-no">14.</span><input type="text" maxlength="80" class="field" v-model="tindakanLain" placeholder="Tindakan lain" aria-label="Tindakan lain" :disabled="form.processing"></li>
            </template>
          </ul>
        </div>
        <p v-if="form.errors.rencana_aksi" class="px-4 pb-3 field-message">{{ form.errors.rencana_aksi }}</p>
      </section>

      <section class="ld-kotak">
        <h3><label for="ld-catatan">{{ surat.posisi_surat === 'Waka' ? 'SARAN WAKA' : 'DISPOSISI KARUMKIT' }}</label></h3>
        <div class="flex flex-col gap-4 p-4 sm:flex-row">
          <div class="flex-1">
            <textarea id="ld-catatan" rows="5" maxlength="1000" :class="['field', { 'field-error': form.errors.catatan_ka }]" v-model="form.catatan_ka" :disabled="form.processing"></textarea>
            <p v-if="form.errors.catatan_ka" class="mt-1 field-message">{{ form.errors.catatan_ka }}</p>
          </div>
          <div class="w-full sm:w-56">
            <div class="flex flex-col items-center justify-center px-3 py-4 text-center border border-gray-300 border-dashed rounded-lg bg-gray-50" style="min-height: 6.5rem;">
              <template v-if="form.paraf && pemaraf">
                <p class="text-gray-600">Akan diparaf oleh</p>
                <p class="font-semibold">{{ pemaraf.nama }}</p>
                <p v-if="pemaraf.pangkat" class="text-gray-800">{{ pemaraf.pangkat }}</p>
              </template>
              <span v-else class="text-gray-600">{{ bolehParaf ? 'Belum diparaf' : `Paraf hanya dari akun dengan role ${surat.posisi_surat === 'Waka' ? 'Wakarumkit (ID 4)' : 'Karumkit (ID 3)'}. Role akun ini: ${roleAkun}` }}</span>
            </div>
            <p v-if="ttdSuratB" class="mt-2 text-gray-800">Paraf ini sekaligus TTE Anda pada {{ surat.jenis_surat }}. Baca suratnya lewat tombol Lihat surat.</p>
            <p v-if="form.paraf && pemaraf" class="mt-2 text-gray-600">QR dibuat saat lembar ini disimpan.</p>
            <button v-else-if="bolehParaf" type="button" class="w-full mt-2 btn-ui btn-soft btn-sm" :disabled="form.processing" @click="$emit('paraf')">Paraf</button>
            <p v-if="form.errors.paraf" class="mt-1 field-message">{{ form.errors.paraf }}</p>
          </div>
        </div>
      </section>
    </template>

    <footer class="ld-kaki">
      <p v-if="form.hasErrors" class="mr-auto field-message" role="alert">Belum tersimpan. Periksa isian yang ditandai.</p>
      <button type="button" class="btn-ui btn-ghost" :disabled="form.processing" @click="$emit('batal')">Batal</button>
      <button type="submit" class="btn-ui btn-main" :disabled="form.processing">{{ kasi ? 'Ajukan ke Waka' : (surat.posisi_surat === 'Waka' ? 'Teruskan ke Karumkit' : (ttdSuratB ? 'Tanda tangani dan simpan' : 'Simpan disposisi')) }}</button>
    </footer>
  </form>
</template>

<script>
  import TelahDiteliti from '@/Components/Surat/TelahDiteliti.vue';
  import { computed, ref, watch } from 'vue';
  import { usePage } from '@inertiajs/inertia-vue3';
  import ParafQr from './ParafQr.vue';
  import { DITERUSKAN, TEMPLATE, TINDAKAN, UMUM, cariTemplate, namaSub, tanggalJam, tanggalPanjang } from './disposisi';

  export default {
    name: 'LembarDisposisi',
    components: { TelahDiteliti, ParafQr },
    emits: ['kirim', 'batal', 'paraf'],
    props: {
      surat: { type: Object, required: true },
      // useForm milik halaman, diisi langsung oleh lembar ini
      form: { type: Object, required: true },
      kasi: { type: Boolean, default: () => false },
      // Pejabat yang passwordnya sudah diperiksa: { nama, pangkat }
      pemaraf: { type: Object, default: () => null },
      // Nomor yang akan diberikan server saat surat diajukan
      agenda: { type: String, default: () => '' }
    },
    setup(props) {
      const cocok = cariTemplate(props.surat.perihal_surat);
      const semuaTemplate = [...TEMPLATE, UMUM];
      const jenis = ref(cocok.nama);
      const template = computed(() => semuaTemplate.find((t) => t.nama === jenis.value));
      const diteruskan = ref([]);
      const lainnya = ref('');
      const tindakan = ref([]);
      const diwakili = ref('');
      const tindakanLain = ref('');

      // Kalimat pertama langsung terisi, Kasi TUUD tinggal mengubah bila perlu
      if (props.kasi && !props.form.catatan_kasi_tuud) {
        props.form.catatan_kasi_tuud = cocok.saran[0];
      }

      const urut = (daftar, pilihan) => daftar.filter((n) => pilihan.includes(n));
      const semuaTujuan = DITERUSKAN.flat().flatMap(([, b]) => [b.utama, ...b.sub.map((s) => namaSub(b.utama, s))]);
      // Usulan Waka langsung tercentang, Karumkit tinggal mengubah bila perlu
      const usulanWaka = props.kasi ? null : props.surat.waka;
      const adaUsulanWaka = !!(usulanWaka && (usulanWaka.tujuan || usulanWaka.tindakan));
      if (adaUsulanWaka) {
        const pecah = (teks) => (teks || '').split('; ').filter(Boolean);
        const tujuan = pecah(usulanWaka.tujuan);
        diteruskan.value = tujuan.filter((n) => semuaTujuan.includes(n));
        lainnya.value = tujuan.filter((n) => !semuaTujuan.includes(n)).join('; ');
        const aksi = pecah(usulanWaka.tindakan);
        const AWAL = 'Agar diwakili oleh ';
        tindakan.value = aksi.filter((n) => TINDAKAN.flat().includes(n));
        diwakili.value = (aksi.find((n) => n.startsWith(AWAL)) || '').slice(AWAL.length);
        tindakanLain.value = aksi.filter((n) => !TINDAKAN.flat().includes(n) && !n.startsWith(AWAL)).join('; ');
      }
      if (!props.kasi) {
        watch([diteruskan, lainnya], () => {
          props.form.asal_surat = [...urut(semuaTujuan, diteruskan.value), lainnya.value.trim()].filter(Boolean).join('; ');
        }, { immediate: true });
        watch([tindakan, diwakili, tindakanLain], () => {
          props.form.rencana_aksi = [
            ...urut(TINDAKAN.flat(), tindakan.value),
            diwakili.value.trim() && `Agar diwakili oleh ${diwakili.value.trim()}`,
            tindakanLain.value.trim(),
          ].filter(Boolean).join('; ');
        }, { immediate: true });
      }

      function pakaiUsulan() {
        diteruskan.value = [...new Set([...diteruskan.value, ...cocok.ke])];
        tindakan.value = [...new Set([...tindakan.value, ...cocok.tindakan])];
      }

      const agendaTampil = computed(() => {
        const nomor = props.surat.no_agenda || (props.kasi ? props.agenda : '');
        return nomor ? String(nomor).replace(/\s*\/\s*/g, ' / ') : '-';
      });
      const namaPimpinan = props.surat.posisi_surat === 'Waka' ? 'Wakil Kepala Rumah Sakit Tk. II dr. Soepraoen' : 'Kepala Rumah Sakit Tk. II dr. Soepraoen';

      // Dari akun yang sedang login. window.jabatanId tidak dipakai karena hanya terisi saat halaman dimuat penuh.
      const akun = computed(() => usePage().props.value.currentUser || {});
      const bolehParaf = computed(() => Number(akun.value.jabatan_id) === (props.surat.posisi_surat === 'Waka' ? 4 : 3));
      // Pada Surat Keluar Instansi, paraf Karumkit sekaligus tanda tangan suratnya
      const ttdSuratB = computed(() => !!props.surat.surat_keluar_instansi && props.surat.posisi_surat !== 'Waka' && bolehParaf.value);
      const roleAkun = computed(() => (akun.value.jabatan ? akun.value.jabatan.nama_jabatan : '-'));

      return {
        ttdSuratB,
        DITERUSKAN, TINDAKAN, namaSub, baseUrl: window.baseUrl,
        cocok, semuaTemplate, jenis, template, diteruskan, lainnya, tindakan, diwakili, tindakanLain,
        adaUsulanWaka, pakaiUsulan, tanggalPanjang, tanggalJam, agendaTampil, namaPimpinan, bolehParaf, roleAkun,
      };
    }
  }
</script>

<style>
  .ld { padding: 1.5rem 1.5rem 0; color: #14252D; }
  .ld textarea.field { height: auto; min-height: 6.5rem; }
  .ld-kop { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
  .ld-kop p { text-align: center; font-weight: 700; line-height: 1.35; border-bottom: 1px solid #14252D; padding-bottom: .5rem; }
  .ld-judul { margin: 1.25rem 0; text-align: center; }
  .ld-judul h2 { font-size: 1.125rem; font-weight: 700; }
  .ld-data { display: grid; border-top: 1px solid #B9C6CB; }
  .ld-data > div { display: grid; grid-template-columns: 8rem minmax(0, 1fr); gap: .75rem; padding: .5rem 0; border-bottom: 1px solid #DCE4E7; }
  .ld-data dt { color: #4A5F69; }
  .ld-data dd { overflow-wrap: anywhere; }
  .ld-pilih { display: flex; gap: .5rem; margin-top: .25rem; }
  .ld-pilih label { display: flex; flex: 1; align-items: center; justify-content: center; min-height: 2.625rem; padding: 0 .75rem; border: 1px solid #B9C6CB; border-radius: .5rem; background: #fff; cursor: pointer; }
  .ld-pilih input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  .ld-pilih label:focus-within, .ld-kalimat:focus-visible { outline: 2px solid #0F5672; outline-offset: 2px; }
  .ld-pilih .ld-aktif { border-color: #0F5672; background: #0F5672; color: #fff; font-weight: 600; }
  .ld-kotak { margin-top: 1.25rem; border: 1px solid #8FA0A9; border-radius: .5rem; overflow: hidden; }
  .ld-kotak h3 { padding: .5rem 1rem; text-align: center; font-weight: 700; background: #EEF3F4; border-bottom: 1px solid #8FA0A9; }
  .ld-kalimat { display: block; width: 100%; padding: .625rem .875rem; text-align: left; border: 1px solid #DCE4E7; border-radius: .5rem; background: #fff; }
  .ld-kalimat:hover { border-color: #0F5672; }
  .ld-kalimat.ld-aktif { border-color: #0F5672; background: #E8F1F4; }
  .ld-dua li { display: flex; gap: .5rem; padding: .625rem 1rem; border-bottom: 1px solid #DCE4E7; }
  .ld-no { flex: none; width: 1.75rem; color: #4A5F69; }
  .ld-dua li > .field { margin: -.25rem 0; }
  .ld-centang { display: inline-flex; align-items: flex-start; gap: .5rem; cursor: pointer; }
  .ld-centang input { flex: none; width: 1.125rem; height: 1.125rem; margin-top: .125rem; border: 1px solid #8FA0A9; border-radius: .25rem; color: #0F5672; }
  .ld-sub { display: flex; flex-wrap: wrap; gap: .375rem 1rem; margin-top: .375rem; }
  .ld-kaki { position: sticky; bottom: 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: .75rem; margin: 1.25rem -1.5rem 0; padding: 1rem 1.5rem; background: #fff; border-top: 1px solid #DCE4E7; }
  @media (min-width: 640px) {
    .ld-data { grid-template-columns: 1fr 1fr; column-gap: 1.5rem; }
    .ld-lebar { grid-column: 1 / -1; }
    .ld-dua { display: grid; grid-template-columns: 1fr 1fr; }
    .ld-dua ul:first-child { border-right: 1px solid #DCE4E7; }
  }
</style>
