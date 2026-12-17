<template>
  <div class="min-h-screen bg-white lg:grid" style="grid-template-columns: minmax(0, 1.35fr) minmax(440px, 1fr);">
    <!-- Foto gedung RS -->
    <div class="relative h-48 overflow-hidden bg-blue-800 lg:h-auto">
      <img :src="baseUrl + '/img/gedung-rs.jpg'" alt="Halaman depan RS Tk. II dr. Soepraoen" class="absolute inset-0 object-cover w-full h-full" style="object-position: 72% 75%;">
      <div class="absolute inset-0" style="background: linear-gradient(180deg, rgba(8,44,60,.88) 0%, rgba(8,44,60,.45) 45%, rgba(8,44,60,.05) 75%);"></div>
      <div class="relative px-6 pt-8 text-white lg:px-14 lg:pt-16">
        <p class="text-4xl font-extrabold lg:text-6xl" style="letter-spacing: -0.03em;">E-Office</p>
        <p class="max-w-md mt-2 text-base leading-6 lg:mt-4 lg:text-xl lg:leading-8">Persuratan dan disposisi Rumah Sakit Tk.&nbsp;II dr.&nbsp;Soepraoen</p>
      </div>
    </div>

    <!-- Formulir -->
    <div class="flex flex-col px-6 py-10 sm:px-12 lg:min-h-screen lg:px-16">
      <div class="w-full max-w-sm m-auto">
        <Link href="/" class="inline-block mb-8">
          <logo-image img-class="w-auto h-24" />
        </Link>
        <div v-if="$slots.title" class="mb-6 text-gray-900">
          <slot name="title" />
        </div>
        <slot />
      </div>
      <p class="w-full max-w-sm pt-10 mx-auto text-xs text-gray-600">
        &copy; {{ new Date().getFullYear() }} Rumkit Tk. II dr. Soepraoen
      </p>
    </div>
  </div>
</template>

<script>
  import { Link } from '@inertiajs/inertia-vue3';
  import LogoImage from '@/Layouts/LogoImage.vue';

  export default {
    name: 'AuthLayout',
    components: {
      Link,
      LogoImage
    },
    computed: {
      baseUrl() {
        return window.baseUrl;
      }
    }
  }
</script>
