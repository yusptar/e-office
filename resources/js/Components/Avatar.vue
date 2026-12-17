<template>
  <span class="inline-flex flex-none items-center justify-center w-9 h-9 rounded-full bg-yellow-200 text-yellow-900 text-xs font-bold select-none" aria-hidden="true">{{ initials }}</span>
</template>

<script>
  export default {
    name: 'Avatar',
    props: {
      name: {
        type: String,
        default: () => ''
      }
    },
    computed: {
      initials() {
        // Gelar seperti "dr." atau "Sp.PD" dilewati
        const words = (this.name || '').split(/[\s,]+/).filter(word => word && !word.includes('.'));
        return words.slice(0, 2).map(word => word[0]).join('').toUpperCase() || '?';
      }
    }
  }
</script>
