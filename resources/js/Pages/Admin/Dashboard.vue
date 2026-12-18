<template>
  <Head title="Dashboard" />

  <admin-layout plain>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>

    <!-- Meja kerja: yang menunggu akun ini -->
    <section class="db-meja" aria-labelledby="db-salam">
      <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
        <div>
          <p class="text-blue-200">{{ hariIni }}</p>
          <h1 id="db-salam" class="mt-1 text-2xl font-bold text-white md:text-3xl">{{ salam }}, {{ namaDepan }}</h1>
          <p class="mt-2 text-blue-100">
            <template v-if="totalTindakan">Ada <strong class="text-yellow-300">{{ totalTindakan }} surat</strong> yang menunggu Anda.</template>
            <template v-else>Tidak ada surat yang menunggu Anda saat ini.</template>
          </p>
        </div>
        <Link v-if="tautan.ajukan" :href="tautan.ajukan" class="self-start db-ajukan md:self-auto">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
          Ajukan surat
        </Link>
      </div>

      <div v-if="tindakan.length" class="grid gap-4 mt-7 md:grid-cols-2 xl:grid-cols-3">
        <Link v-for="k in tindakan" :key="k.judul" :href="k.href" class="min-w-0 db-kartu group">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-bold text-gray-900">{{ k.judul }}</p>
              <p class="text-gray-600">{{ k.keterangan }}</p>
            </div>
            <span class="db-angka">{{ k.jumlah }}</span>
          </div>
          <ul class="mt-4 space-y-2.5 border-t border-gray-100 pt-3.5">
            <li v-for="(s, i) in k.daftar" :key="i" class="min-w-0">
              <p class="font-semibold text-gray-800 truncate">{{ s.no_surat || 'Tanpa nomor' }}</p>
              <p class="text-gray-600 truncate">{{ s.perihal || '-' }}</p>
            </li>
          </ul>
          <span class="inline-flex items-center gap-1.5 mt-4 font-semibold text-blue-600 group-hover:text-blue-800">
            {{ k.jumlah > k.daftar.length ? `Lihat semua ${k.jumlah}` : 'Buka' }}
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </span>
        </Link>
      </div>
      <div v-else class="flex items-center gap-3 px-5 py-4 mt-7 rounded-xl bg-white/10 text-blue-50">
        <svg xmlns="http://www.w3.org/2000/svg" class="flex-none w-6 h-6 text-green-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.8"/></svg>
        Semua surat sudah ditangani. Surat baru akan muncul di sini.
      </div>
    </section>

    <!-- Alur surat per tahap -->
    <section class="p-6 mt-6 surface md:p-8" aria-labelledby="db-alur">
      <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 id="db-alur" class="text-lg font-bold text-gray-900">Posisi surat saat ini</h2>
        <p class="text-gray-600">{{ angka(total) }} surat tercatat</p>
      </div>
      <ol class="db-alur">
        <li v-for="t in tahapan" :key="t.kunci" :class="['db-tahap', `db-tahap-${t.warna}`, { 'db-tahap-kosong': !alur[t.kunci] }]">
          <span class="db-titik" aria-hidden="true"></span>
          <span class="font-semibold text-gray-600 db-label">{{ t.label }}</span>
          <span class="font-bold text-gray-900 db-nilai db-besar">{{ angka(alur[t.kunci]) }}</span>
          <span class="text-gray-600 db-ket">{{ t.keterangan }}</span>
        </li>
      </ol>
    </section>

    <div class="grid gap-6 mt-6 xl:grid-cols-5">
      <!-- Surat terbaru -->
      <section class="min-w-0 surface xl:col-span-3" aria-labelledby="db-terbaru">
        <div class="flex items-center justify-between gap-4 px-6 pt-6 pb-4 md:px-8">
          <h2 id="db-terbaru" class="text-lg font-bold text-gray-900">Surat terbaru</h2>
          <Link v-if="tautan.semua" :href="tautan.semua" class="font-semibold text-blue-600 hover:text-blue-800">Semua surat</Link>
        </div>
        <ul v-if="terbaru.length" class="divide-y divide-gray-100">
          <li v-for="s in terbaru" :key="s.id" class="flex items-start gap-4 px-6 py-4 md:px-8">
            <span class="db-tanggal" aria-hidden="true">
              <span class="text-lg font-bold leading-none text-gray-900">{{ tgl(s.pada, 'D') }}</span>
              <span class="mt-0.5 text-xs font-semibold text-gray-600">{{ tgl(s.pada, 'MMM') }}</span>
            </span>
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-gray-900 truncate">{{ s.perihal || '-' }}</p>
              <p class="text-gray-600 truncate">{{ [s.no_surat, s.jenis, s.unit].filter(Boolean).join(', ') }}</p>
            </div>
            <span :class="['badge flex-none whitespace-nowrap', `badge-${s.tahap.warna}`]">{{ s.tahap.label }}</span>
          </li>
        </ul>
        <p v-else class="px-6 pb-8 text-gray-600 md:px-8">Belum ada surat.</p>
      </section>

      <div class="min-w-0 space-y-6 xl:col-span-2">
        <!-- Tren -->
        <section class="p-6 surface md:p-8" aria-labelledby="db-tren">
          <div class="flex items-baseline justify-between gap-4">
            <h2 id="db-tren" class="text-lg font-bold text-gray-900">Surat per bulan</h2>
            <p class="text-gray-600">6 bulan terakhir</p>
          </div>
          <div class="flex items-end gap-3 mt-6 h-36" role="img" :aria-label="tren.map((b) => `${b.label} ${b.jumlah} surat`).join(', ')">
            <div v-for="(b, i) in tren" :key="b.label" class="flex flex-col items-center justify-end flex-1 h-full">
              <span class="mb-1 text-sm font-semibold text-gray-800 db-nilai">{{ b.jumlah }}</span>
              <span :class="['w-full rounded-t-md', i === tren.length - 1 ? 'bg-blue-600' : 'bg-blue-200']" :style="{ height: `${Math.max(b.jumlah / puncakTren * 100, b.jumlah ? 6 : 2)}%` }"></span>
            </div>
          </div>
          <div class="flex gap-3 pt-2 mt-0 border-t border-gray-200">
            <span v-for="b in tren" :key="b.label" class="flex-1 text-sm text-center text-gray-600">{{ b.label }}</span>
          </div>
        </section>

        <!-- Jenis surat -->
        <section class="p-6 surface md:p-8" aria-labelledby="db-jenis">
          <div class="flex items-baseline justify-between gap-4">
            <h2 id="db-jenis" class="text-lg font-bold text-gray-900">Jenis surat</h2>
            <p class="text-gray-600">Tahun {{ tahun }}</p>
          </div>
          <ul v-if="jenis.length" class="mt-5 space-y-4">
            <li v-for="j in jenis" :key="j.nama">
              <div class="flex justify-between gap-3">
                <span class="font-medium text-gray-800 truncate">{{ j.nama }}</span>
                <span class="font-semibold text-gray-900 db-nilai">{{ angka(j.jumlah) }}</span>
              </div>
              <div class="h-2 mt-1.5 overflow-hidden bg-gray-100 rounded-full">
                <div class="h-full bg-yellow-400 rounded-full" :style="{ width: `${j.jumlah / puncakJenis * 100}%` }"></div>
              </div>
            </li>
          </ul>
          <p v-else class="mt-4 text-gray-600">Belum ada surat tahun ini.</p>
        </section>
      </div>
    </div>
  </admin-layout>
