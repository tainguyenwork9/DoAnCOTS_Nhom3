<template>
  <section class="vds-detail-page">
    <div class="vds-breadcrumb-bar">
      <router-link to="/" class="vds-back-link">
        <ArrowLeft :size="16" />
        <span>Quay lại bản đồ tìm xe</span>
      </router-link>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />

    <div v-else-if="vehicle" class="vds-detail-grid">
      <!-- Left: Gallery & Specs & Reviews -->
      <div class="vds-detail-main">
        <div class="vds-card vds-gallery-card">
          <img
            class="vds-hero-photo"
            :src="activePhoto"
            :alt="`${vehicle.hang_xe} ${vehicle.dong_xe}`"
            @error="onImageError($event, vehicle)"
          />
          <div v-if="galleryPhotos.length > 1" class="vds-thumb-strip">
            <button
              v-for="(imgUrl, idx) in galleryPhotos"
              :key="idx"
              type="button"
              class="vds-thumb-btn"
              :class="{ active: activePhoto === imgUrl }"
              @click="selectedPhoto = imgUrl"
            >
              <img :src="imgUrl" alt="Ảnh xe" loading="lazy" @error="onImageError($event, vehicle)" />
            </button>
          </div>
        </div>

        <div class="vds-card vds-info-card">
          <div class="vds-info-head">
            <div>
              <span class="vds-type-tag">{{ categoryLabel }}</span>
              <h1 class="vds-vehicle-h1">{{ vehicle.hang_xe }} {{ vehicle.dong_xe }}</h1>
              <p class="vds-vehicle-meta vds-tabular">
                <span class="vds-plate is-lg">{{ vehicle.bien_so }}</span>
                <span>Đời {{ vehicle.nam_san_xuat || '—' }}</span>
                <span>Trạm {{ vehicle.tram?.ten || 'Đà Nẵng' }}</span>
              </p>
            </div>
            <StatusBadge :status="vehicle.trang_thai" />
          </div>

          <p v-if="vehicle.mo_ta" class="vds-vehicle-desc">{{ vehicle.mo_ta }}</p>

          <div class="vds-specs-grid vds-tabular">
            <div class="vds-spec-box">
              <span>Số chỗ</span>
              <strong>{{ specs.seats }} chỗ</strong>
            </div>
            <div class="vds-spec-box">
              <span>Truyền động</span>
              <strong>{{ specs.transmission }}</strong>
            </div>
            <div class="vds-spec-box">
              <span>Nhiên liệu</span>
              <strong>{{ specs.fuel }}</strong>
            </div>
            <div class="vds-spec-box">
              <span>Trạm nhận xe</span>
              <strong>{{ vehicle.tram?.ten || 'Đà Nẵng' }}</strong>
            </div>
          </div>
        </div>

        <div class="vds-card vds-reviews-card">
          <h2 class="vds-sec-title">Đánh giá từ khách hàng ({{ reviews.length }})</h2>
          <StateBox
            v-if="!reviews.length"
            variant="empty"
            title="Chưa có đánh giá"
            description="Chưa có nhận xét nào cho phương tiện này"
          />
          <div v-else class="vds-review-list">
            <article v-for="review in reviews" :key="review.id" class="vds-review-item">
              <div class="vds-review-top">
                <strong>{{ review.nguoi_dung?.ten || 'Khách thuê' }}</strong>
                <span class="vds-stars vds-tabular">
                  <Star :size="13" fill="currentColor" />
                  <span>{{ review.so_sao || 5 }}/5</span>
                </span>
              </div>
              <p class="vds-review-text">{{ review.nhan_xet }}</p>
            </article>
          </div>
        </div>
      </div>

      <!-- Right: Concurrency-Safe Booking Panel -->
      <aside class="vds-detail-aside">
        <div class="vds-card vds-booking-card">
          <div class="vds-price-banner vds-tabular">
            <div>
              <span class="vds-price-label">Giá thuê tham khảo</span>
              <strong class="vds-price-val">{{ formatCurrency(vehicle.bang_gia?.gia_theo_ngay || vehicle.gia_ngay) }}</strong>
              <span class="vds-price-unit">/ngày</span>
            </div>
            <StatusBadge :status="vehicle.trang_thai" />
          </div>

          <StateBox
            v-if="bookingConflict"
            variant="conflict"
            class="mb-3"
            description="Phương tiện này vừa được người khác đặt. Bạn có thể lựa chọn một phương tiện khác gần đây."
          >
            <template #actions>
              <router-link to="/" class="vds-btn-primary vds-btn-sm">
                Tìm phương tiện khác gần đây
              </router-link>
            </template>
          </StateBox>

          <form @submit.prevent="datXe">
            <div class="vds-form-group">
              <label for="pickup">Thời gian nhận xe</label>
              <input
                id="pickup"
                v-model="thoiGianNhan"
                class="vds-input w-100 vds-tabular"
                type="datetime-local"
                required
                @change="xemBaoGia"
              />
            </div>

            <div class="vds-form-group">
              <label for="return">Thời gian trả xe</label>
              <input
                id="return"
                v-model="thoiGianTra"
                class="vds-input w-100 vds-tabular"
                type="datetime-local"
                required
                @change="xemBaoGia"
              />
            </div>

            <div class="vds-quote-box vds-tabular">
              <div class="vds-quote-row">
                <span>Chi phí dự kiến</span>
                <strong>{{ formatCurrency(baoGia?.chi_phi_du_kien || vehicle.bang_gia?.gia_theo_ngay) }}</strong>
              </div>
              <div v-if="baoGia?.tien_coc" class="vds-quote-row">
                <span>Tiền cọc giữ chỗ (30% chi phí dự kiến)</span>
                <strong>{{ formatCurrency(baoGia.tien_coc) }}</strong>
              </div>
              <p class="vds-concurrency-note">
                Xe được giữ chỗ trong 10 phút sau khi bạn xác nhận đặt
              </p>
            </div>

            <div v-if="busySlots.length" class="vds-busy-slots">
              <span class="vds-busy-title">Lịch đã có người đặt</span>
              <ul>
                <li
                  v-for="slot in busySlots"
                  :key="slot.id"
                  class="vds-tabular"
                  :class="{ 'is-overlap': overlaps(slot) }"
                >
                  {{ formatDateTime(slot.thoi_gian_nhan) }} – {{ formatDateTime(slot.thoi_gian_tra) }}
                </li>
              </ul>
            </div>

            <button
              type="submit"
              class="vds-btn-primary w-100"
              :disabled="isSubmitting || vehicle.trang_thai !== 'san_sang' || slotBusy"
            >
              <Loader2 v-if="isSubmitting" :size="16" class="vds-spin" />
              <span v-if="isSubmitting">Đang giữ chỗ...</span>
              <span v-else-if="vehicle.trang_thai !== 'san_sang'">Phương tiện hiện không sẵn sàng</span>
              <span v-else-if="slotBusy">Khung giờ này đã có người đặt</span>
              <span v-else>Giữ chỗ và đặt xe</span>
            </button>
          </form>
        </div>
      </aside>
    </div>
  </section>
