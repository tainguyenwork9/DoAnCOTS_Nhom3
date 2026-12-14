<template>
  <section class="vds-checkout-page">
    <div class="vds-checkout-head">
      <div>
        <h1 class="vds-page-h1">Đặt thuê xe &amp; Thanh toán cọc</h1>
        <p class="vds-page-sub vds-tabular">Mã đơn: <strong>{{ booking?.ma_don || `#${$route.params.donId}` }}</strong></p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <RealtimeBadge :status="realtimeStatus" :last-synced-at="lastSyncedAt" />
        <StatusBadge v-if="booking" :status="booking.trang_thai" type="booking" />
      </div>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />

    <div v-else-if="booking" class="vds-checkout-grid">
      <div class="vds-checkout-left">
        <div class="vds-card p-4">
          <h2 class="vds-sec-title">Thông tin chuyến thuê</h2>
          <div class="vds-trip-summary vds-tabular">
            <div>
              <span>Phương tiện</span>
              <strong>{{ booking.xe?.hang_xe }} {{ booking.xe?.dong_xe }}</strong> <span class="vds-plate">{{ booking.xe?.bien_so }}</span>
            </div>
            <div>
              <span>Nhận xe</span>
              <strong>{{ formatDate(booking.thoi_gian_nhan) }}</strong>
            </div>
            <div>
              <span>Trả xe</span>
              <strong>{{ formatDate(booking.thoi_gian_tra) }}</strong>
            </div>
            <div>
              <span>Chi phí dự kiến</span>
              <strong>{{ money(booking.chi_phi_du_kien) }}</strong>
            </div>
            <div>
              <span>Tiền cọc giữ chỗ (30% chi phí dự kiến)</span>
              <strong>{{ money(booking.tien_coc) }}</strong>
            </div>
          </div>
        </div>

        <div v-if="!isHolding" class="vds-card p-4">
          <h2 class="vds-sec-title">Trạng thái đơn</h2>
          <p class="vds-countdown-note mb-3">
            Đơn không còn ở trạng thái giữ chỗ. Theo dõi, hủy đơn hoặc báo tranh chấp tại trang Đơn thuê của tôi.
          </p>
          <router-link to="/don-thue" class="vds-btn-secondary">Xem đơn thuê của tôi</router-link>
        </div>
        <div v-else class="vds-card p-4">
          <h2 class="vds-sec-title">Thời gian giữ chỗ còn lại</h2>
          <div class="vds-countdown-val vds-tabular" :class="{ 'is-expired': remainingSeconds === 0 }">
            {{ countdown }}
          </div>
          <p class="vds-countdown-note">
            Phương tiện đang được giữ chỗ riêng cho bạn tối đa 10 phút. Nếu hết thời gian hoặc hủy đơn, xe sẽ tự động mở lại cho khách khác.
          </p>
        </div>
      </div>

      <div class="vds-card p-4 text-center">
        <h2 class="vds-sec-title">Thanh toán cọc qua VietQR</h2>
        <img
          v-if="validQrUrl"
          :src="validQrUrl"
          alt="Mã VietQR thanh toán tiền cọc"
          class="vds-qr-img"
          @error="qrBroken = true"
        />
        <div v-else class="vds-qr-fallback">
          <svg width="160" height="160" viewBox="0 0 160 160" fill="none" aria-label="Mã QR thanh toán nội bộ">
            <rect width="160" height="160" rx="12" fill="#FFFFFF" stroke="#E4E7EC" />
            <rect x="16" y="16" width="38" height="38" rx="4" stroke="#101828" stroke-width="6" />
            <rect x="28" y="28" width="14" height="14" fill="#175CD3" />
            <rect x="106" y="16" width="38" height="38" rx="4" stroke="#101828" stroke-width="6" />
            <rect x="118" y="28" width="14" height="14" fill="#175CD3" />
            <rect x="16" y="106" width="38" height="38" rx="4" stroke="#101828" stroke-width="6" />
            <rect x="28" y="118" width="14" height="14" fill="#175CD3" />
            <path d="M68 22H84V38H68V22ZM68 50H96V66H68V50ZM22 68H48V84H22V68ZM62 74H106V90H62V74ZM116 68H140V92H116V68ZM68 106H94V140H68V106ZM108 108H140V140H108V108Z" fill="#101828" />
          </svg>
          <span class="vds-qr-fallback-note">Mã VietQR mô phỏng (Môi trường Local)</span>
        </div>
        <p class="vds-qr-memo vds-tabular">
          Nội dung chuyển khoản: <strong>DP{{ booking.ma_don }}</strong>
        </p>

        <div class="d-flex flex-column gap-2 mt-3">
          <button
            v-if="isDemoEnv"
            type="button"
            class="vds-btn-primary w-100"
            :disabled="actionBusy || !isHolding"
            @click="simulatePayment"
          >
            {{ actionBusy ? 'Đang xác nhận...' : 'Giả lập thanh toán' }}
          </button>
          <button
            v-if="isHolding"
            type="button"
            class="vds-btn-danger w-100"
            :disabled="actionBusy"
            @click="cancelBooking"
          >
            Hủy giữ chỗ
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import RealtimeBadge from '../../Shared/RealtimeBadge.vue'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { formatCurrency, formatDateTime } from '../../../utils/vehicleHelpers'

