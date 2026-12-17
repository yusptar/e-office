<template>
	<form>
		<div class="flex flex-col space-y-5">
			<table class="data-table">
			  <thead>
				<tr>
				  <th class="px-3 py-3 text-left">User Name</th>
				  <th class="px-3 py-3 text-left">Group User</th>
				  <th class="px-3 py-3 text-left">Activity</th>
				  <th class="px-3 py-3 text-left">Date</th>
				</tr>
			  </thead>
			  <tbody>
				<tr class="whitespace-nowrap">
				  <td class="px-3 py-3 text-left">{{ form.nama_user }}</td>
				  <td class="px-3 py-3 text-left">{{ form.nama_jabatan }}</td>
				  <td class="px-3 py-3 text-left">{{ form.aktivitas }}</td>
				  <td class="px-3 py-3 text-left">{{ form.tanggal }}</td>
				</tr>
			  </tbody>
			</table>

			<div v-if="form.detail.length > 0 || Object.keys(form.detail).length > 0" class="pt-8">
				<span class="text-lg font-bold text-gray-900">Detail Data</span>
				<table class="mt-3 data-table border-t border-b border-gray-200">
				  <tbody>
					<tr v-for="(element, index) in form.detail">
					  <td class="py-3 pr-4 text-gray-600" align="left" width="30%" v-if="showNotId(index) && element" style="text-transform: capitalize;">{{ changeFormatKey(index) }}</td>
					  <td class="py-3 font-medium text-gray-900" align="left" v-if="showNotId(index) && element">{{ element }}</td>
					</tr>
				  </tbody>
				</table>
			</div>

			<div v-if="form.changes.length > 0 || Object.keys(form.changes).length > 0" class="pt-8">
				<span class="text-lg font-bold text-gray-900">Perubahan Data</span>
				<table class="mt-3 data-table border-t border-b border-gray-200">
				  <tbody>
					<tr v-for="(element, index) in form.changes">
					  <td class="py-3 pr-4 text-gray-600" align="left" width="30%" v-if="showNotId(index) && element" style="text-transform: capitalize;">{{ changeFormatKey(index) }}</td>
					  <td class="py-3 font-medium text-gray-900" align="left" v-if="showNotId(index) && element">{{ element }}</td>
					</tr>
				  </tbody>
				</table>
			</div>

			<div class="flex flex-row justify-end gap-3 pt-2 pt-5">
				<a :href="route('admin.log-activity.index')" class="btn-ui btn-ghost">
					Kembali
				</a>
			</div>
		</div>
	</form>
</template>

<script>
	import { onMounted } from 'vue';
	import { useForm } from '@inertiajs/inertia-vue3';

	export default {
		name: 'LogActivityForm',
		components: {},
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
			logActivity: {
			  type: Object,
			  default: () => null
			},
		},
		methods:{
			showNotId(key) {
				return (!_.includes(key, '_at') && key != 'id' && !_.includes(key, '_by') && key != 'slug');
			},
			changeFormatKey(key) {
				return key.replace(/_/g, ' ');
			}
		},
		setup (props) {
			const form = useForm({
				nama_user: '',
				nama_jabatan: '',
				nama_regional: '',
				aktivitas: '',
				tanggal: '',
				properties: [],
				changes: [],
				detail: [],
			})
			onMounted(() => {
				if (props.logActivity) {
					form.nama_user = props.logActivity.causer.nama_lengkap;
					form.nama_jabatan = props.logActivity.causer.jabatan.nama_jabatan;
					form.nama_regional = props.logActivity.causer.regional ? props.logActivity.causer.regional.nama_regional : '-';
					form.aktivitas = props.logActivity.description;
					form.properties = props.logActivity.properties[0];
					form.tanggal = props.logActivity.created_date;
					form.changes = form.properties['changes'];
					form.detail = form.properties['attributes'];
				}
			})
			return {
				form,
		  }
		}
  }
</script>