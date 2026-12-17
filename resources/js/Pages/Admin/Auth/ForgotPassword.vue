<template>
  <Head title="Lupa Password" />

  <AuthLayout>
    <template #title>
      <h1 class="page-heading">Lupa password</h1>
    </template>
    
    <div v-if="status" class="mb-6 px-4 py-3 rounded-lg border bg-green-50 border-green-200 text-green-800 font-medium">
      <span>{{ status }}</span>
    </div>

    <form @submit.prevent="submit()">
      <div class="flex flex-col space-y-5">
        <div class="flex flex-col space-y-2">
          <span class="field-label">Alamat Email <span class="text-red-500">*</span></span>
          <input type="text" :class="{ 'field': true, 'field-error': form.errors.email }" v-model="form.email" :disabled="form.processing">
          <span v-if="form.errors.email" class="field-message">{{ form.errors.email }}</span>
        </div>
        <div class="flex flex-col">
          <div class="flex flex-row items-center justify-end space-x-4">
            <Link :href="route('login')" class="font-medium text-sm text-blue-600 hover:underline">
                Ingat kata sandi?
            </Link>
          </div>
          <button type="submit" class="w-full mt-4 btn-ui btn-main" :disabled="form.processing">
            Kirim email reset password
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

  export default {
    name: 'ForgotPasswordForm',
    components: {
      AuthLayout,
      Link,
      Head,
    },
    props: {
      status: String
    },
    setup () {
      const form = useForm({
        email: '',
      })

      function submit() {
        form.post(route('password.email'), {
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