export default {
  name: 'DatThueXe',
  components: { RealtimeBadge, StateBox, StatusBadge },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      loading: true,
      actionBusy: false,
      booking: null,
      qrUrl: '',
      qrBroken: false,
      remainingSeconds: 600,
      timer: null,
    }
  },
  computed: {
    isHolding() {
      return this.booking?.trang_thai === 'dang_giu_cho'
    },
    isDemoEnv() {
      return import.meta.env.DEV || import.meta.env.VITE_CHO_PHEP_GIA_LAP === 'true'
    },
    validQrUrl() {
      if (this.qrBroken || !this.qrUrl || this.qrUrl.includes('/--compact')) return ''
      return this.qrUrl
    },
    countdown() {
      const minutes = Math.floor(this.remainingSeconds / 60).toString().padStart(2, '0')
      const seconds = (this.remainingSeconds % 60).toString().padStart(2, '0')
      return `${minutes}:${seconds}`
    },
  },
  async mounted() {
    this.qrUrl = this.$route.query.qr || ''
    await this.loadBooking()
    this.listenMyBookings(() => this.loadBooking())
    this.timer = window.setInterval(() => {
      if (this.remainingSeconds > 0) this.remainingSeconds -= 1
    }, 1000)
  },
  beforeUnmount() {
    window.clearInterval(this.timer)
  },
  methods: {
    formatDate(val) {
      return formatDateTime(val)
    },
    money(value) {
      return formatCurrency(value)
    },
    async loadBooking() {
      this.loading = true
      try {
        const { data } = await api.get(`/don-dat-xe/${this.$route.params.donId}`)
        this.booking = data.data
        if (this.booking.han_giu_cho) {
          this.remainingSeconds = Math.max(0, Math.floor((new Date(this.booking.han_giu_cho) - Date.now()) / 1000))
        }
        this.markSyncedNow()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async simulatePayment() {
      if (this.actionBusy) return
      this.actionBusy = true
      try {
        await api.post(`/don-dat-xe/${this.booking.id}/thanh-toan-local`)
        this.toastSuccess('Đã xác nhận thanh toán mô phỏng')
        await this.loadBooking()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.actionBusy = false
      }
    },
    async cancelBooking() {
      if (this.actionBusy) return
      this.actionBusy = true
      try {
        await api.post(`/don-dat-xe/${this.booking.id}/huy`)
        this.toastSuccess('Đã hủy đơn thuê')
        this.$router.push('/don-thue')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.actionBusy = false
      }
    },
  },
}
</script>

<style scoped>
.vds-checkout-page {
  max-width: 1080px;
  margin: 0 auto;
}

.vds-checkout-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.vds-checkout-grid {
  display: grid;
  grid-template-columns: 1.3fr 1fr;
  gap: 20px;
  align-items: start;
}

.vds-checkout-left {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.vds-sec-title {
  font-size: 16px;
  font-weight: 500;
  margin: 0 0 12px;
}

.vds-trip-summary {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.vds-trip-summary span {
  display: block;
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-trip-summary strong {
  font-size: 14px;
}

.vds-countdown-val {
  font-size: 40px;
  font-weight: 600;
  color: var(--vds-primary);
  line-height: 1.1;
  margin-bottom: 8px;
}

.vds-countdown-val.is-expired {
  color: var(--vds-danger);
}

.vds-countdown-note {
  font-size: 13px;
  color: var(--vds-text-secondary);
  margin: 0;
}

.vds-qr-img {
  width: 260px;
  max-width: 100%;
  border-radius: 10px;
  border: 1px solid var(--vds-border);
  margin: 8px auto 12px;
}

.vds-qr-fallback {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin: 12px auto;
}

.vds-qr-fallback-note {
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-qr-memo {
  font-size: 13px;
  color: var(--vds-text-secondary);
}

@media (max-width: 767px) {
  .vds-checkout-grid,
  .vds-trip-summary {
    grid-template-columns: 1fr;
  }
}
</style>
