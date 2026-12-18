<template>
  <Head title="Disposisi" />

  <admin-layout>
    <template #breadcrumbs>
      <Breadcrumb :breadcrumbs="breadcrumbs" />
    </template>
    
    <!-- <template #page-title>
      <h2 class="text-dark-7 text-lg font-medium mr-auto">Disposisi Surat</h2>
    </template> -->

    <template #page-title>
      <h2 class="page-heading">Manajemen Surat</h2>
    </template>


    <datatables
      ref="datatables"
      :route-uri="route('admin.surat.disposisi.table')"
      v-model:columns="columns"
      table-class="data-table"
      thead-class=""
      search-class="field"
      loader-type="bar"
      loading-bar-class="bg-blue-500"
      disable-skeleton-loader
      disable-rows-per-page
      reload-button-class="btn-ui btn-ghost btn-icon"
      search-label="Cari Surat" >
      <template #label.no-record>
        <div class="py-10 text-gray-600">Tidak ada data untuk ditampilkan.</div>
      </template>
      <template #label.no-result>
        <div class="py-10 text-gray-600">Tidak ada data yang sesuai dengan kriteria pencarian.</div>
      </template>
      <template #icon.search>
        <svg class="w-4 h-4 absolute left-3 top-3.5 pointer-events-none text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
      </template>
      <template #label.reload-button>
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4" viewBox="0 0 16 16">
          <path d="M11.534 7h3.932a.25.25 0 0 1 .192.41l-1.966 2.36a.25.25 0 0 1-.384 0l-1.966-2.36a.25.25 0 0 1 .192-.41zm-11 2h3.932a.25.25 0 0 0 .192-.41L2.692 6.23a.25.25 0 0 0-.384 0L.342 8.59A.25.25 0 0 0 .534 9z"/>
          <path fill-rule="evenodd" d="M8 3c-1.552 0-2.94.707-3.857 1.818a.5.5 0 1 1-.771-.636A6.002 6.002 0 0 1 13.917 7H12.9A5.002 5.002 0 0 0 8 3zM3.1 9a5.002 5.002 0 0 0 8.757 2.182.5.5 0 1 1 .771.636A6.002 6.002 0 0 1 2.083 9H3.1z"/>
        </svg>
      </template>
      <!-- <template #after.reload-button>
        <Link v-if="hasAccess('module.surat.disposisi.index', $page.props.currentUser.jabatan.hak_akses)" :href="route('admin.surat.disposisi.create')" class="p-3 text-center shadow-md rounded-md font-semibold text-white bg-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-300">
          <div class="flex content-center items-center">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4 md:w-3 md:h-3 stroke-current" viewBox="0 0 16 16">
              <path d="M8 0a1 1 0 0 1 1 1v6h6a1 1 0 1 1 0 2H9v6a1 1 0 1 1-2 0V9H1a1 1 0 0 1 0-2h6V1a1 1 0 0 1 1-1z"/>
            </svg>
            <span class="hidden md:inline-flex ml-2">Pengajuan Surat Baru</span>
          </div>
        </Link>
      </template> -->
      <template #grid.content.body.action="{ row }">
        <div class="flex flex-row space-x-1">
          <Link v-if="hasAccess('module.surat.disposisi.edit', $page.props.currentUser.jabatan.hak_akses)" :href="route('admin.surat.disposisi.edit', {pengajuan: row.slug})" class="icon-btn" title="Ubah" aria-label="Ubah">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4" viewBox="0 0 16 16">
              <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/>
              <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z"/>
            </svg>
          </Link>
          <button v-if="hasAccess('module.surat.disposisi.delete', $page.props.currentUser.jabatan.hak_akses)" type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus" @click.prevent="confirmDeleteRow(row)">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4" viewBox="0 0 16 16">
              <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
              <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/>
            </svg>
          </button>
        </div>
      </template>
      <template #table.cell.content.action="{ row }">
        <div v-if="row.status == 2" class="flex flex-row justify-center space-x-1">
          <!-- <Link v-if="hasAccess('module.surat.disposisi.edit', $page.props.currentUser.jabatan.hak_akses)" :href="route('admin.surat.disposisi.edit', {pengajuan: row.slug})">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 32 32">
              <path fill="currentColor" d="M6 5a2 2 0 0 1 2-2h8v7a3 3 0 0 0 3 3h3.316l.991-1H19a2 2 0 0 1-2-2V3.073a2 2 0 0 1 .879.513l7.193 7.193c.371-.14.757-.227 1.146-.263l-.097-.102l-7.535-7.535A3 3 0 0 0 16.465 2H8a3 3 0 0 0-3 3v22a3 3 0 0 0 3 3h16a3 3 0 0 0 3-3v-6.327l-1 .992V27a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2zm22.644 11.924l-8.61 8.543a2.8 2.8 0 0 1-1.269.721l-3.02.778a1 1 0 0 1-.245.032V27h-7a.5.5 0 0 1 0-1h5.996q0-.125.033-.253l.79-3.052c.118-.455.355-.871.686-1.205l8.567-8.64a2.88 2.88 0 0 1 4.144.057a2.88 2.88 0 0 1-.072 4.017"/>
            </svg>
          </Link> -->
          <!-- <button v-if="hasAccess('module.surat.disposisi.delete', $page.props.currentUser.jabatan.hak_akses)" type="button" class="appearance-none outline-none focus:border-transparent focus:outline-none bg-transparent" @click.prevent="confirmDeleteRow(row)">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="w-4 h-4 stroke-current text-red-600" viewBox="0 0 16 16">
              <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
              <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/>
            </svg>
          </button> -->
            <a v-if="row.file_surat" :href="`${baseUrl}/storage/${row.file_surat}`" download class="text-green-600" title="Download File">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                <path fill="currentColor" d="M13 3v9.586l3.5-3.5l1.414 1.414L12 16.414L6.086 10.5L7.5 9.086l3.5 3.5V3h2ZM4.5 14v5h15v-5h2v7h-19v-7h2Z"/>
              </svg>
            </a>

        </div>
        <div v-else>
          <span class="text-gray-500 whitespace-nowrap">Belum ada</span>
        </div>
      </template>
      <template #table.cell.content.fileSurat="{ row }">
        <button v-if="row.file_surat" type="button" class="icon-btn" title="Lihat surat" aria-label="Lihat surat" @click="openModal(row)">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
        </button>
        <span v-else class="text-gray-500">-</span>
      </template>
      <template #table.cell.content.Status="{ row }">
        <div class="flex flex-row space-x-2">
          <template v-if="row.status == 2">
            <div>
              <span class="badge badge-green">Disetujui</span>
              <p v-if="row.waka && row.paraf == 1" class="mt-1 text-gray-600">{{ row.distribusi.length ? `Didistribusikan ke ${row.distribusi.length} unit` : 'Menunggu distribusi TUUD' }}</p>
            </div>
          </template>
          <template v-else-if="row.status == 1">
            <span class="badge badge-blue">Proses</span>
          </template>
          <template v-else-if="row.status == 0">
            <span class="badge badge-blue">Proses</span>
          </template>
          <template v-else-if="row.status == 99">
            <span class="badge badge-red">Tidak Disetujui</span>
          </template>
        </div>
      </template>
      <template #table.cell.content.sifatSurat="{ row }">
        <div class="flex flex-row space-x-2">
          <template v-if="row.sifat_surat == 'Segera'">
            <span class="badge badge-red">Segera</span>
          </template>
          <template v-else-if="row.sifat_surat == 'Biasa'">
            <span
              class="text-gray-800"
            >
              Biasa
            </span>
          </template>
          <template v-else-if="row.sifat_surat != null">
            <span
              class="text-gray-600"
            >
              -
            </span>
          </template>
        </div>
      </template>
    </datatables>

    <file-preview :show="showModalFile" :file="currentRow ? currentRow.file_surat : ''" @close="closeModal">
      <ringkasan-disposisi :surat="currentRow" />
      <template v-if="currentRow && currentRow.paraf == 1 && currentRow.waka" #footer>
        <cetak-surat :surat="currentRow" />
        <button v-if="bisaDistribusi" type="button" class="btn-ui btn-main" @click="modalDistribusi = true">{{ currentRow.distribusi.length ? 'Ubah distribusi' : 'Distribusikan' }}</button>
      </template>
    </file-preview>

    <dialog-modal :show="modalDistribusi" max-width="2xl" persistent @close="modalDistribusi = false">
      <distribusi-form :surat="currentRow" @batal="modalDistribusi = false" @selesai="selesaiDistribusi" />
    </dialog-modal>

    <dialog-modal :show="showModal" max-width="lg" @close="showModal = false">
      <div class="flex flex-col items-center space-y-5 p-6 md:p-8">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" class="w-16 h-16 fill-current text-yellow-500">
          <path d="M70.335 30.683c-1.569-2.719-3.878-4.278-6.337-4.278s-4.764 1.556-6.333 4.274l-34.6 59.94c-1.569 2.719-1.765 5.5-.536 7.628s3.734 3.348 6.871 3.348h69.2c3.138 0 5.643-1.22 6.871-3.348s1.035-4.907-.534-7.624zm31.484 65.452c-.456.785-1.627 1.237-3.216 1.237H29.4c-1.589 0-2.76-.452-3.214-1.237s-.26-2.029.536-3.406l34.6-59.94c.794-1.375 1.769-2.163 2.676-2.163s1.886.79 2.68 2.167l34.6 59.939c.798 1.377.994 2.616.541 3.403z"/>
          <path d="M64 78.144a2.11 2.11 0 0 0 2.111-2.111V48.24a2.111 2.111 0 0 0-4.222 0v27.793A2.11 2.11 0 0 0 64 78.144z"/>
          <circle cx="64" cy="86.506" r="3.734"/>
        </svg>
        <p class="max-w-md text-center text-base leading-6 text-gray-800">
          Apakah Anda yakin untuk menghapus surat ini? Surat yang telah dihapus tidak dapat dikembalikan.
        </p>
        <div class="w-full pt-2">
          <div class="flex flex-row justify-center gap-3">
            <button type="button" class="btn-ui btn-ghost" @click.prevent="showModal = false" :disabled="form.processing">
              Batal
            </button>
            <button type="button" class="btn-ui btn-danger" @click.prevent="deleteRow()" :disabled="form.processing">
              Hapus
            </button>
          </div>
        </div>
      </div>
    </dialog-modal>
  </admin-layout>
