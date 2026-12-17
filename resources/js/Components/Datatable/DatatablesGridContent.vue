<template>
  <div v-if="visible" class="grid items-start gap-3 grid-cols-3">
    <slot :name="'grid.content.header.' + uniqid" :label="label">
      <span class="text-gray-600 col-span-1">
        {{ label }}
      </span>
    </slot>
    <span :class="gridClass" :style="styles">
      <slot :name="'grid.content.body.' + uniqid" :row="row" :value="fieldValue(row)">
        {{ fieldValue(row) }}
      </slot>
    </span>
  </div>
</template>

<script>
export default {
  name: 'DatatablesGridContent',
  props: {
    uniqid: { type: String, required: true },
    label: { type: String, required: true },
    field: {
      type: [String, Function],
      default: (row) => row.id
    },
    visible: { type: Boolean, default: () => true },
    align: {
      default: () => 'left',
      validator(value) {
        return ['left', 'center', 'right'].includes(value);
      }
    },
    format: {
      type: Function,
      default: (val, row) => `${val}` // eslint-disable-line
    },
    classes: [Array, String, Object],
    styles: [Array, String, Object],
    row: { type: Object, required: true },
  },
  computed: {
    cellClass() {
      let newClass = this.initClass(this.classes);
      return newClass;
    },
    gridClass() {
      // Di kartu (ponsel) isi selalu rata kiri tanpa jarak sel tabel
      return 'col-span-2 font-medium text-gray-900 break-words';
    }
  },
  methods: {
    formatValue(value, row) {
      return this.format(value, row);
    },
    fieldValue(row) {
      let value = _.isFunction(this.field) ? this.field(row) : row[this.field];
      return this.formatValue(value, row);
    },
    initClass(classObject) {
      return this.setupClass(classObject);
    },
    setupClass (params) {
      if (_.isString(params) || _.isArray(params)) {
        params = _.isString(params) ? _.split(params, ' ') : params;
        return _.reduce(params, (obj, input) => ({ ...obj, [input]: true }), {});
      }
      return params;
    }
  }
}
</script>