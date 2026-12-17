<template>
  <Head title="Pengajuan Surat" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <h2 class="page-heading">Pengajuan Surat</h2>
    </template>

    <div v-if="status" class="mb-6 px-4 py-3 rounded-lg border bg-green-50 border-green-200 text-green-800 font-medium">
      <span>Pengajuan Surat berhasil disimpan.</span>
    </div>
    
    <form @submit.prevent="submit()">
      <div class="flex flex-col space-y-5">

        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">No Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.no_surat }" v-model="form.no_surat" :disabled="form.processing">
            <span v-if="form.errors.no_surat" class="field-message">{{ form.errors.no_surat }}</span>
          </div>
        </div>

        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Asal Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.asal_surat }" v-model="form.asal_surat" :disabled="form.processing">
            <span v-if="form.errors.asal_surat" class="field-message">{{ form.errors.asal_surat }}</span>
          </div>
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Tujuan Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.tujuan_surat }" v-model="form.tujuan_surat" :disabled="form.processing">
            <span v-if="form.errors.tujuan_surat" class="field-message">{{ form.errors.tujuan_surat }}</span>
          </div>
        </div>

        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">No Agenda <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.no_agenda }" v-model="form.no_agenda" :disabled="form.processing">
            <span v-if="form.errors.no_agenda" class="field-message">{{ form.errors.no_agenda }}</span>
          </div>
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Perihal Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.perihal_surat }" v-model="form.perihal_surat" :disabled="form.processing">
            <span v-if="form.errors.perihal_surat" class="field-message">{{ form.errors.perihal_surat }}</span>
          </div>
        </div>

        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Sifat Surat <span class="text-red-500">*</span></span>
            <select v-model="form.sifat_surat" :class="{ 'field': true, 'field-error': form.errors.sifat_surat }" :disabled="form.processing">
              <option value="" disabled>Pilih Sifat Surat</option>
              <option value="biasa">Biasa</option>
              <option value="penting">Penting</option>
              <option value="rahasia">Rahasia</option>
            </select>
            <span v-if="form.errors.sifat_surat" class="field-message">{{ form.errors.sifat_surat }}</span>
          </div>
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Jenis Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.jenis_surat }" v-model="form.jenis_surat" :disabled="form.processing">
            <span v-if="form.errors.jenis_surat" class="field-message">{{ form.errors.jenis_surat }}</span>
          </div>
        </div>

        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Kategori Surat <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.kategori_surat }" v-model="form.kategori_surat" :disabled="form.processing">
            <span v-if="form.errors.kategori_surat" class="field-message">{{ form.errors.kategori_surat }}</span>
          </div>
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Posisi Disposisi <span class="text-red-500">*</span></span>
            <input type="text" :class="{ 'field': true, 'field-error': form.errors.posisi_surat }" v-model="form.posisi_surat" :disabled="form.processing">
            <span v-if="form.errors.posisi_surat" class="field-message">{{ form.errors.posisi_surat }}</span>
          </div>
        </div>

        <div class="flex flex-col space-y-5">
          <div class="flex flex-col space-y-2">
            <span class="field-label">Upload File Surat (PDF) <span class="text-red-500">*</span></span>
            <input type="file" accept="application/pdf" :class="{ 'field field-file': true, 'field-error': form.errors.file_surat }" @change="onFileChange($event)" :disabled="form.processing">
            <progress v-if="form.progress" :value="form.progress.percentage" max="100">
              {{ form.progress.percentage }}%
            </progress>
            <span v-if="form.errors.file_surat" class="field-message">{{ form.errors.file_surat }}</span>
          </div>
        </div>

        <div class="flex flex-row justify-end gap-3 pt-2">
          <button type="button" class="btn-ui btn-ghost" @click.prevent="form.reset();form.clearErrors()" :disabled="form.processing">
            Ulang
          </button>
          <button type="submit" class="btn-ui btn-main" :disabled="form.processing">
            Simpan
          </button>
        </div>
      </div>
    </form>
  </admin-layout>
</template>

<script>
  import { ref, onMounted } from 'vue';
  import { Head, useForm } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';

  export default {
    name: 'SuratMasuk',
    components: {
      Head,
      AdminLayout,
      Breadcrumb,
    },
    props: {
      breadcrumbs: {
        type: Array
      }
    },
    setup () {

      const status = ref(false);

      const form = useForm({
        no_surat: '',
        asal_surat: '',
        tujuan_surat: '',
        no_agenda: '',
        perihal_surat: '',
        sifat_surat: '',
        jenis_surat: '',
        kategori_surat: '',
        posisi_surat: '',
        file_surat: '',
      });

      function submit() {
        form.transform((data) => ({
          ...data,
          _method: 'post',
        })).post(route('admin.pengajuan.store'), {
          onSuccess: () => (status.value = true),
        });
      }

      function onFileChange(evt) {
        let files = evt.target.files || evt.dataTransfer.files;
        if (!files.length)
          return;
        form.file_surat = files[0];
      }

      return {
        status,
        form,
        submit,
        onFileChange,
      };
    }
  };
</script>