</template>

<script>
  import { computed } from 'vue';
  import { Head, Link, usePage } from '@inertiajs/inertia-vue3';
  import dayjs from 'dayjs';
  import 'dayjs/locale/id';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';

  export default {
    name: 'DashboardIndex',
    components: { Head, Link, AdminLayout, Breadcrumb },
    props: {
      breadcrumbs: { type: Array },
      tindakan: { type: Array, default: () => [] },
      alur: { type: Object, required: true },
      total: { type: Number, default: 0 },
      terbaru: { type: Array, default: () => [] },
      tren: { type: Array, default: () => [] },
      jenis: { type: Array, default: () => [] },
      tautan: { type: Object, default: () => ({}) }
    },
    setup(props) {
      const sekarang = new Date();
      const jam = sekarang.getHours();
      const salam = jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam';
      const hariIni = sekarang.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      const nama = usePage().props.value.currentUser.nama_lengkap || '';
      // Gelar di depan nama (dr., Hj.) tetap disertakan
      const namaDepan = nama.split(',')[0];

      const tahapan = [
        { kunci: 'kasi', label: 'Kasi TUUD', keterangan: 'Menunggu ditanggapi', warna: 'gold' },
        { kunci: 'waka', label: 'Waka', keterangan: 'Menunggu saran', warna: 'blue' },
        { kunci: 'karumkit', label: 'Karumkit', keterangan: 'Menunggu disposisi', warna: 'blue' },
        { kunci: 'distribusi', label: 'Distribusi', keterangan: 'Menunggu dikirim ke unit', warna: 'gold' },
        { kunci: 'selesai', label: 'Selesai', keterangan: 'Sudah sampai tujuan', warna: 'green' },
      ];

      const totalTindakan = computed(() => props.tindakan.reduce((n, k) => n + k.jumlah, 0));
      const puncakTren = computed(() => Math.max(1, ...props.tren.map((b) => b.jumlah)));
      const puncakJenis = computed(() => Math.max(1, ...props.jenis.map((j) => j.jumlah)));
      const angka = (n) => new Intl.NumberFormat('id-ID').format(n || 0);
      const tgl = (pada, pola) => (pada ? dayjs(pada).locale('id').format(pola) : '');

      return { salam, hariIni, namaDepan, tahapan, totalTindakan, puncakTren, puncakJenis, angka, tgl, tahun: sekarang.getFullYear() };
    }
  }
