<template>
  <form @submit.prevent="submit()">
    <div class="flex flex-col space-y-5">
      <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Full Name <span class="text-red-500">*</span></span>
          <input type="text" :class="{ 'field': true, 'field-error': form.errors.nama_lengkap }" v-model="form.nama_lengkap" :disabled="form.processing">
          <span v-if="form.errors.nama_lengkap" class="field-message">{{ form.errors.nama_lengkap }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Group User <span class="text-red-500">*</span></span>
          <select-search
            clearable
            :class="{ 'field': true, 'field-error': form.errors.jabatan_id }"
            v-model="form.jabatan_id"
            :disabled="form.processing"
            :options="jabatan">
          </select-search>
          <span v-if="form.errors.jabatan_id" class="field-message">{{ form.errors.jabatan_id }}</span>
          <input type="hidden" v-model="showJabatanLabel">
        </div>
      </div>

      <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Email Address <span class="text-red-500">*</span></span>
          <input type="email" :class="{ 'field': true, 'field-error': form.errors.email }" v-model="form.email" :disabled="form.processing">
          <span v-if="form.errors.email" class="field-message">{{ form.errors.email }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Username <span class="text-red-500">*</span></span>
          <input type="text" :class="{ 'field': true, 'field-error': form.errors.username }" v-model="form.username" :disabled="form.processing">
          <span v-if="form.errors.username" class="field-message">{{ form.errors.username }}</span>
        </div>
      </div>

      <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Password <span v-if="!karyawan" class="text-red-500">*</span></span>
          <input-password :class="{ 'field': true, 'field-error': form.errors.password }" v-model="form.password" :disabled="form.processing" />
          <span v-if="karyawan" class="text-gray-900 italic text-xs">Biarkan kosong jika tidak ingin merubah password user.</span>
          <span v-if="form.errors.password" class="field-message">{{ form.errors.password }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Password Confirmation <span v-if="!karyawan" class="text-red-500">*</span></span>
          <input-password :class="{ 'field': true, 'field-error': form.errors.password_confirmation }" v-model="form.password_confirmation" :disabled="form.processing" />
          <span v-if="karyawan" class="text-gray-900 italic text-xs">Biarkan kosong jika tidak ingin merubah password user.</span>
          <span v-if="form.errors.password_confirmation" class="field-message">{{ form.errors.password_confirmation }}</span>
        </div>
      </div>

      <!-- <div class="flex flex-col md:flex-row space-y-4 md:space-y-0 md:space-x-8">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="text-black font-medium">Tanggal Lahir <span class="text-red-400">*</span></span>
          <input-date :class="{ 'rounded-md focus:ring-1 ring-indigo-500 placeholder-gray-500 text-black disabled:cursor-not-allowed disabled:bg-gray-100': true, 'border-red-400': form.errors.tanggal_lahir }" v-model="form.tanggal_lahir" :disabled="form.processing" />
          <span v-if="form.errors.tanggal_lahir" class="text-red-400 italic">{{ form.errors.tanggal_lahir }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="text-black font-medium">Nomor HP <span class="text-red-400">*</span></span>
          <input-phone-number :class="{ 'rounded-md focus:ring-1 ring-indigo-500 placeholder-gray-500 text-black disabled:cursor-not-allowed disabled:bg-gray-100': true, 'border-red-400': form.errors.nomor_hp }" v-model="form.nomor_hp" :disabled="form.processing" />
          <span v-if="form.errors.nomor_hp" class="text-red-400 italic">{{ form.errors.nomor_hp }}</span>
        </div>
      </div> -->
<!-- 
      <div class="flex flex-col md:flex-row space-y-4 md:space-y-0 md:space-x-8">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="text-black font-medium">NIK <span class="text-red-400">*</span></span>
          <input type="text" :class="{ 'rounded-md focus:ring-1 ring-indigo-500 placeholder-gray-500 text-black disabled:cursor-not-allowed disabled:bg-gray-100': true, 'border-red-400': form.errors.nik }" v-model="form.nik" maxlength="16" :disabled="form.processing">
          <span v-if="form.errors.nik" class="text-red-400 italic">{{ form.errors.nik }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="text-black font-medium">E-KTP <span v-if="!karyawan" class="text-red-400">*</span></span>
          <preview-image :src="image_path" />
          <input type="file" accept="image/*" :class="{ 'rounded-md border border-black px-4 py-2 focus:ring-1 ring-indigo-500 placeholder-gray-500 text-black disabled:cursor-not-allowed disabled:bg-gray-100': true, 'border-red-400': form.errors.ektp }" @change="onFileChange($event)" :disabled="form.processing">
          <progress v-if="form.progress" :value="form.progress.percentage" max="100">
            {{ form.progress.percentage }}%
          </progress>
          <span v-if="form.errors.ektp" class="text-red-400 italic">{{ form.errors.ektp }}</span>
        </div>
      </div>

      <div class="flex md:space-x-8">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="text-black font-medium">Alamat Lengkap <span class="text-red-400">*</span></span>
          <textarea rows="1" :class="{ 'w-full rounded-md focus:ring-1 ring-indigo-500 placeholder-gray-500 text-black disabled:cursor-not-allowed disabled:bg-gray-100': true, 'border-red-400': form.errors.alamat_lengkap }" v-model="form.alamat_lengkap" :disabled="form.processing" />
          <span v-if="form.errors.alamat_lengkap" class="text-red-400 italic">{{ form.errors.alamat_lengkap }}</span>
        </div>
      </div> -->

      <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-6">
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Status <span class="text-red-500">*</span></span>
          <select-search
            clearable
            disable-search
            :class="{ 'field': true, 'field-error': form.errors.status }"
            v-model="form.status"
            :disabled="form.processing"
            :options="statusOptions">
          </select-search>
          <span v-if="form.errors.status" class="field-message">{{ form.errors.status }}</span>
        </div>
        <div class="flex-1 flex flex-col space-y-2">
          <span class="field-label">Unit <span class="text-red-500">*</span></span>
          <select-search
            clearable
            :class="{ 'field': true, 'field-error': form.errors.ruangan }"
            v-model="form.ruangan"
            :disabled="form.processing"
            :options="ruanganOptions">
          </select-search>
          <span v-if="form.errors.ruangan" class="field-message">{{ form.errors.ruangan }}</span>
          <input type="hidden" v-model="showRuanganLabel">
        </div>
      </div>

      <div class="pt-5 border-t border-gray-200">
        <label class="flex items-start gap-3 cursor-pointer">
          <input type="checkbox" class="w-5 h-5 text-blue-600 border-gray-400 rounded form-tick" v-model="form.is_kepala_unit" :disabled="form.processing">
          <span>
            <span class="field-label">Kepala unit, penanda tangan TTE nota dinas</span>
            <span class="block mt-0.5 text-gray-600">Satu unit hanya punya satu kepala. Nama lengkap akun ini tercetak di surat.</span>
          </span>
        </label>
        <span v-if="form.errors.is_kepala_unit" class="block mt-2 field-message">{{ form.errors.is_kepala_unit }}</span>

        <div v-if="form.is_kepala_unit" class="grid gap-5 mt-5 md:grid-cols-3">
          <div v-for="isian in isianKepala" :key="isian.nama">
            <label :for="isian.nama" class="field-label">{{ isian.label }} <span class="text-red-500">*</span></label>
            <input :id="isian.nama" type="text" maxlength="255" :class="{ 'field mt-1': true, 'field-error': form.errors[isian.nama] }" v-model="form[isian.nama]" :placeholder="isian.contoh" :disabled="form.processing">
            <span v-if="form.errors[isian.nama]" class="block mt-1 field-message">{{ form.errors[isian.nama] }}</span>
          </div>
        </div>
      </div>

      <div class="flex flex-row justify-end gap-3 pt-2">
        <Link class="btn-ui btn-ghost" :href="route('admin.data-master.karyawan.index')" :disabled="form.processing">
          Kembali
        </Link>
        <button type="submit" class="btn-ui btn-main" :disabled="form.processing">
          Simpan
        </button>
      </div>
    </div>
  </form>
</template>

<script>
  import { ref, onMounted, computed, watch } from 'vue';
  import { useForm, Link } from '@inertiajs/inertia-vue3';
  import SelectSearch from '@/Components/Select/SelectSearch.vue';
  import InputPassword from '@/Components/Input/Password.vue';
  import InputDate from '@/Components/Input/Date.vue';
  import InputPhoneNumber from '@/Components/Input/PhoneNumber.vue';
  import PreviewImage from '@/Components/Image/Preview.vue';

  export default {
    name: 'MasterKaryawanForm',
    components: {
      SelectSearch,
      InputPassword,
      InputDate,
      InputPhoneNumber,
      PreviewImage,
      Link
    },
    props: {
      httpMethod: {
        type: String,
        default: () => 'post',
        validator(value) {
          return ['get', 'post', 'put', 'patch', 'delete'].includes(value);
        }
      },
      actionUri: {
        type: String,
        default: () => ''
      },
      karyawan: {
        type: Object,
        default: () => null
      },
      daftarUnit: {
        type: Array,
        default: () => []
      },
      jabatan: {
        type: Array,
        default: () => []
      }
    },
    setup (props) {
      const statusOptions = ref([
        {
          label: 'Aktif',
          value: '1'
        },
        {
          label: 'Tidak Aktif',
          value: '0'
        }
      ]);

      const ruanganOptions = computed(() => props.daftarUnit.map((unit) => ({ label: unit, value: unit })));

      const form = useForm({
        nama_lengkap: '',
        tanggal_lahir: '',
        nomor_hp: '',
        username: '',
        email: '',
        password: '',
        password_confirmation: '',
        nik: '',
        ektp: '',
        alamat_lengkap: '',
        ruangan: '',
        jabatan_id: '',
        status: '',
        is_kepala_unit: false,
        nama_unit_kop: '',
        jabatan_ttd: '',
        pangkat_nrp: '',
      })

      const isianKepala = [
        { nama: 'nama_unit_kop', label: 'Nama unit di kop surat', contoh: 'Instalasi Rawat Jalan' },
        { nama: 'jabatan_ttd', label: 'Jabatan', contoh: 'Kepala Instalasi Rawat Jalan' },
        { nama: 'pangkat_nrp', label: 'Pangkat dan NRP/NIP', contoh: 'Letkol Ckm NRP ...' },
      ]

      const image_path = ref('')

      onMounted(() => {
        if (props.karyawan) {
          form.nama_lengkap = props.karyawan.nama_lengkap
          form.tanggal_lahir = props.karyawan.tanggal_lahir
          form.nomor_hp = props.karyawan.nomor_hp
          form.username = props.karyawan.username
          form.email = props.karyawan.email
          form.password = ''
          form.password_confirmation = ''
          form.nik = props.karyawan.nik
          form.ruangan = _.toString(props.karyawan.ruangan)
          form.ektp = ''
          image_path.value = props.karyawan.ektp_path
          form.alamat_lengkap = props.karyawan.alamat_lengkap
          form.jabatan_id = _.toString(props.karyawan.jabatan_id)
          form.status = props.karyawan.status ? '1' : '0'
          form.is_kepala_unit = !!Number(props.karyawan.is_kepala_unit)
          form.nama_unit_kop = props.karyawan.nama_unit_kop || ''
          form.jabatan_ttd = props.karyawan.jabatan_ttd || ''
          form.pangkat_nrp = props.karyawan.pangkat_nrp || ''
        }
      })

      // Nama unit di kop mengikuti unit yang dipilih, selama belum diketik sendiri
      watch(() => [form.ruangan, form.is_kepala_unit], ([ruangan, kepala], [ruanganLama]) => {
        if (kepala && (!form.nama_unit_kop || form.nama_unit_kop === ruanganLama)) {
          form.nama_unit_kop = ruangan
        }
      })

      const showJabatanLabel = computed(() => {
          if (form.jabatan_id) {
              let data = _.filter(props.jabatan, jabatan => jabatan.value == form.jabatan_id);
              return data[0].tipe_user;
          }
      })

      // const showRuanganLabel = computed(() => {
      //     if (form.ruangan) {
      //         let data = _.filter(props.ruangan, karyawan => ruangan.value == form.ruangan);
      //         return data[0].tipe_user;
      //     }
      // })

      function submit() {
        form.transform((data) => ({
          ...data,
          ektp: form.ektp,
          is_kepala_unit: form.is_kepala_unit ? 1 : 0,
          _method: props.httpMethod,
        })).post(props.actionUri)
      }

      function onFileChange(evt) {
          let files = evt.target.files || evt.dataTransfer.files;
          if (!files.length)
            return;
          form.ektp = files[0]
          image_path.value = URL.createObjectURL(files[0])
      }

      return {
        statusOptions,
        isianKepala,
        form,
        image_path,
        submit,
        onFileChange,
        showJabatanLabel,
        ruanganOptions,
      }
    }
  }
</script>