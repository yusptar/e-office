<template>
  <Head title="User" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>
    
    <template #page-title>
      <h2 class="page-heading">Edit User</h2>
    </template>

    <karyawan-form
      http-method="put"
      :action-uri="route('admin.data-master.karyawan.update', [karyawan.slug])"
      :karyawan="karyawan"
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
      },
      karyawan: {
        type: Object,
        default: () => null
      }
    }
  }
</script>