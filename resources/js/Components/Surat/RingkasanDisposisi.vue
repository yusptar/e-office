<template>
  <div class="flex-none px-6 py-5 bg-white border border-gray-200 rounded-lg">
    <dl class="grid gap-x-6 gap-y-2" style="grid-template-columns: max-content minmax(0, 1fr);">
      <dt class="text-gray-600">Nomor surat</dt>
      <dd class="font-medium text-gray-900">{{ surat.no_surat }}</dd>
      <dt class="text-gray-600">Tanggal surat</dt>
      <dd class="font-medium text-gray-900">{{ tanggalPanjang(surat.tanggal_surat) }}</dd>
      <dt class="text-gray-600">Perihal</dt>
      <dd class="font-medium text-gray-900">{{ (surat.perihal_surat || '-').replace(/\*/g, '') }}</dd>
      <template v-if="surat.status == 2">
        <dt class="text-gray-600">Diteruskan kepada</dt>
        <dd class="font-medium text-gray-900">{{ surat.asal_surat || '-' }}</dd>
        <dt class="text-gray-600">Tindakan</dt>
        <dd class="font-medium text-gray-900">{{ surat.rencana_aksi || '-' }}</dd>
      </template>
    </dl>
    <telah-diteliti v-if="surat.diteliti" class="max-w-md mt-5" :paraf="surat.diteliti" />
    <div v-if="surat.waka || surat.status == 2" class="grid gap-6 pt-5 mt-5 border-t border-gray-200 md:grid-cols-2">
      <section v-if="surat.waka">
        <h4 class="font-bold text-gray-900">Saran Waka</h4>
        <p class="mt-1 mb-3 text-gray-900 whitespace-pre-line">{{ surat.waka.saran || 'Tidak ada catatan.' }}</p>
        <paraf-qr waka :surat="surat" />
        <p v-if="!surat.waka_kode" class="text-gray-600">Disimpan tanpa paraf</p>
      </section>
      <section>
        <h4 class="font-bold text-gray-900">{{ surat.posisi_surat === 'Waka' ? 'Disposisi Waka' : 'Disposisi Karumkit' }}</h4>
        <template v-if="surat.status == 2">
          <p class="mt-1 mb-3 text-gray-900 whitespace-pre-line">{{ surat.catatan_ka || 'Tidak ada catatan.' }}</p>
          <paraf-qr :surat="surat" />
          <p v-if="surat.paraf != 1" class="text-gray-600">Disimpan tanpa paraf</p>
        </template>
        <p v-else class="mt-1 text-gray-600">Menunggu disposisi</p>
      </section>
    </div>
    <div v-if="surat.distribusi && surat.distribusi.length" class="pt-5 mt-5 border-t border-gray-200">
      <h4 class="font-bold text-gray-900">Distribusi</h4>
      <ul class="flex flex-wrap gap-2 mt-2">
        <li v-for="d in surat.distribusi" :key="d.id" class="px-3 py-1.5 border border-gray-200 rounded-lg">
          <span class="font-medium text-gray-900">{{ d.ruangan }}</span><span v-if="d.jenis === 'tembusan'" class="text-gray-600"> (tembusan)</span>
          <span :class="['block', d.dibaca_pada ? 'text-green-700' : 'text-gray-600']">{{ d.dibaca_pada ? `Dibaca ${d.dibaca_oleh}, ${tanggalJam(d.dibaca_pada)}` : 'Belum dibaca' }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script>
  import TelahDiteliti from '@/Components/Surat/TelahDiteliti.vue';
  import ParafQr from './ParafQr.vue';
  import { tanggalJam, tanggalPanjang } from './disposisi';

  export default {
    name: 'RingkasanDisposisi',
    components: { TelahDiteliti, ParafQr },
    props: {
      surat: { type: Object, required: true }
    },
    methods: { tanggalJam, tanggalPanjang }
  }
</script>
