<template>
  <form class="p-6 md:p-8" @submit.prevent="kirim">
    <h2 class="dialog-title">{{ data && data.sudah_dikirim ? 'Ubah distribusi surat' : 'Distribusikan surat' }}</h2>
    <p class="mt-1 text-gray-700">{{ surat.no_surat }}, {{ (surat.perihal_surat || '').replace(/\*/g, '') }}</p>

    <dl class="grid mt-5 gap-x-6 gap-y-2" style="grid-template-columns: max-content minmax(0, 1fr);">
      <dt class="text-gray-600">Diteruskan kepada</dt>
      <dd class="font-medium text-gray-900">{{ surat.asal_surat || '-' }}</dd>
      <dt class="text-gray-600">Tindakan</dt>
      <dd class="font-medium text-gray-900">{{ surat.rencana_aksi || '-' }}</dd>
      <dt class="text-gray-600">Disposisi Karumkit</dt>
      <dd class="font-medium text-gray-900 whitespace-pre-line">{{ surat.catatan_ka || '-' }}</dd>
    </dl>

    <p v-if="gagal" class="mt-6 field-message" role="alert">{{ gagal }}</p>
    <p v-else-if="!data" class="mt-6 text-gray-600">Menyiapkan daftar unit</p>

    <template v-else>
      <div v-if="data.tanpa_unit.length" class="px-4 py-3 mt-5 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
        <p class="font-semibold">Belum ada unitnya, pilih manual bila perlu</p>
        <p class="mt-1">{{ data.tanpa_unit.join(', ') }}</p>
      </div>

      <div v-for="b in BAGIAN" :key="b.kunci" class="mt-6">
        <p class="field-label">{{ b.judul }} <span v-if="b.kunci === 'tujuan'" class="text-red-500">*</span></p>
        <ul v-if="form[b.kunci].length" class="flex flex-wrap gap-2 mt-2">
          <li v-for="unit in form[b.kunci]" :key="unit" class="flex items-center pl-3 pr-1 border border-gray-300 rounded-lg bg-gray-50" style="min-height: 2.25rem;">
            <span>{{ unit }}</span>
            <span v-if="data.dibaca.includes(unit)" class="px-2 text-green-700">Sudah dibaca</span>
            <button v-else type="button" class="inline-flex items-center justify-center w-8 h-8 text-gray-600 hover:text-red-600" :aria-label="`Hapus ${unit}`" :disabled="form.processing" @click="form[b.kunci] = form[b.kunci].filter((u) => u !== unit)">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
          </li>
        </ul>
        <select :aria-label="`Tambah ${b.judul}`" class="mt-2 field" :disabled="form.processing" @change="tambah(b.kunci, $event)">
          <option value="">Tambah unit</option>
          <option v-for="unit in sisaUnit" :key="unit" :value="unit">{{ unit }}</option>
        </select>
        <p v-if="pesan(b.kunci)" class="mt-1 field-message">{{ pesan(b.kunci) }}</p>
      </div>
    </template>

    <div class="flex justify-end gap-3 mt-8">
      <button type="button" class="btn-ui btn-ghost" :disabled="form.processing" @click="$emit('batal')">Batal</button>
      <button type="submit" class="btn-ui btn-main" :disabled="form.processing || !data">{{ jumlah ? `Kirim ke ${jumlah} unit` : 'Kirim' }}</button>
    </div>
  </form>
</template>

<script>
  import { computed, onMounted, ref } from 'vue';
  import { useForm } from '@inertiajs/inertia-vue3';

  const BAGIAN = [{ kunci: 'tujuan', judul: 'Unit tujuan' }, { kunci: 'tembusan', judul: 'Tembusan' }];

  export default {
    name: 'DistribusiForm',
    emits: ['selesai', 'batal'],
    props: {
      surat: { type: Object, required: true }
    },
    setup(props, { emit }) {
      const data = ref(null);
      const gagal = ref('');
      const form = useForm({ tujuan: [], tembusan: [] });
      const sisaUnit = computed(() => data.value.daftar_unit.filter((u) => !form.tujuan.includes(u) && !form.tembusan.includes(u)));
      const jumlah = computed(() => form.tujuan.length + form.tembusan.length);

      onMounted(async () => {
        try {
          const jawaban = await window.axios.get(route('admin.surat.masuk.distribusi', { pengajuan: props.surat.slug }));
          form.tujuan = jawaban.data.tujuan;
          form.tembusan = jawaban.data.tembusan;
          data.value = jawaban.data;
        } catch (e) {
          gagal.value = e.response && e.response.status === 403
            ? 'Distribusi dilakukan dari akun TUUD.'
            : 'Daftar unit belum bisa dimuat. Tutup lalu coba lagi.';
        }
      });

      function tambah(kunci, event) {
        if (event.target.value) form[kunci] = [...form[kunci], event.target.value];
        event.target.value = '';
      }
      function pesan(kunci) {
        const k = Object.keys(form.errors).find((n) => n === kunci || n.startsWith(`${kunci}.`));
        return k ? form.errors[k] : null;
      }
      function kirim() {
        form.put(route('admin.surat.masuk.distribusi.simpan', { pengajuan: props.surat.slug }), {
          preserveScroll: true,
          onSuccess: () => emit('selesai'),
        });
      }

      return { BAGIAN, data, gagal, form, sisaUnit, jumlah, tambah, pesan, kirim };
    }
  }
</script>
