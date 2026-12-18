<template>
  <Head :title="`${surat.jenis_surat} ${surat.no_surat}`" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <div>
        <h2 class="page-heading">{{ surat.no_surat }}</h2>
        <p class="mt-1 text-gray-600">{{ surat.jenis_surat }} dari {{ surat.ruangan }}. {{ surat.perihal }}</p>
      </div>
    </template>

    <div class="flex flex-col-reverse gap-6 xl:flex-row xl:items-start">
      <div class="w-full min-w-0 max-w-4xl nd-meja">
        <iframe v-if="pdf" :src="urlFile" :title="`File ${surat.no_surat}`" class="w-full bg-white rounded-lg ug-lihat"></iframe>
        <div v-else class="flex flex-col items-center justify-center px-6 text-center bg-white rounded-lg ug-lihat">
          <p class="font-semibold text-gray-900">File Word tidak bisa ditampilkan di sini</p>
          <p class="max-w-sm mt-1 text-gray-600">Unduh filenya untuk diperiksa.</p>
          <a :href="urlFile" download class="mt-4 btn-ui btn-main">Unduh file</a>
        </div>
      </div>

      <aside class="w-full p-5 surface xl:w-80 xl:flex-none xl:sticky xl:top-6">
        <status-nota :status="nota.status" jenis="unggahan" />
        <p class="mt-3 font-semibold text-gray-900">{{ nota.posisi.keterangan }}</p>

        <ol class="mt-5" aria-label="Perjalanan surat">
          <li v-for="(t, i) in perjalanan" :key="t.judul" class="nd-jejak" :class="`nd-jejak-${t.keadaan}`" :aria-current="t.keadaan === 'kini' ? 'step' : null">
            <span class="nd-jejak-titik">
              <svg v-if="t.keadaan === 'selesai'" xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-label="Selesai"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
              <template v-else>{{ i + 1 }}</template>
            </span>
            <div class="min-w-0">
              <p class="font-semibold">{{ t.judul }}</p>
              <p v-if="t.ket" class="text-gray-600 break-words">{{ t.ket }}</p>
            </div>
          </li>
        </ol>

        <telah-diteliti v-if="nota.diteliti" class="mt-5" :paraf="nota.diteliti" />

        <div v-if="!nota.kepala_diatur" class="px-4 py-3 mt-4 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
          <p class="font-semibold">Kepala unit belum diatur</p>
          <p class="mt-1">Minta admin menandai akun kepala unit di List Users. Setelah itu surat ini bisa dilanjutkan.</p>
        </div>

        <div v-if="nota.status === 'dikembalikan'" class="px-4 py-3 mt-4 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
          <p class="font-semibold">Catatan perbaikan</p>
          <p class="mt-1 whitespace-pre-line">{{ nota.catatan_kembali }}</p>
        </div>

        <div class="flex flex-col gap-3 mt-5">
          <template v-if="nota.bisa_paraf">
            <p class="text-gray-800">Periksa isi surat. Setelah diparaf, surat langsung dikirim ke Kasi TUUD dan tidak bisa diubah lagi.</p>
            <button type="button" class="btn-ui btn-main" @click="bukaTte">Beri paraf</button>
            <button type="button" class="btn-ui btn-ghost" @click="bukaKembalikan">Kembalikan untuk diperbaiki</button>
          </template>
          <a :href="urlFile" target="_blank" rel="noopener" class="btn-ui btn-ghost">Buka file di tab baru</a>
          <template v-if="nota.bisa_ubah">
            <Link :href="route('admin.surat.unggahan.edit', { nota: nota.slug })" class="btn-ui btn-ghost">Ubah surat</Link>
            <button type="button" class="btn-ui btn-ghost text-red-600" @click="modalHapus = true">Hapus</button>
          </template>
        </div>
      </aside>
    </div>

    <dialog-modal :show="modalTte" max-width="md" @close="modalTte = false">
      <form class="p-6 md:p-8" @submit.prevent="kirimTte">
        <h2 class="dialog-title">Beri paraf</h2>
        <p class="mt-2 text-gray-700">Paraf {{ nota.kepala_unit }} untuk {{ surat.no_surat }}. Surat lalu dikirim ke Kasi TUUD.</p>
        <label for="tte-password" class="block mt-5 field-label">Password akun Anda</label>
        <input id="tte-password" type="password" autocomplete="current-password" :class="{ 'field mt-2': true, 'field-error': formTte.errors.password }" v-model="formTte.password" :disabled="formTte.processing">
        <p v-if="formTte.errors.password" class="mt-2 field-message" role="alert">{{ formTte.errors.password }}</p>
        <div class="flex justify-end gap-3 mt-6">
          <button type="button" class="btn-ui btn-ghost" :disabled="formTte.processing" @click="modalTte = false">Batal</button>
          <button type="submit" class="btn-ui btn-main" :disabled="formTte.processing || !formTte.password">{{ formTte.processing ? 'Memproses' : 'Beri paraf' }}</button>
        </div>
      </form>
    </dialog-modal>

    <dialog-modal :show="modalKembali" max-width="lg" @close="modalKembali = false">
      <form class="p-6 md:p-8" @submit.prevent="kirimKembali">
        <h2 class="dialog-title">Kembalikan untuk diperbaiki</h2>
        <label for="nd-catatan" class="block mt-5 field-label">Apa yang perlu diperbaiki?</label>
        <textarea id="nd-catatan" rows="4" maxlength="1000" :class="{ 'field mt-2': true, 'field-error': formKembali.errors.catatan }" v-model="formKembali.catatan" :disabled="formKembali.processing"></textarea>
        <p v-if="formKembali.errors.catatan" class="mt-2 field-message">{{ formKembali.errors.catatan }}</p>
        <div class="flex justify-end gap-3 mt-6">
          <button type="button" class="btn-ui btn-ghost" @click="modalKembali = false">Batal</button>
          <button type="submit" class="btn-ui btn-main" :disabled="formKembali.processing || !formKembali.catatan.trim()">Kembalikan</button>
        </div>
      </form>
    </dialog-modal>

    <dialog-modal :show="modalHapus" max-width="md" @close="modalHapus = false">
      <div class="p-6 md:p-8">
        <h2 class="dialog-title">Hapus surat ini?</h2>
        <p class="mt-2 text-gray-700">{{ surat.no_surat }} belum dikirim. Setelah dihapus, filenya ikut terhapus.</p>
        <div class="flex justify-end gap-3 mt-6">
          <button type="button" class="btn-ui btn-ghost" @click="modalHapus = false">Batal</button>
          <button type="button" class="btn-ui btn-danger" :disabled="formHapus.processing" @click="hapus">Hapus</button>
        </div>
      </div>
    </dialog-modal>
  </admin-layout>
