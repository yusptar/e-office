<template>
  <form class="grid items-start gap-6 nd-tata" @submit.prevent="submit">
    <div class="min-w-0 space-y-5">
      <ol class="flex flex-wrap gap-y-3 px-5 py-4 surface" aria-label="Perjalanan surat">
        <li v-for="(tahap, i) in tahapan" :key="tahap" :class="['nd-tahap', i === 0 ? 'nd-tahap-kini' : '']" :aria-current="i === 0 ? 'step' : null">
          <span class="nd-angka">{{ i + 1 }}</span>{{ tahap }}
        </li>
      </ol>

      <div v-if="surat && surat.catatan_kembali" class="px-4 py-3 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
        <p class="font-semibold">Catatan dari kepala unit</p>
        <p class="mt-1 whitespace-pre-line">{{ surat.catatan_kembali }}</p>
      </div>

      <div v-if="form.ruangan && !kepala && !memuat" class="px-5 py-4 text-yellow-800 border border-yellow-200 rounded-xl bg-yellow-50">
        <p class="font-semibold">Kepala unit {{ form.ruangan }} belum diatur</p>
        <p class="mt-1">Surat tetap bisa diunggah. Paraf baru bisa diberikan setelah admin menandai akun kepala unit di List Users.</p>
      </div>

      <div class="p-5 space-y-5 surface md:p-6">
        <div class="grid gap-5 sm:grid-cols-2">
          <div>
            <label for="ug-jenis" class="field-label">Jenis surat <span class="text-red-500">*</span></label>
            <select id="ug-jenis" :class="kelas('jenis_surat')" v-model="form.jenis_surat" :disabled="form.processing">
              <option value="Surat Perintah">Surat Perintah (Sprin)</option>
              <option value="Surat Lainnya">Surat lainnya</option>
            </select>
            <p v-if="form.errors.jenis_surat" class="mt-1 field-message">{{ form.errors.jenis_surat }}</p>
          </div>
          <div v-if="form.jenis_surat === 'Surat Lainnya'">
            <label for="ug-jenis-lain" class="field-label">Nama jenis surat</label>
            <input id="ug-jenis-lain" type="text" maxlength="50" placeholder="Misalnya Surat Keterangan" :class="kelas('jenis_lainnya')" v-model="form.jenis_lainnya" :disabled="form.processing">
            <p v-if="form.errors.jenis_lainnya" class="mt-1 field-message">{{ form.errors.jenis_lainnya }}</p>
          </div>
        </div>

        <div>
          <span class="field-label">Asal surat <span class="text-red-500">*</span></span>
          <select-search :class="kelas('ruangan')" v-model="form.ruangan" :disabled="form.processing" :options="pilihanUnit" />
          <p v-if="form.errors.ruangan" class="mt-1 field-message">{{ form.errors.ruangan }}</p>
          <p v-else class="mt-1 text-gray-600">Kepala unit ini yang memberi paraf sebelum surat dikirim ke Kasi TUUD.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <div>
            <label for="ug-nomor" class="field-label">Nomor surat <span class="text-red-500">*</span></label>
            <input id="ug-nomor" type="text" maxlength="255" placeholder="Sesuai nomor di surat" :class="kelas('no_surat')" v-model="form.no_surat" :disabled="form.processing">
            <p v-if="form.errors.no_surat" class="mt-1 field-message">{{ form.errors.no_surat }}</p>
          </div>
          <div>
            <label for="ug-perihal" class="field-label">Perihal <span class="text-red-500">*</span></label>
            <input id="ug-perihal" type="text" maxlength="255" :class="kelas('perihal')" v-model="form.perihal" :disabled="form.processing">
            <p v-if="form.errors.perihal" class="mt-1 field-message">{{ form.errors.perihal }}</p>
          </div>
        </div>

        <div>
          <label for="ug-file" class="field-label">File surat <span v-if="!surat" class="text-red-500">*</span></label>
          <input id="ug-file" type="file" accept=".pdf,.doc,.docx" :class="kelas('file_surat', 'field field-file')" @change="pilihFile" :disabled="form.processing">
          <progress v-if="form.progress" class="w-full mt-2" :value="form.progress.percentage" max="100">{{ form.progress.percentage }}%</progress>
          <p v-if="form.errors.file_surat" class="mt-1 field-message">{{ form.errors.file_surat }}</p>
          <p v-else class="mt-1 text-gray-600">PDF atau Word, maksimal 2 MB.<template v-if="surat"> Biarkan kosong kalau filenya tidak diganti.</template></p>
        </div>
      </div>

      <div class="z-10 px-5 py-4 surface md:px-6 md:sticky md:bottom-0 md:shadow-lg">
        <p v-if="form.hasErrors" class="mb-3 field-message" role="alert">Surat belum tersimpan. Periksa isian yang ditandai.</p>
        <div class="flex flex-wrap items-center justify-end gap-3">
          <p class="mr-auto text-gray-600">{{ kepala ? `Paraf oleh ${kepala.nama}` : 'Paraf menunggu kepala unit diatur' }}</p>
          <button type="submit" class="btn-ui btn-main" :disabled="form.processing || memuat">{{ surat ? 'Simpan dan ajukan lagi' : 'Simpan dan ajukan paraf' }}</button>
        </div>
      </div>
    </div>

    <div class="min-w-0 nd-samping">
      <div class="nd-meja">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
          <p class="font-semibold text-white">Pratinjau surat</p>
          <p v-if="namaFile" class="text-sm text-blue-100 break-all">{{ namaFile }}</p>
        </div>
        <iframe v-if="pratinjau && pdf" :src="pratinjau" title="Pratinjau surat" class="w-full bg-white rounded-lg ug-pratinjau"></iframe>
        <div v-else class="flex flex-col items-center justify-center px-6 text-center bg-white rounded-lg ug-pratinjau">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-blue-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M12 18v-6M9.5 14.5 12 12l2.5 2.5"/></svg>
          <p class="mt-3 font-semibold text-gray-900">{{ pratinjau ? 'Pratinjau hanya untuk file PDF' : 'Belum ada file' }}</p>
          <p class="max-w-xs mt-1 text-gray-600">{{ pratinjau ? 'File Word tetap bisa diajukan. Kepala unit membukanya dengan mengunduh.' : 'Pilih file surat, isinya tampil di sini untuk diperiksa sebelum diajukan.' }}</p>
        </div>
      </div>
    </div>
  </form>
