<template>
  <span v-if="status === 'diparaf'" class="badge badge-green">Sudah diparaf</span>
  <span v-else-if="status === 'ditandatangani'" class="badge badge-green">{{ jenis === 'surat_b' ? 'Disetujui' : 'Sudah TTE' }}</span>
  <span v-else-if="status === 'dikembalikan'" class="badge badge-red">Perlu diperbaiki</span>
  <span v-else class="badge badge-gold">{{ jenis === 'unggahan' ? 'Menunggu paraf' : (jenis === 'surat_b' ? 'Menunggu persetujuan' : 'Menunggu TTE') }}</span>
</template>

<script>
  export default {
    name: 'StatusNota',
    props: {
      status: { type: String, required: true },
      jenis: { type: String, default: 'nota_dinas' }
    }
  }
</script>
