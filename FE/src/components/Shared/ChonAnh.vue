<template>
  <div class="vds-pick-wrap">
  <label
    class="vds-pick"
    :class="{ 'has-file': !!fileName, 'is-compact': compact, 'is-disabled': disabled }"
    :for="inputId"
    :title="compact ? (fileName || placeholder) : null"
  >
    <input
      :id="inputId"
      class="vds-pick-input"
      type="file"
      :accept="accept"
      :required="required"
      :disabled="disabled"
      :aria-label="ariaLabel || placeholder"
      @change="onChange"
    />
    <span class="vds-pick-thumb" aria-hidden="true">
      <img v-if="preview" :src="preview" alt="" />
      <Paperclip v-else-if="compact" :size="16" />
      <ImagePlus v-else :size="18" />
    </span>
    <span v-if="!compact" class="vds-pick-text">
      <span class="vds-pick-name">{{ fileName || placeholder }}</span>
      <span class="vds-pick-hint">{{ fileName ? 'Bấm để chọn ảnh khác' : hint }}</span>
    </span>
  </label>
  </div>
</template>

<script>
import { ImagePlus, Paperclip } from 'lucide-vue-next'

let seq = 0

// Ô chọn ảnh dùng chung: thay nút "Choose File" mặc định của trình duyệt,
// có xem trước ảnh. Phát lại đúng sự kiện change gốc để code cũ dùng $event.target.files.
export default {
  name: 'ChonAnh',
  components: { ImagePlus, Paperclip },
  props: {
    id: { type: String, default: '' },
    accept: { type: String, default: 'image/*' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Chọn ảnh' },
    hint: { type: String, default: 'JPG hoặc PNG, tối đa 5MB' },
    ariaLabel: { type: String, default: '' },
  },
  emits: ['change'],
  data() {
    seq += 1
    return { fileName: '', preview: '', autoId: `vds-pick-${seq}` }
  },
  computed: {
    inputId() {
      return this.id || this.autoId
    },
  },
  beforeUnmount() {
    this.revoke()
  },
  methods: {
    revoke() {
      if (this.preview) URL.revokeObjectURL(this.preview)
      this.preview = ''
    },
    onChange(event) {
      const file = event.target.files?.[0]
      this.revoke()
      this.fileName = file?.name || ''
      if (file && file.type.startsWith('image/')) this.preview = URL.createObjectURL(file)
      this.$emit('change', event)
      // Nơi dùng có thể từ chối tệp (quá 5MB...) bằng cách xóa giá trị ô nhập
      if (!event.target.files?.length) this.reset()
    },
    reset() {
      this.revoke()
      this.fileName = ''
      const input = this.$el?.querySelector?.('input')
      if (input) input.value = ''
    },
  },
}
</script>

<style scoped>
.vds-pick-wrap {
  min-width: 0;
}

.vds-pick-wrap .vds-pick {
  margin: 0;
  font-weight: 400;
}

.vds-pick {
  position: relative;
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  min-height: 56px;
  padding: 8px 12px 8px 8px;
  border: 1px dashed var(--vds-border-strong);
  border-radius: var(--vds-radius-md);
  background: var(--vds-surface);
  cursor: pointer;
  transition: border-color 140ms var(--vds-ease), background-color 140ms var(--vds-ease);
}

.vds-pick:hover {
  border-color: var(--vds-primary);
  background: var(--vds-surface-raised);
}

.vds-pick.has-file {
  border-style: solid;
}

.vds-pick:focus-within {
  outline: 2px solid var(--vds-primary);
  outline-offset: 2px;
}

.vds-pick.is-disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.vds-pick-input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: inherit;
}

.vds-pick-thumb {
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  display: grid;
  place-items: center;
  border-radius: 6px;
  background: var(--vds-surface-raised);
  color: var(--vds-text-muted);
  overflow: hidden;
}

.vds-pick-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.vds-pick-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.vds-pick-name {
  font-size: 14px;
  color: var(--vds-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-pick-hint {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-pick.is-compact {
  width: 36px;
  min-height: 36px;
  height: 36px;
  padding: 0;
  justify-content: center;
  border-style: solid;
}

.vds-pick.is-compact .vds-pick-thumb {
  width: 28px;
  height: 28px;
  background: transparent;
}
</style>
