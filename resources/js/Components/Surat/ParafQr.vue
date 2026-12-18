<template>
  <div v-if="data" class="flex items-center flex-none gap-4">
    <template v-if="data.kode">
      <a :href="url" target="_blank" rel="noopener" class="relative flex-none block w-24 h-24" aria-label="Buka halaman verifikasi paraf">
        <qrcode-vue :value="url" :size="96" :margin="1" level="H" render-as="svg" />
        <img :src="`${baseUrl}/img/logo-qr-tte.jpg`" alt="" class="absolute" style="top: 35%; left: 38.75%; width: 22.5%; height: 30%; max-width: none;">
      </a>
      <div class="min-w-0">
        <p class="text-gray-600">Diparaf oleh</p>
        <p class="font-semibold text-gray-900">{{ data.nama }}</p>
        <p class="text-gray-800">{{ data.jabatan }}</p>
        <p v-if="data.pangkat" class="text-gray-800">{{ data.pangkat }}</p>
        <p class="text-gray-600">{{ waktu }}</p>
      </div>
    </template>
    <!-- Paraf lama, dibuat sebelum identitas pemaraf dicatat -->
    <img v-else :src="`${baseUrl}/img/paraf.png`" alt="Paraf" class="w-auto h-16">
  </div>
</template>

<script>
  import QrcodeVue from 'qrcode.vue';
  import { tanggalJam } from './disposisi';

  export default {
    name: 'ParafQr',
    components: { QrcodeVue },
    props: {
      surat: { type: Object, required: true },
      // Tampilkan paraf Waka, bukan paraf Karumkit
      waka: { type: Boolean, default: () => false }
    },
    computed: {
      data() {
        const s = this.surat;
        if (this.waka) return s.waka_kode ? { ...s.waka, kode: s.waka_kode } : null;
        return s.paraf == 1 ? { kode: s.paraf_kode, nama: s.paraf_nama, jabatan: s.paraf_jabatan, pangkat: s.paraf_pangkat, pada: s.paraf_pada } : null;
      },
      baseUrl() {
        return window.baseUrl;
      },
      url() {
        return route('paraf.verifikasi', { kode: this.data.kode });
      },
      waktu() {
        return tanggalJam(this.data.pada);
      }
    }
  }
</script>
