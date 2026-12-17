<template>
  <Head title="Dashboard" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <div class="flex flex-col gap-4 mt-4 mb-6 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="page-heading">{{ salam }}, {{ $page.props.currentUser.nama_lengkap }}</h1>
        <p class="mt-1 text-gray-600">{{ hariIni }}</p>
      </div>
      <Link v-if="bolehAkses('module.surat.pengajuan.index')" :href="route('admin.surat.pengajuan.create')" class="self-start btn-ui btn-main sm:self-auto">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        Ajukan surat
      </Link>
    </div>

    <section class="overflow-hidden surface" aria-label="Alur surat">
      <div class="px-6 pt-6 pb-7 md:px-8">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
          <h2 class="text-lg font-bold text-gray-900">Alur surat</h2>
          <p class="text-gray-600">{{ formatMoney(surat.total) }} surat tercatat</p>
        </div>

        <div class="flex h-4 mt-5 overflow-hidden bg-gray-200 rounded-md" style="gap: 2px;" aria-hidden="true">
          <template v-for="tahap in alur" :key="tahap.label">
            <div v-if="tahap.jumlah > 0" :class="tahap.warna" :style="{ flexGrow: tahap.jumlah, flexBasis: 0, minWidth: '8px' }"></div>
          </template>
          <div v-if="lainnya > 0" :style="{ flexGrow: lainnya, flexBasis: 0 }"></div>
        </div>
      </div>

      <div class="grid border-t border-gray-200 divide-y divide-gray-200 md:grid-cols-3 md:divide-y-0 md:divide-x">
        <component
          :is="tahap.href ? 'Link' : 'div'"
          v-for="tahap in alur"
          :key="tahap.label"
          :href="tahap.href"
          :class="{ 'block px-6 py-6 md:px-8 transition-colors duration-150 focus:outline-none focus-visible:bg-blue-50': true, 'hover:bg-gray-50': tahap.href }">
          <span class="flex items-center gap-2.5 font-semibold text-gray-800">
            <span :class="['w-3 h-3 rounded-sm flex-none', tahap.warna]"></span>
            {{ tahap.label }}
          </span>
          <span class="block mt-3 text-5xl font-bold text-gray-900" style="letter-spacing: -0.03em; font-variant-numeric: tabular-nums;">{{ formatMoney(tahap.jumlah) }}</span>
          <span class="block mt-3 text-gray-600">{{ tahap.keterangan }}</span>
        </component>
      </div>
    </section>
  </admin-layout>
</template>

<script>
    import { computed } from "vue";
    import { Head, Link, usePage } from '@inertiajs/inertia-vue3';
    import AdminLayout from '@/Layouts/AdminLayout.vue';
    import Breadcrumb from '@/Layouts/Breadcrumb.vue';
    import { hasAccess } from '@/mixins';

    export default {
      name: 'DashboardIndex',
      components: {
        Head,
        Link,
        AdminLayout,
        Breadcrumb,
      },
      props: {
        breadcrumbs: {
          type: Array
        },
        surat: {
          type: Object,
          required: true
        }
      },
      setup(props) {
        const sekarang = new Date();
        const jam = sekarang.getHours();
        const salam = jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam';
        const hariIni = sekarang.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

        const bolehAkses = (akses) => hasAccess(akses, usePage().props.value.currentUser.jabatan.hak_akses);

        const alur = computed(() => [
          {
            label: 'Surat masuk',
            jumlah: props.surat.masuk,
            keterangan: 'Menunggu ditanggapi',
            warna: 'bg-yellow-400',
            href: bolehAkses('module.surat.masuk.index') ? route('admin.surat.masuk.index') : null,
          },
          {
            label: 'Dalam proses',
            jumlah: props.surat.proses,
            keterangan: 'Menunggu disposisi pimpinan',
            warna: 'bg-blue-500',
            href: bolehAkses('module.surat.masuk.index') ? route('admin.surat.masuk.index') : null,
          },
          {
            label: 'Selesai',
            jumlah: props.surat.selesai,
            keterangan: 'Sudah didisposisi',
            warna: 'bg-green-500',
            href: bolehAkses('module.surat.disposisi.index') ? route('admin.surat.disposisi.index') : null,
          },
        ]);

        const lainnya = computed(() => props.surat.total - props.surat.masuk - props.surat.proses - props.surat.selesai);

        return {
          salam,
          hariIni,
          bolehAkses,
          alur,
          lainnya,
        }
      }
    }
</script>
