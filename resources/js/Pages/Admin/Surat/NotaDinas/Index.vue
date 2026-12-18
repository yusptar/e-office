<template>
  <Head :title="jenis.nama" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <div class="flex flex-wrap items-center justify-between w-full gap-4">
        <div>
          <h2 class="page-heading">{{ jenis.nama }}</h2>
          <p v-if="kepalaUnit" class="mt-1 text-gray-600">Surat unit Anda yang menunggu {{ aksi }} tampil paling atas.</p>
        </div>
        <Link v-if="hasAccess('module.surat.pengajuan.create', $page.props.currentUser.jabatan.hak_akses)" :href="`${route('admin.surat.pengajuan.create')}?jenis=${jenis.kunci}`" class="btn-ui btn-main">{{ unggahan ? 'Unggah surat' : `Tulis ${jenis.nama}` }}</Link>
      </div>
    </template>

    <datatables
      :route-uri="route(`${jenis.rute}.table`)"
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
        <div class="py-10 text-gray-600">Belum ada {{ jenis.nama }}.</div>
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
      <template #table.cell.content.noSurat="{ row }">
        {{ row.no_surat }}
        <p v-if="row.jenis_surat" class="mt-1 text-gray-600">{{ row.jenis_surat }}</p>
      </template>
      <template #table.cell.content.status="{ row }">
        <status-nota :status="row.status" :jenis="jenis.kunci" />
        <p class="mt-1 text-gray-600">{{ row.posisi }}</p>
      </template>
      <template #table.cell.content.action="{ row }">
        <Link :href="route(`${jenis.rute}.show`, { nota: row.slug })" :class="['btn-ui btn-sm', row.bisa_tte ? 'btn-main' : 'btn-ghost']">{{ row.bisa_tte ? (suratB ? 'Periksa' : `Periksa dan ${aksi}`) : 'Buka' }}</Link>
      </template>
    </datatables>
  </admin-layout>
</template>

<script>
  import { ref } from 'vue';
  import { Head, Link } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import Datatables from '@/Components/Datatable/Datatables.vue';
  import StatusNota from '@/Components/Surat/StatusNota.vue';

  const kolom = (uniqid, label, field, kelas = '') => ({
    uniqid, label, field, sortable: false, align: 'left',
    classes: `px-3 py-3 text-left ${kelas}`.trim(),
    headerClass: 'text-left px-3 py-3',
  });

  export default {
    name: 'NotaDinasIndex',
    components: { Head, Link, AdminLayout, Breadcrumb, Datatables, StatusNota },
    props: {
      breadcrumbs: { type: Array },
      jenis: { type: Object, required: true },
      kepalaUnit: { type: Boolean, default: () => false }
    },
    computed: {
      suratB() {
        return this.jenis.kunci === 'surat_b';
      },
      unggahan() {
        return this.jenis.kunci === 'unggahan';
      },
      aksi() {
        return this.unggahan ? 'paraf' : (this.suratB ? 'persetujuan' : 'TTE');
      }
    },
    setup() {
      const columns = ref([
        kolom('noSurat', 'Nomor Surat', 'no_surat', 'whitespace-nowrap'),
        kolom('perihal', 'Perihal', (row) => row.perihal.replace(/\*/g, ''), 'col-wide'),
        kolom('status', 'Status', 'status'),
        kolom('tanggal', 'Tanggal', 'tanggal', 'whitespace-nowrap'),
        kolom('pembuat', 'Dibuat oleh', 'pembuat'),
        { ...kolom('action', 'Aksi', 'slug', 'col-action'), headerClass: 'text-left px-3 py-3 col-action' },
      ]);

      return { columns };
    }
  }
</script>