</template>

<script>
import { ArrowLeft, Loader2, Star } from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import {
  formatCurrency,
  getVehicleCategoryLabel,
  getVehicleFallbackSvg,
  getVehicleGallery,
  getVehicleSpecs,
} from '../../../utils/vehicleHelpers'

export default {
  name: 'ChiTietXe',
  components: { ArrowLeft, Loader2, Star, StateBox, StatusBadge },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      loading: true,
      vehicle: null,
      baoGia: null,
      reviews: [],
      selectedPhoto: '',
      thoiGianNhan: '',
      thoiGianTra: '',
      isSubmitting: false,
      bookingConflict: false,
    }
  },
  computed: {
    galleryPhotos() {
      return this.vehicle ? getVehicleGallery(this.vehicle) : []
    },
    activePhoto() {
      return this.selectedPhoto || this.galleryPhotos[0] || getVehicleFallbackSvg(this.vehicle)
    },
    specs() {
      return getVehicleSpecs(this.vehicle)
    },
    categoryLabel() {
      return getVehicleCategoryLabel(this.vehicle)
    },
    busySlots() {
      return this.vehicle?.don_dat_xe || []
    },
    slotBusy() {
      if (!this.thoiGianNhan || !this.thoiGianTra) return false
      return this.busySlots.some((slot) => this.overlaps(slot))
    },
  },
  async mounted() {
    await this.taiDuLieu()
    this.listenRealtime('xe', '.xe.trang-thai', this.onStatusChanged)
  },
  methods: {
    onImageError(event, vehicle) {
      if (event?.target && !event.target.dataset.vdsFallback) {
        event.target.dataset.vdsFallback = '1'
        event.target.src = getVehicleFallbackSvg(vehicle)
      }
    },
    formatCoord(val) {
      const n = Number(val)
      return Number.isFinite(n) ? n.toFixed(5) : '—'
    },
    formatCurrency(value) {
      return formatCurrency(value)
    },
    formatDateTime(value) {
      const d = new Date(String(value).replace(' ', 'T'))
      if (Number.isNaN(d.getTime())) return value
      const pad = (n) => String(n).padStart(2, '0')
      return `${pad(d.getHours())}:${pad(d.getMinutes())} ${pad(d.getDate())}/${pad(d.getMonth() + 1)}`
    },
    overlaps(slot) {
      if (!this.thoiGianNhan || !this.thoiGianTra) return false
      const nhan = new Date(this.thoiGianNhan)
      const tra = new Date(this.thoiGianTra)
      const slotNhan = new Date(String(slot.thoi_gian_nhan).replace(' ', 'T'))
      const slotTra = new Date(String(slot.thoi_gian_tra).replace(' ', 'T'))
      return slotNhan < tra && slotTra > nhan
    },
    async taiDuLieu() {
      this.loading = true
      try {
        const id = this.$route.params.id
        const [vehicleResponse, reviewResponse] = await Promise.all([
          api.get(`/xe/${id}`),
          api.get(`/xe/${id}/danh-gia`),
        ])
        this.vehicle = vehicleResponse.data.data
        this.reviews = reviewResponse.data.data?.data || reviewResponse.data.data || []
        this.bookingConflict = this.vehicle?.trang_thai !== 'san_sang'
        this.markSyncedNow()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async xemBaoGia() {
      if (!this.thoiGianNhan || !this.thoiGianTra) return
      if (new Date(this.thoiGianTra) <= new Date(this.thoiGianNhan)) {
        this.baoGia = null
        return
      }
      try {
        const response = await api.get(`/xe/${this.$route.params.id}/bao-gia`, {
          params: { thoi_gian_nhan: this.thoiGianNhan, thoi_gian_tra: this.thoiGianTra },
        })
        this.baoGia = response.data.data
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async datXe() {
      if (this.isSubmitting) return
      if (!localStorage.getItem('vds_token')) {
        return this.$router.push({ path: '/dang-nhap', query: { redirect: this.$route.fullPath } })
      }
      this.isSubmitting = true
      this.bookingConflict = false
      try {
        const response = await api.post('/dat-xe', {
          xe_id: this.vehicle.id,
          thoi_gian_nhan: this.thoiGianNhan,
          thoi_gian_tra: this.thoiGianTra,
        })
        this.$router.push({ path: `/dat-xe/${response.data.data.id}`, query: { qr: response.data.qr } })
      } catch (error) {
        const status = error.response?.status
        const msg = (error.response?.data?.message || '').toLowerCase()
        if (status === 409 || msg.includes('khung giờ') || msg.includes('sẵn sàng')) {
          this.bookingConflict = true
          await this.taiDuLieu()
        } else {
          this.handleApiError(error)
        }
      } finally {
        this.isSubmitting = false
      }
    },
    onStatusChanged(event) {
      if (String(event.xe_id) === String(this.vehicle?.id)) {
        const wasBusy = this.slotBusy
        this.taiDuLieu().then(() => {
          if (event.trang_thai && event.trang_thai !== 'san_sang') {
            this.toastError('Phương tiện này vừa thay đổi trạng thái.')
          } else if (!wasBusy && this.slotBusy) {
            this.toastError('Khung giờ bạn chọn vừa được người khác giữ chỗ.')
          }
        })
      }
    },
    onRealtimeReconnect() {
      this.taiDuLieu()
    },
  },
}
</script>

<style scoped>
.vds-busy-slots {
  margin: 12px 0;
  font-size: 13px;
}

.vds-busy-slots ul {
  margin: 6px 0 0;
  padding-left: 20px;
}

.vds-busy-title {
  font-weight: 500;
}

.vds-busy-slots li.is-overlap {
  color: var(--vds-danger, #d92d20);
  font-weight: 600;
}

.vds-detail-page {
  max-width: 1200px;
  margin: 0 auto;
}

.vds-breadcrumb-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.vds-back-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  text-decoration: none;
}

.vds-back-link:hover {
  color: var(--vds-primary);
}

.vds-detail-grid {
  display: grid;
  grid-template-columns: 1.45fr 1fr;
  gap: 24px;
  align-items: start;
}

.vds-detail-main {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.vds-gallery-card {
  padding: 12px;
}

.vds-hero-photo {
  width: 100%;
  aspect-ratio: 16 / 10;
  max-height: 360px;
  object-fit: cover;
  object-position: center;
  background: var(--vds-surface-raised);
  border-radius: 8px;
}

.vds-thumb-strip {
  display: flex;
  gap: 8px;
  margin-top: 10px;
  overflow-x: auto;
}

.vds-thumb-btn {
  padding: 0;
  border: 2px solid transparent;
  border-radius: 8px;
  overflow: hidden;
  width: 88px;
  height: 64px;
  cursor: pointer;
  background: transparent;
}

.vds-thumb-btn.active {
  border-color: var(--vds-primary);
}

.vds-thumb-btn img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.vds-info-card,
.vds-reviews-card,
.vds-booking-card {
  padding: 20px;
}

.vds-info-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 12px;
}

.vds-type-tag {
  display: inline-block;
  font-size: 12px;
  font-weight: 600;
  color: var(--vds-primary);
  margin-bottom: 4px;
}

.vds-vehicle-h1 {
  font-size: 24px;
  font-weight: 500;
  margin: 0 0 4px;
}

.vds-vehicle-meta {
  font-size: 13px;
  color: var(--vds-text-secondary);
  margin: 0;
}

.vds-vehicle-desc {
  font-size: 14px;
  line-height: 1.6;
  color: var(--vds-text-secondary);
  margin-bottom: 16px;
}

.vds-specs-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.vds-spec-box {
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
}

.vds-spec-box span {
  display: block;
  font-size: 11px;
  color: var(--vds-text-secondary);
}

.vds-spec-box strong {
  font-size: 13px;
}

.vds-sec-title {
  font-size: 16px;
  font-weight: 500;
  margin: 0 0 12px;
}

.vds-review-item {
  padding: 12px 0;
  border-bottom: 1px solid var(--vds-border);
}

.vds-review-item:last-child {
  border-bottom: none;
}

.vds-review-top {
  display: flex;
  justify-content: space-between;
  margin-bottom: 4px;
}

.vds-stars {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-warning);
}

.vds-review-text {
  font-size: 13px;
  color: var(--vds-text-secondary);
  margin: 0;
}

.vds-booking-card {
  position: sticky;
  top: 84px;
}

.vds-price-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 16px;
  margin-bottom: 16px;
  border-bottom: 1px solid var(--vds-border);
}

.vds-price-label {
  display: block;
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-price-val {
  font-size: 22px;
  font-weight: 600;
}

.vds-price-unit {
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-form-group {
  margin-bottom: 12px;
}

.vds-form-group label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 4px;
}

.vds-quote-box {
  padding: 12px;
  border-radius: 10px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
  margin: 16px 0;
}

.vds-quote-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 14px;
  margin-bottom: 6px;
}

.vds-concurrency-note {
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin: 6px 0 0;
  line-height: 1.45;
}

.vds-btn-sm {
  padding: 6px 12px;
  font-size: 13px;
}

.vds-spin {
  animation: vds-spin 0.8s linear infinite;
}

@keyframes vds-spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 819px) {
  .vds-detail-grid {
    grid-template-columns: 1fr;
  }

  .vds-booking-card {
    position: static;
  }

  .vds-hero-photo {
    max-height: 240px;
  }
}

.vds-vehicle-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 12px;
  color: var(--vds-text-secondary);
}

.vds-vehicle-meta > span:not(.vds-plate) + span::before {
  content: '·';
  margin-right: 12px;
  color: var(--vds-text-muted);
}
</style>
