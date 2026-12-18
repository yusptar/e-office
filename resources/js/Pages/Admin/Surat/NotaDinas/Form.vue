<template>
  <form class="grid items-start gap-6 nd-tata" @submit.prevent="submit">
    <div class="min-w-0 space-y-5">
      <ol class="flex flex-wrap gap-y-3 px-5 py-4 surface" aria-label="Perjalanan surat">
        <li v-for="(tahap, i) in tahapan" :key="tahap" :class="['nd-tahap', i === 0 ? 'nd-tahap-kini' : '']" :aria-current="i === 0 ? 'step' : null">
          <span class="nd-angka">{{ i + 1 }}</span>{{ tahap }}
        </li>
      </ol>

      <div v-if="nota && nota.catatan_kembali" class="px-4 py-3 text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
        <p class="font-semibold">Catatan dari kepala unit</p>
        <p class="mt-1 whitespace-pre-line">{{ nota.catatan_kembali }}</p>
      </div>

      <div v-if="form.ruangan && !dataUnit.kepala && !memuat" class="px-5 py-4 text-yellow-800 border border-yellow-200 rounded-xl bg-yellow-50">
        <p class="font-semibold">Kepala unit {{ form.ruangan || '' }} belum diatur</p>
        <p class="mt-1">Surat tetap bisa ditulis dan disimpan. {{ suratB ? 'Persetujuan baru bisa diberikan' : 'TTE baru bisa dibubuhkan' }} setelah admin menandai akun kepala unit.</p>
        <Link v-if="hasAccess('module.data-master.karyawan.index', $page.props.currentUser.jabatan.hak_akses)" :href="route('admin.data-master.karyawan.index')" class="inline-block mt-2 font-semibold underline">Atur di List Users</Link>
      </div>

      <section class="p-5 space-y-5 surface md:p-6">
      <h3 class="nd-bagian">Kepala surat</h3>
      <div>
        <span class="block mb-1 field-label">Unit kerja <span class="text-red-500">*</span></span>
        <select-search :class="{ 'field': true, 'field-error': form.errors.ruangan }" v-model="form.ruangan" :options="pilihanUnit" placeholder="Pilih unit kerja" :disabled="form.processing" />
        <p v-if="form.errors.ruangan || gagalMuat" class="mt-1 field-message">{{ form.errors.ruangan || gagalMuat }}</p>
        <p v-else class="mt-1 text-gray-600">{{ suratB ? 'Kepala unit ini yang menyetujui surat sebelum dikirim ke Kasi TUUD.' : 'Kop, nomor, dan penanda tangan mengikuti unit ini.' }}</p>
      </div>
      <div class="grid gap-5 sm:grid-cols-2">
        <div>
          <label for="nd-nomor" class="field-label">Nomor urut <span class="text-red-500">*</span></label>
          <input id="nd-nomor" type="number" min="1" :class="kelas('nomor_urut')" v-model="form.nomor_urut" :disabled="form.processing">
          <p v-if="form.errors.nomor_urut" class="mt-1 field-message">{{ form.errors.nomor_urut }}</p>
          <p v-else class="mt-1 text-gray-600 break-words">{{ nomorSurat }}<span v-if="suratB && !nota && !dataUnit.nomor_berikutnya" class="block">Isi nomor pertama sesuai buku agenda. Surat berikutnya otomatis berlanjut.</span></p>
        </div>
        <div>
          <label for="nd-tanggal" class="field-label">Tanggal surat <span class="text-red-500">*</span></label>
          <input id="nd-tanggal" type="date" :class="kelas('tanggal_surat')" v-model="form.tanggal_surat" :disabled="form.processing">
          <p v-if="form.errors.tanggal_surat" class="mt-1 field-message">{{ form.errors.tanggal_surat }}</p>
        </div>
      </div>

      <div v-if="suratB" class="grid gap-5 sm:grid-cols-2">
        <div>
          <label for="nd-klasifikasi" class="field-label">Klasifikasi <span class="text-red-500">*</span></label>
          <select id="nd-klasifikasi" :class="kelas('klasifikasi')" v-model="form.klasifikasi" :disabled="form.processing">
            <option v-for="k in ['Biasa', 'Terbatas', 'Rahasia']" :key="k">{{ k }}</option>
          </select>
          <p v-if="form.errors.klasifikasi" class="mt-1 field-message">{{ form.errors.klasifikasi }}</p>
        </div>
        <div>
          <label for="nd-lampiran" class="field-label">Lampiran</label>
          <input id="nd-lampiran" type="text" maxlength="100" :class="kelas('lampiran')" v-model="form.lampiran" :disabled="form.processing">
          <p v-if="form.errors.lampiran" class="mt-1 field-message">{{ form.errors.lampiran }}</p>
        </div>
      </div>

      <div>
        <label for="nd-kepada" class="field-label">Kepada Yth <span class="text-red-500">*</span></label>
        <input id="nd-kepada" type="text" maxlength="255" :class="kelas('kepada')" v-model="form.kepada" :placeholder="suratB ? 'Misalnya Pimpinan BSI Area Malang' : ''" :disabled="form.processing">
        <p v-if="form.errors.kepada" class="mt-1 field-message">{{ form.errors.kepada }}</p>
      </div>

      <div v-if="suratB">
        <label for="nd-tempat" class="field-label">Di</label>
        <input id="nd-tempat" type="text" maxlength="100" :class="kelas('tempat')" v-model="form.tempat" :disabled="form.processing">
        <p v-if="form.errors.tempat" class="mt-1 field-message">{{ form.errors.tempat }}</p>
      </div>

      <div>
        <span class="field-label">{{ suratB ? 'Penanda tangan' : 'Dari' }}</span>
        <p v-if="suratB" class="mt-1 text-gray-800">{{ dataUnit.karumkit.nama ? `Karumkit (${dataUnit.karumkit.nama})` : 'Karumkit' }}</p>
        <p v-else class="mt-1 text-gray-800">{{ dataUnit.kepala ? `${dataUnit.kepala.jabatan} (${dataUnit.kepala.nama})` : 'Terisi setelah kepala unit diatur' }}</p>
      </div>

      <div>
        <label for="nd-perihal" class="field-label">Perihal <span class="text-red-500">*</span></label>
        <textarea id="nd-perihal" rows="2" maxlength="255" :class="kelas('perihal')" v-model="form.perihal" :disabled="form.processing"></textarea>
        <p v-if="form.errors.perihal" class="mt-1 field-message">{{ form.errors.perihal }}</p>
      </div>

      </section>

      <fieldset class="min-w-0 p-5 space-y-5 surface md:p-6">
        <legend class="sr-only">Isi surat</legend>
        <div>
          <h3 class="nd-bagian">Isi surat</h3>
          <p class="mt-1 text-gray-600">Untuk huruf miring, apit kata dengan tanda bintang, misalnya *assesment*.</p>
          <p v-if="suratB" class="mt-1 text-gray-600">Rincian seperti Hari : Senin s.d. Selasa otomatis ditata sejajar. Baris yang belum diisi tidak ikut tercetak.</p>
          <p v-if="form.errors.poin" class="mt-1 field-message">{{ form.errors.poin }}</p>
        </div>

        <div v-for="(poin, i) in form.poin" :key="poin.kunci" class="flex gap-4 p-4 rounded-lg bg-gray-50">
          <span class="nd-nomor">{{ i + 1 }}</span>
          <div class="flex-1 min-w-0 space-y-3">
            <input v-if="poin.pakaiJudul" type="text" maxlength="150" class="field" v-model="poin.judul" placeholder="Judul poin, misalnya Dasar" :aria-label="`Judul poin ${i + 1}`" :disabled="form.processing">
            <textarea rows="3" maxlength="5000" :class="kelas(`poin.${i}.teks`)" v-model="poin.teks" :placeholder="poin.contoh || 'Isi poin'" :aria-label="`Isi poin ${i + 1}`" :disabled="form.processing"></textarea>
            <p v-if="form.errors[`poin.${i}.teks`]" class="field-message">{{ form.errors[`poin.${i}.teks`] }}</p>

            <div v-for="(sub, j) in poin.sub" :key="sub.kunci" class="flex items-start gap-2">
              <span class="pt-2.5 w-5 flex-none text-gray-700">{{ huruf(j) }}.</span>
              <textarea rows="1" maxlength="2000" class="field" v-model="sub.teks" :aria-label="`Poin ${i + 1} huruf ${huruf(j)}`" :disabled="form.processing"></textarea>
              <button type="button" class="icon-btn icon-btn-danger flex-none" :aria-label="`Hapus huruf ${huruf(j)}`" title="Hapus" @click="poin.sub.splice(j, 1)">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
              </button>
            </div>

            <tabel-poin v-if="poin.pakaiTabel" :tabel="poin.tabel" :error="errorTabel(i)" :disabled="form.processing" />

            <div class="flex flex-wrap gap-x-5 gap-y-2 font-semibold">
              <button type="button" class="text-blue-600 hover:underline" @click="poin.sub.push(subBaru())">Tambah huruf {{ huruf(poin.sub.length) }}</button>
              <button type="button" class="text-blue-600 hover:underline" @click="poin.pakaiTabel = !poin.pakaiTabel">{{ poin.pakaiTabel ? 'Tanpa tabel' : 'Pakai tabel' }}</button>
              <button type="button" class="text-blue-600 hover:underline" @click="gantiJudul(poin)">{{ poin.pakaiJudul ? 'Tanpa judul' : 'Pakai judul' }}</button>
              <button v-if="form.poin.length > 1" type="button" class="text-red-600 hover:underline" @click="form.poin.splice(i, 1)">Hapus poin</button>
            </div>
          </div>
        </div>

        <button type="button" class="btn-ui btn-soft" @click="tambahPoin">Tambah poin</button>
      </fieldset>

      <fieldset class="min-w-0 p-5 space-y-3 surface md:p-6">
        <legend class="sr-only">Tembusan</legend>
        <h3 class="nd-bagian">Tembusan</h3>
        <div v-for="(t, i) in form.tembusan" :key="t.kunci" class="flex items-center gap-3">
          <span class="flex-none w-6 font-semibold text-gray-800">{{ i + 1 }}.</span>
          <input type="text" maxlength="255" class="field" v-model="t.teks" :aria-label="`Tembusan ${i + 1}`" :disabled="form.processing">
          <button type="button" class="icon-btn icon-btn-danger flex-none" :aria-label="`Hapus tembusan ${i + 1}`" title="Hapus" @click="form.tembusan.splice(i, 1)">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
          </button>
        </div>
        <button type="button" class="btn-ui btn-soft" @click="form.tembusan.push(subBaru())">Tambah tembusan</button>
      </fieldset>

      <div class="z-10 px-5 py-4 surface md:px-6 md:sticky md:bottom-0 md:shadow-lg">
        <p v-if="form.errors.unit" class="mb-3 field-message">{{ form.errors.unit }}</p>
        <p v-if="form.hasErrors" class="mb-3 field-message" role="alert">Surat belum tersimpan. Periksa isian yang ditandai.</p>
        <div class="flex flex-wrap items-center justify-end gap-3">
          <p class="mr-auto text-gray-600">{{ dataUnit.kepala ? `Berikutnya: ${suratB ? 'persetujuan' : 'TTE'} oleh ${dataUnit.kepala.nama}` : 'Berikutnya: menunggu kepala unit diatur' }}</p>
          <button type="submit" class="btn-ui btn-main" :disabled="form.processing || memuat">{{ nota ? 'Simpan perubahan' : (suratB ? 'Simpan Surat B' : 'Simpan nota dinas') }}</button>
        </div>
      </div>
    </div>

    <div class="min-w-0 nd-samping">
      <div class="nd-meja">
        <p class="mb-3 font-semibold text-white">Pratinjau surat</p>
        <div class="overflow-y-auto nd-gulir">
          <nota-dinas-kertas :surat="pratinjau" />
        </div>
      </div>
    </div>
  </form>
