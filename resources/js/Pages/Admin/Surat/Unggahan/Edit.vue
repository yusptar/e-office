<template>
  <Head title="Ubah Surat" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <h2 class="page-heading">Ubah {{ surat.no_surat }}</h2>
    </template>

    <surat-unggahan-form :daftar-unit="daftarUnit" :surat="surat" />
  </admin-layout>
</template>

<script>
  import { Head } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import SuratUnggahanForm from './Form.vue';

  export default {
    name: 'SuratUnggahanEdit',
    components: { Head, AdminLayout, Breadcrumb, SuratUnggahanForm },
    props: {
      breadcrumbs: { type: Array },
      daftarUnit: { type: Array, default: () => [] },
      surat: { type: Object, required: true }
    }
  }
</script>
