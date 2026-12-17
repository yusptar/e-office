<template>
  <div class="min-h-screen px-4 py-8 bg-gray-50 md:py-14">
    <main class="max-w-2xl mx-auto overflow-hidden surface">
      <img :src="baseUrl + '/img/logorst-panjang.png'" alt="Logo Kodam V/Brawijaya, Kesdam, BLU, dan RS Tk. II dr. Soepraoen" class="w-full max-w-md px-6 pt-8 mx-auto h-auto">

      <div class="px-6 pt-6 pb-8 text-center md:px-12">
        <h1 class="page-heading">Keterangan tanda tangan elektronik</h1>
        <p class="mt-2 text-gray-600">Surat berikut tercatat di E-Office RS Tk. II dr. Soepraoen.</p>
      </div>

      <dl class="px-6 border-t border-gray-200 divide-y divide-gray-200 md:px-12">
        <div class="py-4 md:flex">
          <dt class="flex-none w-44 text-gray-600">Nomor surat</dt>
          <dd class="font-semibold text-gray-900 break-words">{{ sertf.no_surat }}</dd>
        </div>
        <div class="py-4 md:flex">
          <dt class="flex-none w-44 text-gray-600">Perihal</dt>
          <dd class="font-semibold text-gray-900 break-words">{{ sertf.perihal_surat }}</dd>
        </div>
        <div class="py-4 md:flex">
          <dt class="flex-none w-44 text-gray-600">Catatan tambahan</dt>
          <dd class="font-semibold text-gray-900 break-words">{{ sertf.catatan_ka || '-' }}</dd>
        </div>
      </dl>

      <div class="px-6 py-8 text-center bg-green-50 border-t border-green-200 md:px-12">
        <p class="text-gray-700">Surat ini telah ditandatangani oleh</p>
        <p class="mt-1 text-lg font-bold text-gray-900">Kepala Rumah Sakit Tk. II dr. Soepraoen</p>
        <p class="mt-4 text-gray-700">
          Tanggal tanda tangan:
          <span v-if="sertf.updated_at === '0000-00-00 00:00:00'" class="font-semibold">masih dalam proses penandatanganan</span>
          <span v-else class="font-semibold">{{ formatDate(sertf.updated_at) }}</span>
        </p>
      </div>
    </main>
  </div>
</template>

<script>
import { ref, onMounted } from "vue";
import Breadcrumb from "@/Layouts/Breadcrumb.vue";
import { useForm } from "@inertiajs/inertia-vue3";

export default {
  name: 'AdminLayout',
  components: {
    Breadcrumb
  },
  computed: {
    baseUrl() {
      return window.baseUrl; 
    },
  },
  props: {
    httpMethod: {
      type: String,
      default: 'post',
      validator(value) {
        return ['get', 'post', 'put', 'patch', 'delete'].includes(value);
      },
    },
    actionUri: {
      type: String,
      default: '',
    },
    pengajuan: {
      type: Object,
      default: null,
    },
  },
  setup(props) {
    const sertf = useForm({
      no_surat: '',
      asal_surat: '',
      tujuan_surat: '',
      no_agenda: '',
      perihal_surat: '',
      sifat_surat: '',
      jenis_surat: '',
      kategori_surat: '',
      posisi_surat: '',
      file_surat: '',
      updated_at: '',
      catatan_ka: '',
    });

    onMounted(() => {
      if (props.pengajuan) {
        Object.assign(sertf, props.pengajuan);
      }
    });

    const formatDate = (dateString) => {
      if (!dateString) return '-';
      
      const date = new Date(dateString);
      const day = String(date.getDate()).padStart(2, '0');
      const month = String(date.getMonth() + 1).padStart(2, '0'); // Januari = 0
      const year = date.getFullYear();
      const hours = String(date.getHours()).padStart(2, '0');
      const minutes = String(date.getMinutes()).padStart(2, '0');

      return `${day}-${month}-${year} - ${hours}:${minutes}`;
    };

    return {
      sertf,
      formatDate,
    };
  }
};
</script>
