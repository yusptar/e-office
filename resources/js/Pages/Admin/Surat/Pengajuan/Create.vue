<template>
  <Head title="Ajukan Surat Baru" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <div>
        <h2 class="page-heading">Pengajuan Surat Baru</h2>
        <p v-if="!pilihan" class="mt-1 text-gray-600">Pilih jenis surat untuk mulai menulis.</p>
      </div>
    </template>

    <!-- Pilih jenis surat -->
    <div v-if="!pilihan" class="grid gap-5 max-w-7xl md:grid-cols-2 xl:grid-cols-3">
      <button v-for="jenis in daftarJenis" :key="jenis.kunci" type="button" class="jenis-surat" @click="pilih(jenis)">
        <span class="jenis-meja" aria-hidden="true">
          <svg v-if="jenis.kunci === 'surat_b'" viewBox="0 0 150 130" class="jenis-kertas">
            <rect width="150" height="200" fill="#fff"/>
            <g fill="#364750"><rect x="14" y="14" width="54" height="3"/><rect x="20" y="20" width="42" height="3"/><rect x="14" y="27" width="54" height="1"/><rect x="104" y="20" width="32" height="3"/></g>
            <g fill="#AFBEC5"><rect x="14" y="38" width="14" height="3"/><rect x="32" y="38" width="30" height="3"/><rect x="14" y="45" width="16" height="3"/><rect x="32" y="45" width="16" height="3"/><rect x="14" y="52" width="14" height="3"/></g>
            <rect x="30" y="49" width="46" height="9" rx="2" fill="#D6E8EF"/><rect x="33" y="52" width="36" height="3" fill="#0E5674"/>
            <g fill="#AFBEC5"><rect x="96" y="64" width="20" height="3"/><rect x="96" y="71" width="40" height="3"/><rect x="14" y="86" width="4" height="3"/><rect x="24" y="86" width="110" height="3"/><rect x="24" y="94" width="104" height="3"/><rect x="24" y="102" width="110" height="3"/><rect x="14" y="114" width="4" height="3"/><rect x="24" y="114" width="110" height="3"/><rect x="14" y="121" width="90" height="3"/></g>
          </svg>
          <svg v-else-if="jenis.kunci === 'template'" viewBox="0 0 150 130" class="jenis-kertas">
            <rect width="150" height="200" fill="#fff"/>
            <g fill="#364750"><rect x="14" y="14" width="46" height="3"/><rect x="20" y="20" width="34" height="3"/><rect x="14" y="27" width="46" height="1"/><rect x="56" y="38" width="38" height="3.500"/></g>
            <g fill="#AFBEC5"><rect x="14" y="52" width="18" height="3"/><rect x="42" y="52" width="66" height="3"/><rect x="14" y="60" width="12" height="3"/><rect x="42" y="60" width="50" height="3"/><rect x="14" y="68" width="16" height="3"/></g>
            <rect x="40" y="65" width="84" height="9" rx="2" fill="#D6E8EF"/><rect x="43" y="68" width="52" height="3" fill="#0E5674"/>
            <g fill="#AFBEC5"><rect x="14" y="84" width="4" height="3"/><rect x="24" y="84" width="110" height="3"/><rect x="14" y="91" width="120" height="3"/><rect x="14" y="98" width="84" height="3"/><rect x="14" y="110" width="4" height="3"/><rect x="24" y="110" width="104" height="3"/><rect x="14" y="117" width="120" height="3"/></g>
          </svg>
          <svg v-else viewBox="0 0 150 130" class="jenis-kertas">
            <rect width="150" height="200" fill="#fff"/>
            <rect x="14" y="14" width="122" height="102" rx="6" fill="#F4F7F8" stroke="#8FA0A9" stroke-dasharray="5 4"/>
            <g fill="none" stroke="#0E5674" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="M75 78V44M61 57l14-14 14 14"/><path d="M52 78v10h46V78"/></g>
          </svg>
        </span>
        <span class="block p-6">
          <span class="block text-xl font-bold text-gray-900">{{ jenis.nama }}</span>
          <span class="block mt-1.5 leading-6 text-gray-600">{{ jenis.keterangan }}</span>
          <span class="mt-5 btn-ui btn-main">{{ jenis.tombol }}</span>
        </span>
      </button>
    </div>

    <!-- Isi surat -->
    <template v-else>
      <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3 mb-5 surface">
        <span class="text-gray-600">Jenis surat</span>
        <span class="text-base font-bold text-gray-900">{{ pilihan.nama }}</span>
        <button type="button" class="ml-auto btn-ui btn-ghost btn-sm" @click="pilihan = null">Ganti jenis surat</button>
      </div>

      <nota-dinas-form v-if="pilihan.kunci !== 'unggah'" :key="pilihan.kunci" :jenis="pilihan.kunci === 'surat_b' ? 'surat_b' : 'nota_dinas'" :unit="pilihan.kunci === 'surat_b' ? unitSuratB : unit" :daftar-unit="daftarUnit" />
      <surat-unggahan-form v-else :daftar-unit="daftarUnit" />
    </template>
  </admin-layout>
</template>

<script>
  import { ref } from 'vue';
  import { Head } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import SuratUnggahanForm from '@/Pages/Admin/Surat/Unggahan/Form.vue';
  import NotaDinasForm from '@/Pages/Admin/Surat/NotaDinas/Form.vue';

  export default {
    name: 'MasterSuratMasukCreate',
    components: {
      Head,
      AdminLayout,
      Breadcrumb,
      SuratUnggahanForm,
      NotaDinasForm,
    },
    props: {
      breadcrumbs: {
        type: Array
      },
      unit: {
        type: Object,
        default: () => ({ ruangan: '', tanggal: '', nomor_berikutnya: 1, kepala: null })
      },
      unitSuratB: {
        type: Object,
        default: () => ({ ruangan: '', tanggal: '', nomor_berikutnya: null, kepala: null, karumkit: {} })
      },
      daftarUnit: {
        type: Array,
        default: () => []
      },
      userAccess: {
        type: Array,
        default: () => []
      }
    },
    setup() {
      const daftarJenis = [
        {
          kunci: 'template',
          jenis: 'Nota Dinas',
          nama: 'Nota Dinas',
          keterangan: 'Ketik isinya saja. Kop, nomor, dan format surat sudah disiapkan, lalu kepala unit membubuhkan TTE.',
          tombol: 'Tulis nota dinas',
        },
        {
          kunci: 'surat_b',
          jenis: 'Surat Keluar Instansi',
          nama: 'Surat B / Surat Keluar Instansi',
          keterangan: 'Surat atas nama Karumkit. Disetujui kepala unit, lalu ditandatangani Karumkit setelah melewati Kasi TUUD dan Waka.',
          tombol: 'Tulis Surat B',
        },
        {
          kunci: 'unggah',
          jenis: 'Surat Perintah',
          nama: 'Sprin dan Surat Lainnya',
          keterangan: 'Untuk Sprin atau surat lain yang sudah jadi. Unggah file PDF atau Word, lalu kepala unit memberi paraf.',
          tombol: 'Unggah surat',
        },
      ];
      // Datang dari tombol Tulis di halaman jenis surat, misalnya ?jenis=surat_b
      const diminta = { nota_dinas: 'template', surat_b: 'surat_b', unggahan: 'unggah' }[new URLSearchParams(window.location.search).get('jenis')];
      const pilihan = ref(daftarJenis.find((j) => j.kunci === diminta) || null);

      function pilih(jenis) {
        pilihan.value = jenis;
        window.scrollTo(0, 0);
      }

      return { daftarJenis, pilihan, pilih };
    }
  }
</script>
