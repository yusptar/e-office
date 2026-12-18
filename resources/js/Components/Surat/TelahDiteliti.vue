<template>
  <section class="td-cap" aria-label="Telah diteliti oleh">
    <h4 class="td-judul">Telah diteliti oleh</h4>
    <table class="td-tabel">
      <thead>
        <tr><th scope="col">Pejabat</th><th scope="col">Paraf</th><th scope="col">Tanggal</th></tr>
      </thead>
      <tbody>
        <tr v-for="p in paraf" :key="p.pejabat">
          <th scope="row">
            <span class="block">{{ p.pejabat }}</span>
            <span v-if="p.nama" class="td-nama">{{ p.nama }}</span>
          </th>
          <td class="text-center">
            <svg v-if="p.pada && p.paraf" xmlns="http://www.w3.org/2000/svg" class="td-centang" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Sudah diparaf"><path d="M4.5 12.5l5 5L19.5 7"/></svg>
            <span v-else-if="p.pada" class="td-redup">Tanpa paraf</span>
            <span v-else class="td-redup">Belum</span>
          </td>
          <td class="text-center whitespace-nowrap">{{ p.pada ? tanggal(p.pada) : '' }}</td>
        </tr>
      </tbody>
    </table>
  </section>
</template>

<script>
  import dayjs from 'dayjs';

  /** Cap "Telah diteliti oleh" untuk surat yang ditandatangani Karumkit: Ka Unit, Kasi TUUD, dan Waka sudah mengetahui. */
  export default {
    name: 'TelahDiteliti',
    props: {
      paraf: { type: Array, required: true }
    },
    setup() {
      return { tanggal: (pada) => dayjs(pada).format('DD-MM-YYYY') };
    }
  }
</script>

<style>
  .td-cap { color: #3d4396; border: 3px double #5a60b0; border-radius: 6px; padding: .6rem .75rem .75rem; background: #fbfbff; }
  .td-judul { text-align: center; font-family: Georgia, 'Times New Roman', serif; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; font-size: .95rem; margin-bottom: .5rem; }
  .td-tabel { width: 100%; border-collapse: collapse; font-size: .8125rem; }
  .td-tabel th, .td-tabel td { border: 1.5px solid #8a8fcc; padding: .35rem .5rem; vertical-align: middle; }
  .td-tabel thead th { font-family: Georgia, 'Times New Roman', serif; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; font-size: .72rem; text-align: center; }
  .td-tabel tbody th { text-align: left; font-weight: 600; color: #14252D; }
  .td-nama { display: block; font-weight: 400; color: #5F737D; font-size: .75rem; }
  .td-tabel td { color: #14252D; }
  .td-centang { width: 1.25rem; height: 1.25rem; margin: 0 auto; color: #2e348a; }
  .td-redup { color: #8996a0; font-size: .75rem; }
</style>
