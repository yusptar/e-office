<template>
  <teleport to="body">
    <transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150"
      leave-to-class="opacity-0">
      <div v-if="show" class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-blue-900 bg-opacity-60" @click.self="$emit('close')">
        <div class="flex flex-col w-full max-w-6xl overflow-hidden bg-white rounded-xl shadow-2xl" style="height: 88vh;" role="dialog" aria-modal="true" aria-label="Pratinjau surat">
          <div class="flex items-center justify-between gap-4 pl-6 pr-3 py-3 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Pratinjau surat</h3>
            <button type="button" class="icon-btn text-gray-600" aria-label="Tutup pratinjau" @click="$emit('close')">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
          </div>
          <div class="flex flex-col flex-1 min-h-0 gap-4 p-4 overflow-auto bg-gray-100">
            <slot />
            <embed v-if="isPdf" :src="url" type="application/pdf" class="flex-1 w-full bg-white border border-gray-300 rounded-lg" style="min-height: 420px;" />
            <iframe v-else :src="`https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(url)}`" class="flex-1 w-full bg-white border border-gray-300 rounded-lg" style="min-height: 420px;" frameborder="0"></iframe>
          </div>
          <div v-if="$slots.footer" class="flex justify-end gap-3 px-6 py-4 border-t border-gray-200">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script>
  export default {
    name: 'FilePreview',
    emits: ['close'],
    props: {
      show: {
        type: Boolean,
        default: () => false
      },
      file: {
        type: String,
        default: () => ''
      }
    },
    computed: {
      isPdf() {
        return (this.file || '').toLowerCase().endsWith('.pdf');
      },
      url() {
        return `${window.baseUrl}/storage/${this.file}`;
      }
    }
  }
</script>