</template>

<script>
  import { computed, ref } from 'vue';
  import { Head, Link, useForm } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import DialogModal from '@/Components/Modal/DialogModal.vue';
  import StatusNota from '@/Components/Surat/StatusNota.vue';
  import TelahDiteliti from '@/Components/Surat/TelahDiteliti.vue';

  export default {
    name: 'SuratUnggahanShow',
    components: { Head, Link, AdminLayout, Breadcrumb, DialogModal, StatusNota, TelahDiteliti },
    props: {
      breadcrumbs: { type: Array },
      jenis: { type: Object, default: () => ({}) },
      surat: { type: Object, required: true }
    },
    setup(props) {
      const nota = props.surat;
      const urlFile = `${window.baseUrl}/storage/${nota.file}`;
      const pdf = nota.file.toLowerCase().endsWith('.pdf');
      const perjalanan = computed(() => {
        const { tahap, lewat_waka: lewatWaka, selesai_di_waka: selesaiDiWaka, tanpa_distribusi: tanpaDistribusi, distribusi } = nota.posisi;
        const sudahTte = nota.status === 'diparaf';
        // Tahap 0 berarti dibatalkan: yang sudah pasti selesai hanya TTE
        const keadaan = (nomor) => {
          if (tahap === 0) return nomor <= 1 ? 'selesai' : 'nanti';
          return nomor < tahap ? 'selesai' : (nomor === tahap ? 'kini' : 'nanti');
        };
        const dikembalikan = nota.status === 'dikembalikan';
        return [
          { judul: 'Surat diunggah', ket: `${nota.pembuat}, ${nota.diunggah_pada}`, keadaan: dikembalikan ? 'kini' : 'selesai' },
          { judul: 'Paraf kepala unit', ket: sudahTte ? `${nota.kepala_unit}, ${nota.paraf_pada}` : nota.kepala_unit, keadaan: dikembalikan ? 'nanti' : keadaan(1) },
          { judul: 'Kasi TUUD', ket: tahap === 2 ? 'Menunggu diperiksa' : null, keadaan: keadaan(2) },
          lewatWaka !== false && { judul: 'Saran Waka', ket: tahap === 3 ? 'Menunggu saran' : null, keadaan: keadaan(3) },
          !selesaiDiWaka && { judul: 'Disposisi Karumkit', ket: tahap === 4 ? 'Menunggu disposisi' : null, keadaan: keadaan(4) },
          !tanpaDistribusi && { judul: 'Distribusi ke unit', ket: tahap === 5 ? 'Menunggu Kasi TUUD' : (distribusi || null), keadaan: keadaan(5) },
        ].filter(Boolean);
      });
      const modalTte = ref(false);
      const modalKembali = ref(false);
      const modalHapus = ref(false);
      const formTte = useForm({ password: '' });
      const formKembali = useForm({ catatan: '' });
      const formHapus = useForm({});
      const tujuan = (aksi) => route(`admin.surat.unggahan.${aksi}`, { nota: nota.slug });

      function bukaTte() {
        formTte.reset();
        formTte.clearErrors();
        modalTte.value = true;
      }
      function bukaKembalikan() {
        formKembali.clearErrors();
        modalKembali.value = true;
      }
      function kirimTte() {
        formTte.transform((data) => ({ ...data, versi: nota.versi })).post(tujuan('tte'), {
          preserveScroll: true,
          onSuccess: () => { modalTte.value = false },
          onFinish: () => formTte.reset('password'),
        });
      }
      function kirimKembali() {
        formKembali.post(tujuan('kembalikan'), { onSuccess: () => { modalKembali.value = false } });
      }
      function hapus() {
        formHapus.delete(tujuan('destroy'));
      }

      return { nota, urlFile, pdf, perjalanan, modalTte, modalKembali, modalHapus, formTte, formKembali, formHapus, bukaTte, bukaKembalikan, kirimTte, kirimKembali, hapus };
    }
  }
</script>

<style>
  .ug-lihat { height: 75vh; border: 0; }
  @media (min-width: 1280px) { .ug-lihat { height: calc(100vh - 140px); } }
  .nd-jejak { position: relative; display: flex; gap: .75rem; padding-bottom: 1rem; color: #5F737D; }
  .nd-jejak:last-child { padding-bottom: 0; }
  .nd-jejak:not(:last-child)::before { content: ''; position: absolute; left: .8125rem; top: 1.75rem; bottom: 0; width: 2px; background: #DCE4E7; }
  .nd-jejak-titik { position: relative; display: inline-flex; flex: none; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; font-size: .8125rem; font-weight: 700; background: #EEF3F4; color: #5F737D; }
  .nd-jejak-selesai, .nd-jejak-kini { color: #14252D; }
  .nd-jejak-selesai .nd-jejak-titik { background: #0F5672; color: #fff; }
  .nd-jejak-selesai:not(:last-child)::before { background: #0F5672; }
  .nd-jejak-kini .nd-jejak-titik { background: #F2C14B; color: #14252D; }
</style>
