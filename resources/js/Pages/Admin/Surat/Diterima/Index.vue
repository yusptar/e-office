<template>
  <Head title="Surat Diterima" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <div>
        <h2 class="page-heading">Surat Diterima</h2>
        <p class="mt-1 text-gray-600">{{ unit.length ? `Surat untuk ${unit.join(', ')}. Yang belum dibaca tampil paling atas.` : 'Akun ini belum punya unit. Minta admin mengisinya di List Users.' }}</p>
      </div>
    </template>

    <datatables
      ref="datatables"
      :route-uri="route('admin.surat.diterima.table')"
      v-model:columns="columns"
      table-class="data-table"
      thead-class=""
      search-class="field"
      loader-type="bar"
      loading-bar-class="bg-blue-500"
      disable-skeleton-loader
      disable-rows-per-page
      reload-button-class="btn-ui btn-ghost btn-icon"
      search-label="Cari nomor atau perihal">
      <template #label.no-record>
        <div class="py-10 text-gray-600">Belum ada surat yang didistribusikan ke unit Anda.</div>
      </template>
      <template #label.no-result>
        <div class="py-10 text-gray-600">Tidak ada surat yang cocok dengan pencarian.</div>
      </template>
      <template #icon.search>
        <svg class="w-4 h-4 absolute left-3 top-3.5 pointer-events-none text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
      </template>
      <template #label.reload-button>
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.5 4.5L20 16M20 20v-4h-4"/></svg>
      </template>
      <template #table.cell.content.status="{ row }">
        <span v-if="row.dibaca_pada" class="badge badge-green">Sudah dibaca</span>
        <span v-else class="badge badge-gold">Baru</span>
        <p v-if="row.jenis === 'tembusan'" class="mt-1 text-gray-600">Tembusan</p>
      </template>
      <template #table.cell.content.action="{ row }">
        <button type="button" :class="['btn-ui btn-sm', row.dibaca_pada ? 'btn-ghost' : 'btn-main']" @click="buka(row)">Buka</button>
      </template>
    </datatables>

    <file-preview :show="!!dibuka" :file="dibuka ? dibuka.surat.file_surat || '' : ''" @close="dibuka = null">
      <ringkasan-disposisi :surat="dibuka.surat" />
      <template v-if="dibuka" #footer>
        <cetak-surat :surat="dibuka.surat" />
      </template>
    </file-preview>
  </admin-layout>
</template>

<script>
  import { ref } from 'vue';
  import { Head } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import Datatables from '@/Components/Datatable/Datatables.vue';
  import CetakSurat from '@/Components/Surat/CetakSurat.vue';
  import FilePreview from '@/Components/Modal/FilePreview.vue';
  import RingkasanDisposisi from '@/Components/Surat/RingkasanDisposisi.vue';
  import { tanggalJam } from '@/Components/Surat/disposisi';

  const kolom = (uniqid, label, field, kelas = '') => ({
    uniqid, label, field, sortable: false, align: 'left',
    classes: `px-3 py-3 text-left ${kelas}`.trim(),
    headerClass: 'text-left px-3 py-3',
  });

  export default {
    name: 'SuratDiterimaIndex',
    components: { Head, AdminLayout, Breadcrumb, CetakSurat, Datatables, FilePreview, RingkasanDisposisi },
    props: {
      breadcrumbs: { type: Array },
      unit: { type: Array, default: () => [] }
    },
    setup() {
      const datatables = ref(null);
      const dibuka = ref(null);
      const columns = ref([
        kolom('noSurat', 'Nomor Surat', (row) => row.surat.no_surat),
        kolom('perihal', 'Perihal', (row) => (row.surat.perihal_surat || '').replace(/\*/g, ''), 'col-wide'),
        kolom('tindakan', 'Tindakan', (row) => row.surat.rencana_aksi || '-'),
        kolom('status', 'Status', (row) => row.jenis),
        kolom('dikirim', 'Diterima', (row) => tanggalJam(row.created_at)),
        kolom('ruangan', 'Untuk unit', 'ruangan'),
        { ...kolom('action', 'Aksi', 'id', 'col-action'), headerClass: 'text-left px-3 py-3 col-action' },
      ]);

      // Membuka surat berarti sudah dibaca, TUUD melihatnya di Semua Surat
      async function buka(row) {
        dibuka.value = row;
        if (row.dibaca_pada) return;
        try {
          const { data } = await window.axios.post(route('admin.surat.diterima.baca', { distribusi: row.id }));
          row.dibaca_pada = data.dibaca_pada;
          datatables.value.getData();
        } catch (e) {
          // Surat tetap bisa dibaca, statusnya dicoba lagi saat dibuka berikutnya
        }
      }

      return { columns, datatables, dibuka, buka };
    }
  }
</script>
