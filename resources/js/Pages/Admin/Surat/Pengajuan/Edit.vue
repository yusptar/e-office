<template>
    <Head title="Pengajuan Surat" />
  
    <admin-layout>
      <template #breadcrumbs>
        <Breadcrumb :breadcrumbs="breadcrumbs" />
      </template>
      
      <template #page-title>
        <h2 class="page-heading">Edit Surat</h2>
      </template>
  
      <pengajuan-form
        http-method="put"
        :action-uri="route('admin.surat.pengajuan.update', [pengajuan.slug])"
        :pengajuan="pengajuan"
        :user-access="userAccess"
        :daftar-unit="daftarUnit"
       />
  
    </admin-layout>
  </template>
  
  <script>
    import { Head, useForm } from '@inertiajs/inertia-vue3';
    import AdminLayout from '@/Layouts/AdminLayout.vue';
    import Breadcrumb from '@/Layouts/Breadcrumb.vue';
    import PengajuanForm from '@/Pages/Admin/Surat/Pengajuan/Form.vue';
  
    export default {
      name: 'MasterPengajuanCreate',
      components: {
        Head,
        AdminLayout,
        Breadcrumb,
        PengajuanForm,
      },
      props: {
        breadcrumbs: {
          type: Array
        },
        daftarUnit: {
          type: Array,
          default: () => []
        },
        userAccess: {
          type: Array,
          default: () => []
        },
        pengajuan: {
          type: Object,
          default: () => null
        }
      }
    }
  </script>