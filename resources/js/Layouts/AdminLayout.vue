<template>
  <div class="min-h-screen bg-gray-50">
    <!-- BEGIN: Side Menu -->
    <aside class="fixed inset-y-0 left-0 z-30 flex-col hidden w-64 bg-dark-2 xl:flex">
      <Link :href="route('admin.dashboard.index')" class="flex items-center gap-3 px-5 pt-6 pb-5 text-white">
        <logo-image img-class="w-auto h-14 flex-none" />
        <span>
          <span class="block text-lg font-bold leading-6">E-Office</span>
          <span class="block text-xs leading-4 text-blue-200">RS Tk. II dr. Soepraoen</span>
        </span>
      </Link>
      <nav class="flex-1 px-3 py-3 overflow-y-auto" aria-label="Menu utama">
        <main-menu />
      </nav>
      <div class="p-3 border-t border-dark-1">
        <user-menu hide-namecard class="left-0 w-full mb-2 origin-bottom bottom-full">
          <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-dark-3">
            <avatar :name="$page.props.currentUser.nama_lengkap" />
            <div class="flex-1 min-w-0">
              <div class="font-semibold text-white truncate">{{ $page.props.currentUser.nama_lengkap }}</div>
              <div class="text-xs text-blue-200 truncate">{{ $page.props.currentUser.jabatan.nama_jabatan }}</div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" class="flex-none w-4 h-4 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 9l4-4 4 4M8 15l4 4 4-4"/></svg>
          </div>
        </user-menu>
      </div>
    </aside>
    <!-- END: Side Menu -->

    <!-- BEGIN: Mobile Menu -->
    <header class="sticky top-0 z-30 bg-dark-2 xl:hidden">
      <div class="flex items-center h-16 gap-3 px-4">
        <Link :href="route('admin.dashboard.index')" class="flex items-center gap-3 mr-auto text-white">
          <logo-image img-class="w-auto h-11 flex-none" />
          <span class="text-lg font-bold">E-Office</span>
        </Link>
        <user-menu class="right-0 w-64 mt-2 origin-top-right">
          <avatar :name="$page.props.currentUser.nama_lengkap" />
        </user-menu>
        <button type="button" class="flex items-center justify-center text-white rounded-lg w-11 h-11 hover:bg-dark-3" :aria-expanded="openMobileMenu" aria-label="Buka atau tutup menu" @click="openMobileMenu = !openMobileMenu">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path v-if="!openMobileMenu" d="M4 7h16M4 12h16M4 17h16"/>
            <path v-else d="M6 6l12 12M18 6L6 18"/>
          </svg>
        </button>
      </div>
      <transition-slide :show="openMobileMenu">
        <div class="px-3 py-3 overflow-y-auto border-t border-dark-1" style="max-height: calc(100vh - 64px);">
          <main-menu />
        </div>
      </transition-slide>
    </header>
    <!-- END: Mobile Menu -->

    <!-- BEGIN: Content -->
    <main class="min-w-0 px-4 pt-5 pb-12 xl:ml-64 md:px-8">
      <slot name="breadcrumbs">
        <breadcrumb />
      </slot>

      <div v-if="$page.props.flash.alertMessage" role="status" :class="['mt-5 px-4 py-3 rounded-lg border font-medium', alertClass[$page.props.flash.alertState] || alertClass.info]">
        {{ $page.props.flash.alertMessage }}
      </div>

      <div v-if="$slots['page-title']" class="flex items-center mt-4 mb-5">
        <slot name="page-title" />
      </div>

      <div :class="{ 'surface p-4 md:p-6': !plain }">
        <slot />
      </div>
    </main>
    <!-- END: Content -->
  </div>
</template>

<script>
  import { ref } from "vue";
  import { Link } from '@inertiajs/inertia-vue3';
  import UserMenu from '@/Layouts/UserMenu.vue';
  import MainMenu from '@/Layouts/MainMenuContainer.vue';
  import LogoImage from '@/Layouts/LogoImage.vue';
  import Breadcrumb from "@/Layouts/Breadcrumb.vue";
  import TransitionSlide from "@/Transitions/Slide.vue";
  import Avatar from "@/Components/Avatar.vue";

  export default {
    name: 'AdminLayout',
    components: {
      Link,
      UserMenu,
      MainMenu,
      LogoImage,
      TransitionSlide,
      Breadcrumb,
      Avatar
    },
    props: {
      // true = isi halaman tidak dibungkus bidang putih
      plain: {
        type: Boolean,
        default: () => false
      }
    },
    setup() {
      const openMobileMenu = ref(false);

      const alertClass = {
        success: 'bg-green-50 border-green-200 text-green-800',
        error: 'bg-red-50 border-red-200 text-red-800',
        warning: 'bg-yellow-50 border-yellow-200 text-yellow-800',
        info: 'bg-blue-50 border-blue-200 text-blue-800',
      };

      return {
        openMobileMenu,
        alertClass,
      }
    }
  }
</script>
