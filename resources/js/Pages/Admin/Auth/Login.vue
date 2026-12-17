<template>
  <Head title="Log in" />

  <AuthLayout>
    <template #title>
      <h1 class="page-heading">Masuk ke akun Anda</h1>
    </template>

    <form @submit.prevent="submit()">
      <div class="flex flex-col space-y-5">
        <div class="flex flex-col space-y-2">
          <label for="email" class="field-label">Username atau email <span class="text-red-500">*</span></label>
          <input id="email" type="text" autocomplete="username" autofocus :class="{ 'field': true, 'field-error': form.errors.email }" v-model="form.email" :disabled="form.processing">
          <span v-if="form.errors.email" class="field-message">{{ form.errors.email }}</span>
        </div>
        <div class="flex flex-col space-y-2">
          <span class="field-label">Password <span class="text-red-500">*</span></span>
          <input-password :class="{ 'field': true, 'field-error': form.errors.password }" v-model="form.password" :disabled="form.processing" />
          <span v-if="form.errors.password" class="field-message">{{ form.errors.password }}</span>
        </div>
        <div class="flex flex-col space-y-2">
          <label class="inline-flex items-center" for="remember">
            <input type="checkbox" id="remember" class="form-tick appearance-none h-5 w-5 border border-gray-400 rounded checked:bg-blue-600 checked:border-transparent focus:outline-none disabled:cursor-not-allowed disabled:bg-gray-100" v-model="form.remember" :disabled="form.processing">
            <span class="ml-2">Ingat saya</span>
          </label>
          <span v-if="form.errors.remember" class="field-message">{{ form.errors.remember }}</span>
        </div>
        <div class="flex flex-row items-center justify-end space-x-4">
          <!-- <Link :href="route('password.request')" class="underline text-sm text-black">
              Lupa kata sandi?
          </Link> -->
          <button type="submit" class="w-full btn-ui btn-main" :disabled="form.processing">
            Masuk
          </button>
        </div>
      </div>
    </form>
  </AuthLayout>
</template>

<script>
  import AuthLayout from '@/Layouts/AuthLayout.vue';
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
    setup () {
      const form = useForm({
        email: '',
        password: '',
        remember: false,
      })

      function submit() {
        form.transform((data) => ({
          ...data,
          remember: form.remember ? 'on' : ''
        }))
        .post(route('login'))
      }

      return {
        form,
        submit,
      }
    }
  }
</script>
