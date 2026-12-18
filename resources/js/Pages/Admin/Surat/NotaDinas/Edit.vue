<template>
  <Head :title="judul" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <h2 class="page-heading">{{ judul }}</h2>
    </template>

    <nota-dinas-form :unit="unit" :daftar-unit="daftarUnit" :nota="nota" :jenis="jenis.kunci" />
  </admin-layout>
</template>

<script>
  import { Head } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import NotaDinasForm from '@/Pages/Admin/Surat/NotaDinas/Form.vue';

  export default {
    name: 'NotaDinasEdit',
    components: { Head, AdminLayout, Breadcrumb, NotaDinasForm },
    props: {
      breadcrumbs: { type: Array },
      daftarUnit: { type: Array, default: () => [] },
      jenis: { type: Object, required: true },
      unit: { type: Object, required: true },
      nota: { type: Object, required: true }
    },
    computed: {
      judul() {
        return `Ubah ${this.jenis.nama}`;
      }
    }
  }
</script>
