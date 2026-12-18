<template>
  <Head title="Verifikasi Surat" />

  <div class="min-h-screen px-4 py-8 bg-gray-50 md:py-14">
    <main class="max-w-2xl mx-auto overflow-hidden surface">
      <img :src="baseUrl + '/img/logorst-panjang.png'" alt="Logo RS Tk. II dr. Soepraoen" class="w-full h-auto max-w-md px-6 pt-8 mx-auto">

      <template v-if="surat">
        <div class="px-6 pt-6 pb-8 text-center md:px-12">
          <h1 class="page-heading">{{ surat.dibatalkan ? 'Surat ini sudah dibatalkan' : 'Surat ini tercatat di E-Office' }}</h1>
          <p class="mt-2 text-gray-600">Cocokkan data berikut dengan surat yang Anda pegang.</p>
        </div>
        <dl class="px-6 border-t border-gray-200 divide-y divide-gray-200 md:px-12">
          <div v-for="baris in rincian" :key="baris[0]" class="py-4 md:flex">
            <dt class="flex-none text-gray-600 w-44">{{ baris[0] }}</dt>
            <dd class="font-semibold text-gray-900 break-words">{{ baris[1] }}</dd>
          </div>
        </dl>
        <div :class="['px-6 py-8 text-center border-t md:px-12', surat.dibatalkan ? 'bg-red-50 border-red-200' : 'bg-green-50 border-green-200']">
          <p class="text-gray-700">{{ surat.aksi || 'Ditandatangani secara elektronik oleh' }}</p>
          <p class="mt-1 text-lg font-bold text-gray-900">{{ surat.ttd_nama }}</p>
          <p class="text-gray-800">{{ surat.ttd_jabatan }}</p>
          <p class="mt-3 text-gray-700">{{ surat.ttd_pada }}</p>
          <p class="max-w-md mx-auto mt-3 text-gray-600">{{ surat.keterangan }}</p>
        </div>
      </template>

      <div v-else class="px-6 pt-6 pb-10 text-center md:px-12">
        <h1 class="page-heading">Surat tidak ditemukan</h1>
        <p class="mt-2 text-gray-700">Kode QR ini tidak cocok dengan surat mana pun di E-Office RS Tk. II dr. Soepraoen. Hubungi unit pengirim untuk memastikan keasliannya.</p>
      </div>
    </main>
  </div>
</template>

<script>
  import { Head } from '@inertiajs/inertia-vue3';

  export default {
    name: 'NotaDinasVerifikasi',
    components: { Head },
    props: {
      surat: { type: Object, default: () => null }
    },
    computed: {
      baseUrl() {
        return window.baseUrl;
      },
      rincian() {
        return [
          ['Nomor surat', this.surat.no_surat],
          ['Tanggal surat', this.surat.tanggal],
          ['Unit', this.surat.nama_unit],
          ['Perihal', this.surat.perihal],
        ];
      }
    }
  }
</script>
