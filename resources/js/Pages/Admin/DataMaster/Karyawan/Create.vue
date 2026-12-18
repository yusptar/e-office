<template>
  <Head title="User" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>
    
    <template #page-title>
      <h2 class="page-heading">Create User</h2>
    </template>

    <karyawan-form
      http-method="post"
      :action-uri="route('admin.data-master.karyawan.store')"
      :jabatan="jabatan"
      :daftar-unit="daftarUnit"
     />

  </admin-layout>
</template>

<script>
  import { Head, useForm } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import KaryawanForm from '@/Pages/Admin/DataMaster/Karyawan/Form.vue';

  export default {
    name: 'MasterKaryawanCreate',
    components: {
      Head,
      AdminLayout,
      Breadcrumb,
      KaryawanForm,
    },
    props: {
      breadcrumbs: {
        type: Array
      },
      daftarUnit: {
        type: Array,
        default: () => []
      },
      jabatan: {
        type: Array,
        default: () => []
      }
    }
  }
</script>