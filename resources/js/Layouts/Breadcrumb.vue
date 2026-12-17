<template>
  <nav class="flex flex-wrap items-center text-sm text-gray-600" aria-label="Lokasi halaman">
    <Link :href="route('admin.dashboard.index')" class="text-blue-600 hover:text-blue-800" aria-label="Dashboard">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/></svg>
    </Link>
    <template v-for="(breadcrumb, idx) in breadcrumbs" :key="idx">
      <svg xmlns="http://www.w3.org/2000/svg" class="flex-none w-4 h-4 mx-1.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
      <Link v-if="idx < (breadcrumbs.length - 1)" :href="breadcrumb.route" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">{{ breadcrumb.text }}</Link>
      <Link v-else :href="breadcrumb.route" aria-current="page">{{ breadcrumb.text }}</Link>
    </template>
  </nav>
</template>

<script>
  import { Link } from '@inertiajs/inertia-vue3';

  export default {
    name: 'Breadcrumbs',
    components: {
      Link
    },
    props: {
      breadcrumbs: {
        type: Array,
        default: () => []
      }
    }
  }
</script>