</template>

<script>
  import { ref } from "vue";               
  import { Head, Link, usePage, useForm } from '@inertiajs/inertia-vue3';
  import AdminLayout from '@/Layouts/AdminLayout.vue';
  import Breadcrumb from '@/Layouts/Breadcrumb.vue';
  import Datatables from '@/Components/Datatable/Datatables.vue';
  import DialogModal from '@/Components/Modal/DialogModal.vue';
  import FilePreview from '@/Components/Modal/FilePreview.vue';
  import QrcodeVue from 'qrcode.vue';
  import CetakSurat from '@/Components/Surat/CetakSurat.vue';
  import DistribusiForm from '@/Components/Surat/DistribusiForm.vue';
  import RingkasanDisposisi from '@/Components/Surat/RingkasanDisposisi.vue';

  export default {
    components: {
      QrcodeVue,
    },
    data() {
      return {
        showModalFile: false,
        currentRow: null,
        modalDistribusi: false,
        isPdf: false,
        baseUrl: `${baseUrl}`,
      };
    },
    computed: {
      // Server memeriksa ulang hak ini
      bisaDistribusi() {
        const r = this.currentRow;
        const akun = this.$page.props.currentUser;
        return !!r && r.status == 2 && r.paraf == 1 && !!r.waka && ![3, 4].includes(Number(akun.jabatan_id))
          && this.hasAccess('module.surat.masuk.edit', akun.jabatan.hak_akses);
      },
    },
    methods: {
      selesaiDistribusi() {
        this.modalDistribusi = false;
        this.closeModal();
        this.datatables.getData();
      },
      openModal(row) {
        this.currentRow = row;
        this.isPdf = row.file_surat.endsWith('.pdf');
        this.showModalFile = true;
      },
      closeModal() {
        this.showModalFile = false;
        this.currentRow = null;
        this.isPdf = false;
      },
      adjustModalSize() {
        if (this.isPdf) {
          this.modalStyle = {
            width: '45%',
            height: '520px',
          };
        } else {
          this.modalStyle = {
            width: '45%',
            height: '520px',
          };
        }
      },
    },
    name: 'MasterSuratMasukIndex',
    components: {
      Head,
      Link,
      AdminLayout,
      Breadcrumb,
      Datatables,
      DialogModal,
      FilePreview,
      CetakSurat,
      DistribusiForm,
      RingkasanDisposisi,
    },
    props: {
      breadcrumbs: {
        type: Array
      }
    },
    setup() {
      const datatables = ref(null);
      const formatTanggal = (tanggal) => {
        if (!tanggal) return '-';
        const date = new Date(tanggal);
        if (isNaN(date.getTime())) return '-'; 

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0'); 
        const day = String(date.getDate()).padStart(2, '0');

        return `${day}-${month}-${year}`;
      };

      const columns = ref([
        {
          uniqid: 'rowIndex',
          label: 'No',
          field: 'rowIndex',
          sortable: false,
          sortOrder: 'asc',
          align: 'center',
          classes: 'px-3 py-3 text-center',
          headerClass: 'text-center px-3 py-3'
        },
        {
          uniqid: 'tanggalSurat',
          label: 'Tanggal',
          field: (row) => formatTanggal(row.tanggal_surat),
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left whitespace-nowrap',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'nomerSurat',
          label: 'Nomor Surat',
          field: 'no_surat',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left whitespace-nowrap',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'perihalSurat',
          label: 'Perihal',
          field: 'perihal_surat',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left col-wide',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'Status',
          label: 'Status',
          field: 'status',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left',
          headerClass: 'text-left px-3 py-3'
        },
        // {
        //   uniqid: 'kategoriSurat',
        //   label: 'Kategori',
        //   field: 'kategori_surat',
        //   sortable: false,
        //   sortOrder: 'asc',
        //   align: 'center',
        //   classes: 'px-4 py-2 md:py-4 text-left md:text-center',
        //   headerClass: 'text-center p-4'
        // },
        {
          uniqid: 'jenisSurat',
          label: 'Jenis',
          field: 'jenis_surat',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'sifatSurat',
          label: 'Sifat',
          field: 'sifat_surat',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'asalSurat',
          label: 'Asal Surat',
          field: 'ruangan_val',
          sortable: false,
          sortOrder: 'asc',
          align: 'left',
          classes: 'px-3 py-3 text-left',
          headerClass: 'text-left px-3 py-3'
        },
        {
          uniqid: 'fileSurat',
          label: 'File',
          field: 'file_surat',
          sortable: false,
          sortOrder: 'asc',
          align: 'center',
          classes: 'px-3 py-3 text-center',
          headerClass: 'text-center px-3 py-3'
        },
        // {
        //   uniqid: 'posisiSurat',
        //   label: 'Disposisi Akhir',
        //   field: 'posisi_surat',
        //   sortable: false,
        //   sortOrder: 'asc',
        //   align: 'center',
        //   classes: 'px-4 py-2 md:py-4 text-left md:text-center',
        //   headerClass: 'text-center p-4'
        // },
        {
          uniqid: 'action',
          label: 'Aksi',
          field: 'id',
          sortable: false,
          align: 'center',
          classes: 'px-3 py-3 text-center col-action',
          headerClass: 'text-center px-3 py-3 col-action'
        }
      ]);

      const form = useForm({})
      const qrCodeUrl = ref('');
      const showModal = ref(false)

      function generateQrCode() {
        qrCodeUrl.value = `${window.baseUrl}/${props.pengajuan.slug}/sertifikasi`;
      }

      function confirmDeleteRow(row) {
        form.value = row
        showModal.value = true
      }

      function deleteRow() {
        form.delete(route('admin.surat.disposisi.destroy', { pengajuan: form.value.slug }), {
          onSuccess: () => {
            form.reset()
            showModal.value = false
            datatables.value.getData()
          }
        });
      }

      return {
        datatables,
        columns,
        form,
        showModal,
        confirmDeleteRow,
        qrCodeUrl,
        deleteRow,
        formatTanggal
      }
    }
  }
</script>

