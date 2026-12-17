<template>
  <Head title="Reset Password" />

  <AuthLayout>
    <template #title>
      <h1 class="page-heading">Buat password baru</h1>
    </template>

    <form @submit.prevent="submit()">
      <div class="flex flex-col space-y-5">
        <div class="flex flex-col space-y-2">
          <span class="field-label">Alamat Email <span class="text-red-500">*</span></span>
          <input type="text" :class="{ 'field': true, 'field-error': form.errors.email }" v-model="form.email" :disabled="form.processing">
          <span v-if="form.errors.email" class="field-message">{{ form.errors.email }}</span>
        </div>
        <div class="flex flex-col space-y-2">
          <span class="field-label">Password <span class="text-red-500">*</span></span>
          <input-password :class="{ 'field': true, 'field-error': form.errors.password }" v-model="form.password" :disabled="form.processing" />
          <span v-if="form.errors.password" class="field-message">{{ form.errors.password }}</span>
        </div>
        <div class="flex flex-col space-y-2">
          <span class="field-label">Konfirmasi Password <span class="text-red-500">*</span></span>
          <input-password :class="{ 'field': true, 'field-error': form.errors.password_confirmation }" v-model="form.password_confirmation" :disabled="form.processing" />
          <span v-if="form.errors.password_confirmation" class="field-message">{{ form.errors.password_confirmation }}</span>
        </div>
        <div class="flex flex-col">
          <button type="submit" class="w-full btn-ui btn-main" :disabled="form.processing">
            RESET PASSWORD
          </button>
        </div>
      </div>
    </form>
  </AuthLayout>
</template>

<script>
  import AuthLayout from '@/Layouts/AuthLayout.vue';
  import { Inertia } from '@inertiajs/inertia';
  import { Head, Link, useForm } from '@inertiajs/inertia-vue3';
  import InputPassword from '@/Components/Input/Password.vue';

  export default {
    name: 'LoginForm',
    components: {
      AuthLayout,
      Head,
      Link,
      InputPassword,
    },
    props: {
      email: String,
      token: String
    },
    setup (props) {
      const form = useForm({
        token: props.token,
        email: props.email,
        password: '',
        password_confirmation: '',
      })

      function submit() {
        form
        .post(route('password.update'), {
          onFinish: () => {
            form.reset()
            setTimeout(() => {
              Inertia.visit('/')
            }, 3000)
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