</template>

<script>
  import { computed, onBeforeUnmount, ref, watch } from 'vue';
  import { useForm, usePage } from '@inertiajs/inertia-vue3';
  import SelectSearch from '@/Components/Select/SelectSearch.vue';

  export default {
    name: 'SuratUnggahanForm',
    components: { SelectSearch },
    props: {
      daftarUnit: { type: Array, default: () => [] },
      // Diisi saat mengubah surat yang sudah ada
      surat: { type: Object, default: () => null }
    },
    setup(props) {
      const s = props.surat;
      const unitAkun = usePage().props.value.currentUser.ruangan || '';
      const form = useForm({
        jenis_surat: s ? s.jenis_surat : 'Surat Perintah',
        jenis_lainnya: s ? (s.jenis_lainnya || '') : '',
        ruangan: s ? s.ruangan : (props.daftarUnit.includes(unitAkun) ? unitAkun : ''),
        no_surat: s ? s.no_surat : '',
        perihal: s ? s.perihal : '',
        file_surat: null,
      });
      const tahapan = ['Unggah surat', 'Paraf kepala unit', 'Kasi TUUD', 'Waka', 'Karumkit', 'Distribusi'];
      const pilihanUnit = computed(() => props.daftarUnit.map((u) => ({ label: u, value: u })));

      // Pratinjau: file yang baru dipilih, atau file lama saat mengubah
      const fileLama = s && s.file ? `${window.baseUrl}/storage/${s.file}` : '';
      const pratinjau = ref(fileLama);
      const namaFile = ref(s && s.file ? s.file.split('/').pop() : '');
      const pdf = ref(namaFile.value.toLowerCase().endsWith('.pdf'));
      let urlSementara = '';
      function pilihFile(e) {
        const file = e.target.files[0] || null;
        if (urlSementara) URL.revokeObjectURL(urlSementara);
        urlSementara = file ? URL.createObjectURL(file) : '';
        form.file_surat = file;
        form.clearErrors('file_surat');
        pratinjau.value = file ? urlSementara : fileLama;
        namaFile.value = file ? file.name : (s && s.file ? s.file.split('/').pop() : '');
        pdf.value = namaFile.value.toLowerCase().endsWith('.pdf');
      }
      onBeforeUnmount(() => { if (urlSementara) URL.revokeObjectURL(urlSementara); });

      // Kepala unit yang akan memaraf
      const kepala = ref(null);
      const memuat = ref(false);
      async function muatKepala(ruangan) {
        kepala.value = null;
        if (!ruangan) return;
        memuat.value = true;
        try {
          const { data } = await window.axios.get(route('admin.surat.unggahan.unit', { ruangan }));
          if (form.ruangan === ruangan) kepala.value = data.kepala;
        } catch (e) {
          kepala.value = null;
        } finally {
          memuat.value = false;
        }
      }
      watch(() => form.ruangan, muatKepala, { immediate: true });

      const kelas = (kolom, dasar = 'field') => ({ [dasar]: true, 'field-error': form.errors[kolom] });

      function submit() {
        const opsi = { preserveScroll: true, forceFormData: true };
        if (s) form.post(route('admin.surat.unggahan.update', { nota: s.slug }), opsi);
        else form.post(route('admin.surat.unggahan.store'), opsi);
      }

      return { form, tahapan, pilihanUnit, pratinjau, namaFile, pdf, pilihFile, kepala, memuat, kelas, submit };
    }
  }
</script>

<style>
  .ug-pratinjau { height: 70vh; border: 0; }
  @media (min-width: 768px) { .ug-pratinjau { height: calc(100vh - 150px); } }
</style>
