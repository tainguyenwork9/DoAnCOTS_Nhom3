<template>
  <section class="vds-owner-page">
    <div class="vds-owner-head">
      <div>
        <h1 class="vds-page-h1">Cài đặt giá thuê động</h1>
        <p v-if="vehicle" class="vds-page-sub vds-price-vehicle">
          <strong>{{ vehicle.hang_xe }} {{ vehicle.dong_xe }}</strong>
          <span v-if="vehicle.bien_so" class="vds-plate">{{ vehicle.bien_so }}</span>
          <span v-if="vehicle.loai_xe?.ten">· {{ vehicle.loai_xe.ten }}</span>
        </p>
        <p v-else class="vds-page-sub">Giá theo giờ, theo ngày và phụ thu giờ cao điểm, cuối tuần, ngày lễ</p>
      </div>
      <router-link class="vds-btn-secondary" to="/chu-xe/xe">
        <ArrowLeft :size="15" />
        <span>Quay lại đội xe</span>
      </router-link>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />

    <form v-else class="vds-card p-4" novalidate @submit.prevent="save">
      <div class="vds-two-col">
        <div class="vds-field">
          <label class="vds-label" for="hourly">Giá theo giờ (VND)</label>
          <input id="hourly" v-model.number="form.gia_theo_gio" class="vds-input w-100 vds-tabular" type="number" :min="floorPrice" required />
          <small v-if="floorPrice" class="vds-hint">Giá sàn của loại xe: {{ money(floorPrice) }}/giờ</small>
        </div>
        <div class="vds-field">
          <label class="vds-label" for="daily">Giá theo ngày (VND)</label>
          <input id="daily" v-model.number="form.gia_theo_ngay" class="vds-input w-100 vds-tabular" type="number" min="0" required />
        </div>
      </div>

      <div class="vds-three-col mt-3">
        <div class="vds-field">
          <label class="vds-label" for="peak">Cao điểm 17h–20h (%)</label>
          <input id="peak" v-model.number="form.phu_thu_gio_cao_diem" class="vds-input w-100 vds-tabular" type="number" min="0" max="100" />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="weekend">Cuối tuần (%)</label>
          <input id="weekend" v-model.number="form.phu_thu_cuoi_tuan" class="vds-input w-100 vds-tabular" type="number" min="0" max="100" />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="holiday">Ngày lễ (%)</label>
          <input id="holiday" v-model.number="form.phu_thu_ngay_le" class="vds-input w-100 vds-tabular" type="number" min="0" max="100" />
        </div>
      </div>

      <div class="vds-two-col mt-3">
        <div class="vds-field">
          <label class="vds-label" for="late">Phí trễ mỗi giờ (VND)</label>
          <input id="late" v-model.number="form.phi_tre_moi_gio" class="vds-input w-100 vds-tabular" type="number" min="0" />
        </div>
      </div>

      <div class="vds-price-summary vds-tabular">
        <span>Giá tham khảo một ngày</span>
        <strong>{{ money(form.gia_theo_ngay) }}</strong>
      </div>
      <div class="vds-price-preview vds-tabular">
        <span>Giá xem trước một giờ (tính theo từng giờ, áp mức phụ thu cao nhất):</span>
        <span>Giờ thường <strong>{{ money(form.gia_theo_gio) }}</strong></span>
        <span>Cao điểm <strong>{{ money(hourWith(form.phu_thu_gio_cao_diem)) }}</strong></span>
        <span>Cuối tuần <strong>{{ money(hourWith(form.phu_thu_cuoi_tuan)) }}</strong></span>
        <span>Ngày lễ <strong>{{ money(hourWith(form.phu_thu_ngay_le)) }}</strong></span>
      </div>

      <div class="vds-form-actions">
        <router-link class="vds-btn-secondary" to="/chu-xe/xe">Hủy</router-link>
        <button type="submit" class="vds-btn-primary" :disabled="saving">
          {{ saving ? 'Đang lưu...' : 'Lưu bảng giá' }}
        </button>
      </div>
    </form>
  </section>
</template>

<script>
import { ArrowLeft } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import { formatCurrency } from '../../../utils/vehicleHelpers'

export default {
  name: 'CaiDatGiaThue',
  components: { ArrowLeft, StateBox },
  mixins: [toastMixin],
  data() {
    return {
      loading: true,
      saving: false,
      vehicle: null,
      floorPrice: 0,
      form: { gia_theo_gio: 0, gia_theo_ngay: 0, phu_thu_gio_cao_diem: 0, phu_thu_cuoi_tuan: 0, phu_thu_ngay_le: 0, phi_tre_moi_gio: 0 },
    }
  },
  async mounted() {
    try {
      const { data } = await api.get(`/xe/${this.$route.params.id}`)
      this.vehicle = data.data || null
      const bangGia = data.data?.bang_gia || {}
      Object.keys(this.form).forEach((key) => {
        if (bangGia[key] !== undefined && bangGia[key] !== null) this.form[key] = Number(bangGia[key])
      })
      const loaiXe = data.data?.loai_xe
      if (loaiXe) this.floorPrice = Math.ceil(Number(loaiXe.gia_nen || 0) * Number(loaiXe.he_so_gia_san || 1))
    } catch (error) {
      this.handleApiError(error)
    } finally {
      this.loading = false
    }
  },
  methods: {
    async save() {
      if (this.saving) return
      this.saving = true
      try {
        await api.put(`/chu-xe/xe/${this.$route.params.id}/gia`, this.form)
        this.toastSuccess('Đã lưu bảng giá')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.saving = false
      }
    },
    money(value) {
      return formatCurrency(value)
    },
    hourWith(percent) {
      return Math.round(Number(this.form.gia_theo_gio || 0) * (1 + Number(percent || 0) / 100))
    },
  },
}
</script>

<style scoped>
.vds-hint {
  display: block;
  margin-top: 4px;
  color: var(--vds-text-secondary);
}

.vds-price-preview {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 16px;
  margin-top: 10px;
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-owner-page {
  max-width: 860px;
  margin: 0 auto;
}

.vds-two-col {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.vds-price-vehicle {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.vds-three-col {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 16px;
  align-items: end;
}

.vds-three-col .vds-field {
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  height: 100%;
}

.vds-label {
  display: block;
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 6px;
}

.vds-price-summary {
  margin-top: 20px;
  padding: 12px 16px;
  border-radius: 10px;
  background: var(--vds-primary-soft);
  color: var(--vds-primary);
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 14px;
}

.vds-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--vds-border);
}

@media (max-width: 767px) {
  .vds-two-col,
  .vds-three-col {
    grid-template-columns: 1fr;
  }
}
</style>
