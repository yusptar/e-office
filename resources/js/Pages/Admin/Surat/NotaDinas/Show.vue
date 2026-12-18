<template>
  <Head :title="`${jenis.nama} ${surat.no_surat}`" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <h2 class="page-heading">{{ jenis.nama }}</h2>
    </template>

    <div class="flex flex-col-reverse gap-6 xl:flex-row xl:items-start">
      <div class="w-full min-w-0 max-w-4xl nd-meja">
        <nota-dinas-kertas :surat="surat" :url-qr="nota.url_verifikasi" />
      </div>

      <aside class="w-full p-5 surface xl:w-80 xl:flex-none xl:sticky xl:top-6">
        <status-nota :status="nota.status" :jenis="jenis.kunci" />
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
          <p class="font-semibold">Penanda tangan belum diatur</p>
          <p class="mt-1">Minta admin menandai akun kepala unit di List Users. Setelah itu surat ini bisa dilanjutkan.</p>
        </div>

        <div v-if="nota.status === 'dikembalikan'" class="px-4 py-3 mt-4 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
          <p class="font-semibold">Catatan perbaikan</p>
          <p class="mt-1 whitespace-pre-line">{{ nota.catatan_kembali }}</p>
        </div>

        <div class="flex flex-col gap-3 mt-5">
          <template v-if="nota.bisa_tte">
            <p class="text-gray-800">Periksa isi surat. Setelah {{ suratB ? 'disetujui' : 'TTE' }}, surat langsung dikirim ke Kasi TUUD dan tidak bisa diubah lagi.</p>
            <button type="button" class="btn-ui btn-main" @click="bukaTte">{{ namaAksi }}</button>
            <button type="button" class="btn-ui btn-ghost" @click="bukaKembalikan">Kembalikan untuk diperbaiki</button>
          </template>
          <button v-if="nota.file" type="button" class="btn-ui btn-main" @click="lihatPdf = true">Lihat PDF</button>
          <a v-if="nota.url_verifikasi" :href="nota.url_verifikasi" target="_blank" rel="noopener" class="btn-ui btn-ghost">Halaman verifikasi</a>
          <template v-if="nota.bisa_ubah">
            <Link :href="route(`${jenis.rute}.edit`, { nota: nota.slug })" class="btn-ui btn-ghost">Ubah surat</Link>
            <button type="button" class="btn-ui btn-ghost text-red-600" @click="modalHapus = true">Hapus</button>
          </template>
        </div>
      </aside>
    </div>

    <file-preview :show="lihatPdf" :file="nota.file || ''" @close="lihatPdf = false" />

    <dialog-modal :show="modalTte" max-width="md" @close="modalTte = false">
      <form class="p-6 md:p-8" @submit.prevent="kirimTte">
        <h2 class="dialog-title">{{ namaAksi }}</h2>
        <p class="mt-2 text-gray-700">{{ surat.no_surat }} {{ suratB ? 'disetujui oleh' : 'atas nama' }} {{ nota.kepala_unit }}.<template v-if="suratB"> TTE Karumkit dibubuhkan di akhir alur.</template></p>
        <label for="tte-password" class="block mt-5 field-label">{{ nota.sertifikat ? 'Passphrase sertifikat elektronik BSrE' : 'Password akun Anda' }}</label>
        <input id="tte-password" type="password" :autocomplete="nota.sertifikat ? 'off' : 'current-password'" :class="{ 'field mt-2': true, 'field-error': formTte.errors.password }" v-model="formTte.password" :disabled="formTte.processing">
        <p v-if="formTte.errors.password" class="mt-2 field-message" role="alert">{{ formTte.errors.password }}</p>
        <div class="flex justify-end gap-3 mt-6">
          <button type="button" class="btn-ui btn-ghost" :disabled="formTte.processing" @click="modalTte = false">Batal</button>
          <button type="submit" class="btn-ui btn-main" :disabled="formTte.processing || !formTte.password">{{ formTte.processing ? 'Memproses' : namaAksi }}</button>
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
        <p class="mt-2 text-gray-700">{{ surat.no_surat }} belum dikirim. Setelah dihapus, isinya tidak bisa dibuka lagi.</p>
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
  import FilePreview from '@/Components/Modal/FilePreview.vue';
  import NotaDinasKertas from '@/Components/Surat/NotaDinasKertas.vue';
  import StatusNota from '@/Components/Surat/StatusNota.vue';
  import TelahDiteliti from '@/Components/Surat/TelahDiteliti.vue';

  export default {
    name: 'NotaDinasShow',
    components: { Head, Link, AdminLayout, Breadcrumb, DialogModal, FilePreview, NotaDinasKertas, StatusNota, TelahDiteliti },
    props: {
      breadcrumbs: { type: Array },
      jenis: { type: Object, required: true },
      surat: { type: Object, required: true },
      nota: { type: Object, required: true }
    },
    setup(props) {
      const suratB = props.jenis.kunci === 'surat_b';
      const namaAksi = suratB ? 'Setujui surat' : props.nota.sertifikat ? 'Tanda tangani' : 'Bubuhkan TTE';
      const perjalanan = computed(() => {
        const { tahap, lewat_waka: lewatWaka, selesai_di_waka: selesaiDiWaka, tanpa_distribusi: tanpaDistribusi, distribusi } = props.nota.posisi;
        const sudahTte = props.nota.status === 'ditandatangani';
        // Tahap 0 berarti dibatalkan: yang sudah pasti selesai hanya TTE
        const keadaan = (nomor) => {
          if (tahap === 0) return nomor <= 1 ? 'selesai' : 'nanti';
          return nomor < tahap ? 'selesai' : (nomor === tahap ? 'kini' : 'nanti');
        };
        const dikembalikan = props.nota.status === 'dikembalikan';
        return [
          { judul: 'Surat ditulis', ket: props.nota.pembuat, keadaan: dikembalikan ? 'kini' : 'selesai' },
          { judul: suratB ? 'Persetujuan kepala unit' : 'TTE kepala unit', ket: sudahTte ? `${props.nota.kepala_unit}, ${props.nota.ttd_pada}` : props.nota.kepala_unit, keadaan: dikembalikan ? 'nanti' : keadaan(1) },
          { judul: 'Kasi TUUD', ket: tahap === 2 ? 'Menunggu diperiksa' : null, keadaan: keadaan(2) },
          lewatWaka !== false && { judul: 'Saran Waka', ket: tahap === 3 ? 'Menunggu saran' : null, keadaan: keadaan(3) },
          !selesaiDiWaka && { judul: suratB ? 'TTE dan disposisi Karumkit' : 'Disposisi Karumkit', ket: tahap === 4 ? `Menunggu ${suratB ? 'TTE' : 'disposisi'}` : null, keadaan: keadaan(4) },
          !tanpaDistribusi && { judul: 'Distribusi ke unit', ket: tahap === 5 ? 'Menunggu Kasi TUUD' : (distribusi || null), keadaan: keadaan(5) },
        ].filter(Boolean);
      });
      const lihatPdf = ref(false);
      const modalTte = ref(false);
      const modalKembali = ref(false);
      const modalHapus = ref(false);
      const formTte = useForm({ password: '' });
      const formKembali = useForm({ catatan: '' });
      const formHapus = useForm({});
      const tujuan = (aksi) => route(`${props.jenis.rute}.${aksi}`, { nota: props.nota.slug });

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
        formTte.transform((data) => ({ ...data, versi: props.nota.versi })).post(tujuan('tte'), {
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

      return { perjalanan, suratB, namaAksi, lihatPdf, modalTte, modalKembali, modalHapus, formTte, formKembali, formHapus, bukaTte, bukaKembalikan, kirimTte, kirimKembali, hapus };
    }
  }
</script>

<style>
  .nd-jejak { position: relative; display: flex; gap: .75rem; padding-bottom: 1rem; color: #5F737D; }
  .nd-jejak:last-child { padding-bottom: 0; }
  .nd-jejak:not(:last-child)::before { content: ''; position: absolute; left: .8125rem; top: 1.75rem; bottom: 0; width: 2px; background: #DCE4E7; }
  .nd-jejak-titik { position: relative; display: inline-flex; flex: none; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; font-size: .8125rem; font-weight: 700; background: #EEF3F4; color: #5F737D; }
  .nd-jejak-selesai, .nd-jejak-kini { color: #14252D; }
  .nd-jejak-selesai .nd-jejak-titik { background: #0F5672; color: #fff; }
  .nd-jejak-selesai:not(:last-child)::before { background: #0F5672; }
  .nd-jejak-kini .nd-jejak-titik { background: #F2C14B; color: #14252D; }
</style>
