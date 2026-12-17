<template>
  <button v-if="hasAccess(menu.access, $page.props.currentUser.jabatan.hak_akses)" type="button" :class="{ 'side-link': true, 'side-link-open': menu.active }" :aria-expanded="openMenu" @click="openMenu = !openMenu">
      <slot :name="'icon-menu-' + menu.uniqid">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
          <path d="M9.669.864 8 0 6.331.864l-1.858.282-.842 1.68-1.337 1.32L2.6 6l-.306 1.854 1.337 1.32.842 1.68 1.858.282L8 12l1.669-.864 1.858-.282.842-1.68 1.337-1.32L13.4 6l.306-1.854-1.337-1.32-.842-1.68L9.669.864zm1.196 1.193.684 1.365 1.086 1.072L12.387 6l.248 1.506-1.086 1.072-.684 1.365-1.51.229L8 10.874l-1.355-.702-1.51-.229-.684-1.365-1.086-1.072L3.614 6l-.25-1.506 1.087-1.072.684-1.365 1.51-.229L8 1.126l1.356.702 1.509.229z"/>
          <path d="M4 11.794V16l4-1 4 1v-4.206l-2.018.306L8 13.126 6.018 12.1 4 11.794z"/>
        </svg>
      </slot>
      <span class="flex-1 text-left">{{ menu.text }}</span>
      <svg xmlns="http://www.w3.org/2000/svg" :class="{ 'transform transition-transform duration-200': true, 'rotate-180': openMenu }" style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
  </button>
  <TransitionSlide :show="openMenu">
    <ul class="pl-3 mb-2 ml-5 border-l border-dark-5">
        <li v-for="submenu in menu.children" :key="submenu.uniqid">
            <Link v-if="hasAccess(submenu.access, $page.props.currentUser.jabatan.hak_akses)" :href="submenu.route === '#' ? '#' : route(submenu.route)" :class="{ 'side-link': true, 'side-link-active': submenu.active }" :aria-current="submenu.active ? 'page' : null">
                {{ submenu.text }}
            </Link>
        </li>
    </ul>
  </TransitionSlide>
</template>

<script>
  import { ref, onMounted } from "vue";
  import { usePage, Link } from '@inertiajs/inertia-vue3';
  import TransitionSlide from "@/Transitions/Slide.vue";

  export default {
    name: 'SubMenu',
    components: {
      Link,
      TransitionSlide
    },
    props: {
      menu: {
        type: Object,
      }
    },
    setup(props) {
      let openMenu = ref(false)

      onMounted(() => { openMenu.value = props.menu.open })

      return {
        openMenu,
      }
    }
  }
</script>