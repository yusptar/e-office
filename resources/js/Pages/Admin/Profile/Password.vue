<template>
  <Head title="Ubah Password" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <template #page-title>
      <h2 class="page-heading">Ubah Password</h2>
    </template>
    
    <form @submit.prevent="submit()">
      <div class="flex flex-col space-y-5">
        <div class="flex md:space-x-8">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Password Saat Ini <span class="text-red-500">*</span></span>
            <input-password :class="{ 'field': true, 'field-error': form.errors.password_saat_ini }" v-model="form.password_saat_ini" :disabled="form.processing" />
            <span v-if="form.errors.password_saat_ini" class="field-message">{{ form.errors.password_saat_ini }}</span>
          </div>
        </div>

        <div class="flex md:space-x-8">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Password Baru <span class="text-red-500">*</span></span>
            <input-password :class="{ 'field': true, 'field-error': form.errors.password }" v-model="form.password" :disabled="form.processing" />
            <span v-if="form.errors.password" class="field-message">{{ form.errors.password }}</span>
          </div>
        </div>

        <div class="flex md:space-x-8">
          <div class="flex-1 flex flex-col space-y-2">
            <span class="field-label">Konfirmasi Password Baru <span class="text-red-500">*</span></span>
            <input-password :class="{ 'field': true, 'field-error': form.errors.password_confirmation }" v-model="form.password_confirmation" :disabled="form.processing" />
            <span v-if="form.errors.password_confirmation" class="field-message">{{ form.errors.password_confirmation }}</span>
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
  import { Head, useForm } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import InputPassword from '@/Components/Input/Password.vue';

  export default {
    name: 'UbahPassword',
    components: {
      Head,
      AdminLayout,
      Breadcrumb,
      InputPassword,
    },
    props: {
      breadcrumbs: {
        type: Array
      }
    },
    setup () {

      const form = useForm({
        password_saat_ini: '',
        password: '',
        password_confirmation: '',
      })

      function submit() {
        form.transform((data) => ({
          ...data,
          _method: 'put',
        })).post(route('admin.profile.password-update'), {
          errorBag: 'updatePassword',
          preserveScroll: true,
          onSuccess: () => form.reset(),
          onError: () => {
            if (form.errors.password) {
              form.reset('password', 'password_confirmation')
            }

            if (form.errors.password_saat_ini) {
              form.reset('password_saat_ini')
            }
          }
        })
      }

      return {
        form,
        submit,
      }
    }
  }
</script>