</template>

<script>
  import { computed, ref, watch } from 'vue';
  import { Link, useForm } from '@inertiajs/inertia-vue3';
  import SelectSearch from '@/Components/Select/SelectSearch.vue';
  import TabelPoin from '@/Components/Surat/TabelPoin.vue';
  import NotaDinasKertas from '@/Components/Surat/NotaDinasKertas.vue';

  const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
  const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'Nopember', 'Desember'];

  let nomorKunci = 0;
  const subBaru = (teks = '') => ({ kunci: ++nomorKunci, teks });
  const tabelBaru = () => ({ kolom: ['Uraian', 'Jumlah', 'Keterangan'], baris: [['', '', ''], ['', '', '']] });
  const poinBaru = (isi = {}) => ({
    kunci: ++nomorKunci,
    judul: isi.judul || '',
    pakaiJudul: !!isi.judul,
    teks: isi.teks || '',
    contoh: isi.contoh || '',
    sub: (isi.sub || []).map((teks) => subBaru(teks)),
    pakaiTabel: !!isi.tabel,
    tabel: isi.tabel ? { kolom: [...isi.tabel.kolom], baris: isi.tabel.baris.map((b) => [...b]) } : tabelBaru(),
  });

  // Kerangka baku nota dinas
  const poinTemplate = () => [
    poinBaru({ judul: 'Dasar', contoh: 'Misalnya hasil koordinasi, arahan, atau surat yang menjadi dasar' }),
    poinBaru({ teks: 'Sehubungan dasar tersebut di atas, dengan ini kami mengajukan ' }),
    poinBaru({ teks: 'Demikian mohon dimaklumi.' }),
  ];

  const poinSuratB = () => [
    poinBaru({ judul: 'Dasar', sub: ['', ''], contoh: 'Kosongkan kalau dasarnya ditulis per huruf di bawah' }),
    poinBaru({ teks: 'Sehubungan dasar tersebut, ', contoh: 'Isi permohonan atau pemberitahuan', sub: ['Hari : ', 'Tanggal : ', 'Pukul : ', 'Tempat : '] }),
    poinBaru({ teks: 'Demikian mohon dimaklumi.' }),
  ];

  export default {
    name: 'NotaDinasForm',
    components: { Link, NotaDinasKertas, SelectSearch, TabelPoin },
    props: {
      unit: {
        type: Object,
        required: true
      },
      daftarUnit: {
        type: Array,
        default: () => []
      },
      nota: {
        type: Object,
        default: () => null
      },
      jenis: {
        type: String,
        default: 'nota_dinas'
      }
    },
    setup(props) {
      const n = props.nota;
      const suratB = props.jenis === 'surat_b';
      const rute = suratB ? 'admin.surat.surat-keluar-instansi' : 'admin.surat.nota-dinas';
      const rincian = n || { klasifikasi: 'Biasa', lampiran: '-', tempat: 'tempat' };
      const tahapan = suratB
        ? ['Tulis surat', 'Persetujuan kepala unit', 'Kasi TUUD', 'Waka', 'TTE Karumkit', 'Distribusi']
        : ['Tulis surat', 'TTE kepala unit', 'Kasi TUUD', 'Waka', 'Karumkit', 'Distribusi'];
      const dataUnit = ref(props.unit);
      const memuat = ref(false);
      const gagalMuat = ref('');
      const pilihanUnit = computed(() => props.daftarUnit.map((unit) => ({ value: unit, label: unit })));
      // Sebelum kepala unit diatur, pratinjau memakai teks pengganti
      const kepala = computed(() => dataUnit.value.kepala || { nama_unit: form.ruangan, jabatan: 'Kepala unit', nama: '(nama kepala unit)', pangkat_nrp: '(pangkat dan NRP)' });
      const form = useForm({
        ruangan: props.unit.ruangan || '',
        ...(suratB ? { klasifikasi: rincian.klasifikasi, lampiran: rincian.lampiran, tempat: rincian.tempat } : {}),
        nomor_urut: n ? n.nomor_urut : props.unit.nomor_berikutnya,
        tanggal_surat: n ? n.tanggal_surat : props.unit.tanggal,
        kepada: n ? n.kepada : (suratB ? '' : 'Karumkit Tk. II dr. Soepraoen'),
        perihal: n ? n.perihal : '',
        poin: n ? n.poin.map(poinBaru) : (suratB ? poinSuratB() : poinTemplate()),
        tembusan: n ? n.tembusan.map((t) => subBaru(t)) : [],
      });

      // Ganti unit: ambil kepala unit dan usulan nomornya
      watch(() => form.ruangan, async (ruangan) => {
        if (!ruangan) return;
        memuat.value = true;
        gagalMuat.value = '';
        dataUnit.value = { ...dataUnit.value, ruangan, kepala: null };
        try {
          const { data } = await window.axios.get(route(`${rute}.unit`, { ruangan }));
          if (form.ruangan !== ruangan) return;
          dataUnit.value = data;
          // Nomor Surat B satu urutan untuk seluruh RS, jadi tidak ikut berganti
          if (!suratB) form.nomor_urut = n && ruangan === props.unit.ruangan ? n.nomor_urut : data.nomor_berikutnya;
          form.clearErrors('ruangan', 'nomor_urut');
        } catch (e) {
          if (form.ruangan === ruangan) gagalMuat.value = 'Data unit belum bisa dimuat. Periksa koneksi lalu pilih lagi.';
        } finally {
          if (form.ruangan === ruangan) memuat.value = false;
        }
      });

      const bagianTanggal = computed(() => (form.tanggal_surat || '').split('-').map(Number));
      const nomorSurat = computed(() => {
        const [tahun, bulan] = bagianTanggal.value;
        if (suratB) return `B/${form.nomor_urut || '...'}/${ROMAWI[bulan - 1] || '...'}/${tahun || '...'}`;
        return `B/ND-${form.nomor_urut || '...'}/${ROMAWI[bulan - 1] || '...'}/${tahun || '...'}/${form.ruangan.trim().replace(/\s*\/\s*/g, '-') || '...'}`;
      });
      const isiBersih = computed(() => ({
        poin: form.poin.map((p) => ({
          judul: p.pakaiJudul ? p.judul.trim() : '',
          teks: p.teks.trim(),
          sub: p.sub.map((s) => s.teks.trim()).filter((s) => s && !(suratB && /^[^:]{1,25}:$/.test(s))),
          tabel: p.pakaiTabel ? {
            kolom: p.tabel.kolom.map((k) => k.trim()),
            baris: p.tabel.baris.map((b) => b.map((sel) => sel.trim())).filter((b) => b.some(Boolean)),
          } : null,
        })),
        tembusan: form.tembusan.map((t) => t.teks.trim()).filter(Boolean),
      }));
      const pratinjau = computed(() => {
        const [tahun, bulan, hari] = bagianTanggal.value;
        return {
          ...isiBersih.value,
          // Baris tabel yang masih kosong tetap terlihat selama surat ditulis
          poin: isiBersih.value.poin.map((p, i) => (p.tabel ? { ...p, tabel: form.poin[i].tabel } : p)),
          nama_unit: kepala.value.nama_unit,
          no_surat: nomorSurat.value,
          kepada: form.kepada,
          dari: kepala.value.jabatan,
          perihal: form.perihal,
          tanggal: hari ? `${hari} ${BULAN[bulan - 1]} ${tahun}` : '',
          ttd_nama: kepala.value.nama,
          ttd_pangkat_nrp: kepala.value.pangkat_nrp,
          ...(suratB ? {
            jenis: 'surat_b',
            klasifikasi: form.klasifikasi,
            lampiran: form.lampiran,
            tempat: form.tempat,
            dari: 'Kepala Rumah Sakit Tk. II dr. Soepraoen',
            ttd_nama: dataUnit.value.karumkit.nama,
            ttd_pangkat_nrp: dataUnit.value.karumkit.pangkat_nrp,
          } : {}),
        };
      });

      function huruf(i) {
        return i < 26 ? String.fromCharCode(97 + i) : String.fromCharCode(96 + Math.floor(i / 26)) + String.fromCharCode(97 + (i % 26));
      }
      function kelas(nama) {
        return { 'field mt-1': !nama.startsWith('poin.'), 'field': nama.startsWith('poin.'), 'field-error': form.errors[nama] };
      }
      function errorTabel(i) {
        const kunci = Object.keys(form.errors).find((k) => k.startsWith(`poin.${i}.tabel`));
        return kunci ? form.errors[kunci] : null;
      }
      function gantiJudul(poin) {
        poin.pakaiJudul = !poin.pakaiJudul;
      }
      // Poin baru masuk sebelum kalimat penutup
      function tambahPoin() {
        form.poin.splice(Math.max(form.poin.length - 1, 0), 0, poinBaru());
      }
      function submit() {
        const kirim = form.transform((data) => ({ ...data, ...isiBersih.value }));
        if (n) {
          kirim.put(route(`${rute}.update`, { nota: n.slug }), { preserveScroll: true });
        } else {
          kirim.post(route(`${rute}.store`), { preserveScroll: true });
        }
      }

      return { form, suratB, tahapan, dataUnit, memuat, gagalMuat, pilihanUnit, nomorSurat, pratinjau, huruf, kelas, errorTabel, subBaru, gantiJudul, tambahPoin, submit };
    }
  }
</script>

