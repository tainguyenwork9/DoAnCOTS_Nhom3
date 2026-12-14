<template>
  <section class="vds-owner-page">
    <div class="vds-owner-head">
      <div>
        <h1 class="vds-page-h1">Bàn giao &amp; Nhận lại xe</h1>
        <p class="vds-page-sub">Biên bản số km, nhiên liệu và ảnh thực tế mỗi lần giao, nhận xe</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadOrders">
        <RefreshCw :size="15" />
        <span>Làm mới</span>
      </button>
    </div>

    <div class="vds-tabs-bar" role="tablist">
      <button type="button" class="vds-tab-btn" :class="{ active: tab === 'handoff' }" @click="tab = 'handoff'">
        Bàn giao xe (Check-in)
      </button>
      <button type="button" class="vds-tab-btn" :class="{ active: tab === 'return' }" @click="tab = 'return'">
        Nhận lại xe (Check-out)
      </button>
    </div>

    <form class="vds-card p-4" @submit.prevent="submit">
      <div class="vds-field mb-3">
        <label class="vds-label" for="booking">Đơn thuê đủ điều kiện</label>
        <select id="booking" v-model="form.donId" class="vds-select w-100" required>
          <option value="" disabled>
            {{ eligibleOrders.length ? 'Chọn đơn thuê cần xử lý' : 'Hiện chưa có đơn thuê phù hợp ở trạng thái này' }}
          </option>
          <option v-for="item in eligibleOrders" :key="item.id" :value="item.id">
            {{ item.ma_don }} · {{ item.xe?.hang_xe }} {{ item.xe?.dong_xe }} · {{ item.xe?.bien_so }}
          </option>
        </select>
      </div>

      <div class="vds-three-col">
        <div class="vds-field">
          <label class="vds-label" for="km">Số km hiện tại</label>
          <input id="km" v-model.number="form.so_km" class="vds-input w-100 vds-tabular" type="number" min="0" required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="fuel">Mức nhiên liệu (%)</label>
          <input id="fuel" v-model.number="form.muc_nhien_lieu" class="vds-input w-100 vds-tabular" type="number" min="0" max="100" required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="fee">Phụ phí phát sinh (VND)</label>
          <input id="fee" v-model.number="form.phu_phi" class="vds-input w-100 vds-tabular" type="number" min="0" />
        </div>
      </div>

      <p class="vds-label mt-3 mb-1">Ảnh 4 góc xe lúc {{ tab === 'handoff' ? 'bàn giao' : 'nhận lại' }} (tối đa 5MB/ảnh)</p>
      <div class="vds-photo-grid">
        <div v-for="goc in angles" :key="goc.key" class="vds-field">
          <label class="vds-label" :for="`photo-${goc.key}`">{{ goc.label }}</label>
          <ChonAnh
            :id="`photo-${goc.key}`"
            :key="`${tab}-${form.donId}-${goc.key}`"
            :placeholder="`Chọn ${goc.label.toLowerCase()}`"
            @change="photos[goc.key] = $event.target.files?.[0] || null"
          />
        </div>
      </div>

      <div class="vds-field mt-3">
        <label class="vds-label" for="notes">Ghi chú tình trạng xe</label>
        <textarea id="notes" v-model="form.ghi_chu" class="vds-input w-100" rows="3" placeholder="Ghi nhận vết xước, mức xăng/pin, giấy tờ kèm theo..." />
      </div>

      <div class="vds-form-actions">
        <button type="button" class="vds-btn-danger" :disabled="submitting || !form.donId" @click="reportDispute">
          Báo tranh chấp
        </button>
        <button type="submit" class="vds-btn-primary" :disabled="submitting || !form.donId">
          {{ submitting ? 'Đang xử lý...' : (tab === 'handoff' ? 'Lập biên bản bàn giao' : 'Xác nhận nhận lại xe') }}
        </button>
      </div>
    </form>
  </section>
</template>

<script>
import { RefreshCw } from 'lucide-vue-next'
import api from '../../../api'
import ChonAnh from '../../Shared/ChonAnh.vue'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import { formatCurrency } from '../../../utils/vehicleHelpers'

export default {
  name: 'BanGiaoXe',
  components: { ChonAnh, RefreshCw },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      tab: 'handoff',
      submitting: false,
      orders: [],
      angles: [
        { key: 'truoc', label: 'Ảnh phía trước' },
        { key: 'sau', label: 'Ảnh phía sau' },
        { key: 'trai', label: 'Ảnh bên trái' },
        { key: 'phai', label: 'Ảnh bên phải' },
      ],
      photos: { truoc: null, sau: null, trai: null, phai: null },
      form: { donId: '', so_km: 0, muc_nhien_lieu: 100, phu_phi: 0, ghi_chu: '' },
    }
  },
  computed: {
    eligibleOrders() {
      return this.orders.filter((item) => (this.tab === 'handoff'
        ? item.trang_thai === 'da_duyet'
        : item.trang_thai === 'dang_thue'))
    },
  },
  watch: {
    tab() { this.form.donId = '' },
    'form.donId'() { this.photos = { truoc: null, sau: null, trai: null, phai: null } },
  },
  mounted() {
    this.loadOrders()
    this.listenMyBookings(() => this.loadOrders())
  },
  methods: {
    async loadOrders() {
      try {
        const { data } = await api.get('/don-dat-xe/chu-xe')
        const list = Array.isArray(data?.data) ? data.data : (data?.data?.data || [])
        this.orders = list
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async submit() {
      if (this.submitting || !this.form.donId) return
      const chosen = this.angles.map((goc) => this.photos[goc.key]).filter(Boolean)
      if (chosen.length !== 4) {
        this.toastError('Vui lòng tải đủ 4 ảnh các góc xe')
        return
      }
      this.submitting = true
      const payload = new FormData()
      payload.append('so_km', this.form.so_km)
      payload.append('muc_nhien_lieu', this.form.muc_nhien_lieu)
      payload.append('phu_phi', this.form.phu_phi)
      payload.append('ghi_chu', this.form.ghi_chu)
      chosen.forEach((photo) => payload.append('anh[]', photo))
      try {
        const endpoint = this.tab === 'handoff' ? 'ban-giao' : 'nhan-lai'
        const { data } = await api.post(`/don-dat-xe/${this.form.donId}/${endpoint}`, payload)
        this.toastSuccess(this.tab === 'handoff' ? 'Đã lập biên bản bàn giao' : `Chi phí cuối: ${formatCurrency(data.data.chi_phi_cuoi)}`)
        this.form.donId = ''
        await this.loadOrders()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.submitting = false
      }
    },
    async reportDispute() {
      const lyDo = window.prompt('Nhập lý do tranh chấp')
      if (lyDo === null) return
      try {
        await api.post(`/don-dat-xe/${this.form.donId}/tranh-chap`, { ly_do: lyDo })
        this.toastSuccess('Đã gửi báo cáo tranh chấp')
        this.form.donId = ''
        await this.loadOrders()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-photo-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 16px;
}

@media (max-width: 575px) {
  .vds-photo-grid {
    grid-template-columns: 1fr;
  }
}

.vds-owner-page {
  max-width: 920px;
  margin: 0 auto;
}

.vds-tabs-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.vds-tab-btn {
  padding: 8px 16px;
  border-radius: 8px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.vds-tab-btn.active {
  background: var(--vds-primary-soft);
  color: var(--vds-primary);
  border-color: var(--vds-primary);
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

.vds-form-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--vds-border);
}

@media (max-width: 767px) {
  .vds-three-col {
    grid-template-columns: 1fr;
  }
}
</style>