</script>

<style>
  .db-meja { position: relative; overflow: hidden; padding: 1.75rem; border-radius: 1rem; background: #0A384C; }
  @media (min-width: 768px) { .db-meja { padding: 2.25rem 2.5rem; } }
  /* Garis tipis seperti kertas berkop di pojok kanan */
  .db-meja::after { content: ''; position: absolute; right: -4rem; top: -4rem; width: 16rem; height: 16rem; border-radius: 9999px; border: 2.5rem solid rgba(233, 192, 70, .08); pointer-events: none; }
  .db-ajukan { display: inline-flex; align-items: center; gap: .5rem; padding: .625rem 1.1rem; border-radius: .625rem; font-weight: 700; color: #3C2B04; background: #E9C046; }
  .db-ajukan:hover { background: #F3D983; }
  .db-ajukan:focus-visible, .db-kartu:focus-visible { outline: 3px solid #E9C046; outline-offset: 2px; }
  .db-kartu { position: relative; z-index: 1; display: flex; flex-direction: column; padding: 1.25rem; border-radius: .875rem; background: #fff; transition: transform .15s ease, box-shadow .15s ease; }
  .db-kartu:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(8, 44, 60, .35); }
  .db-angka { flex: none; min-width: 2.75rem; padding: .25rem .6rem; border-radius: .625rem; text-align: center; font-size: 1.5rem; font-weight: 800; line-height: 1.2; color: #3C2B04; background: #FAEDC4; font-variant-numeric: tabular-nums; }
  .db-nilai { font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }

  .db-alur { display: grid; gap: 1.1rem; margin-top: 1.5rem; }
  @media (min-width: 768px) { .db-alur { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0; } }
  .db-tahap { position: relative; display: grid; grid-template-columns: 1rem minmax(0, 1fr) auto; grid-template-areas: 'titik label nilai' 'titik ket nilai'; column-gap: .875rem; align-items: center; }
  .db-titik { grid-area: titik; align-self: start; margin-top: .25rem; }
  .db-label { grid-area: label; }
  .db-ket { grid-area: ket; }
  .db-besar { grid-area: nilai; font-size: 1.875rem; line-height: 1; }
  @media (min-width: 768px) {
    .db-tahap { display: block; }
    .db-label { display: block; margin-top: 1rem; font-size: .875rem; }
    .db-besar { display: block; margin-top: .25rem; font-size: 2.25rem; line-height: 2.5rem; }
    .db-ket { display: block; margin-top: .25rem; }
    .db-titik { margin-top: 0; }
  }
  @media (min-width: 768px) { .db-tahap { padding-right: 1.25rem; } }
  .db-titik { position: relative; display: block; width: 1rem; height: 1rem; border-radius: 9999px; border: 3px solid currentColor; background: #fff; z-index: 1; }
  @media (min-width: 768px) {
    .db-tahap:not(:last-child)::before { content: ''; position: absolute; left: 1rem; right: 0; top: .4375rem; height: 2px; background: #DCE4E7; }
  }
  .db-tahap-gold { color: #D9A71F; }
  .db-tahap-blue { color: #176A8A; }
  .db-tahap-green { color: #4F962C; }
  .db-tahap:not(.db-tahap-kosong) .db-titik { background: currentColor; }
  .db-tahap-kosong .db-nilai { color: #8996a0; }

  .db-tanggal { display: flex; flex: none; flex-direction: column; align-items: center; justify-content: center; width: 3rem; height: 3rem; border-radius: .625rem; background: #EDF5F8; }
  @media (prefers-reduced-motion: reduce) { .db-kartu, .db-kartu * { transition: none !important; } .db-kartu:hover { transform: none; } }
</style>
