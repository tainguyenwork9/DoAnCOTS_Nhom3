<template>
  <section class="vds-narrow-page">
    <div class="vds-card p-4">
      <h1 class="vds-page-h1 mb-2">Đánh giá chuyến đi</h1>
      <p class="vds-page-sub mb-4">Nhận xét của bạn giúp chủ xe và người thuê sau</p>

      <form @submit.prevent="submit">
        <div class="mb-3">
          <label class="vds-field-label">Mức độ hài lòng</label>
          <div class="vds-star-row" role="radiogroup" aria-label="Số sao">
            <button
              v-for="value in 5"
              :key="value"
              type="button"
              class="vds-star-btn"
              :class="{ active: value <= form.so_sao }"
              role="radio"
              :aria-checked="value === form.so_sao"
              :aria-label="`${value} sao`"
              :title="`${value} sao`"
              @click="form.so_sao = value"
            >
              <Star :size="24" :fill="value <= form.so_sao ? 'currentColor' : 'none'" />
            </button>
            <span class="vds-tabular ms-2 text-muted">{{ form.so_sao ? `${form.so_sao}/5 sao` : 'Chưa chọn số sao' }}</span>
          </div>
        </div>

        <div class="mb-4">
          <label class="vds-field-label" for="comment">Nhận xét chi tiết</label>
          <textarea
            id="comment"
            v-model="form.nhan_xet"
            class="vds-input w-100"
            rows="4"
            maxlength="2000"
            placeholder="Xe sạch sẽ, giao nhận đúng giờ..."
          />
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="vds-btn-primary">Gửi đánh giá</button>
          <router-link to="/don-thue" class="vds-btn-secondary">Quay lại</router-link>
        </div>
      </form>
    </div>
  </section>
</template>

<script>
import { Star } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'

export default {
  name: 'DanhGiaXe',
  components: { Star },
  mixins: [toastMixin],
  data() {
    return { form: { so_sao: 0, nhan_xet: '' } }
  },
  methods: {
    async submit() {
      if (!this.form.so_sao) return this.toastError('Vui lòng chọn số sao')
      try {
        await api.post(`/don-dat-xe/${this.$route.params.donId}/danh-gia`, this.form)
        this.toastSuccess('Cảm ơn bạn đã đánh giá')
        this.$router.push('/don-thue')
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-narrow-page {
  max-width: 680px;
  margin: 0 auto;
}

.vds-field-label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 6px;
}

.vds-star-row {
  display: flex;
  align-items: center;
  gap: 6px;
}

.vds-star-btn {
  border: none;
  background: transparent;
  color: var(--vds-border);
  padding: 2px;
  cursor: pointer;
}

.vds-star-btn.active {
  color: var(--vds-warning);
}
</style>
