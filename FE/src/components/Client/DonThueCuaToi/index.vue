<template>
  <section class="vds-trips-page">
    <div class="vds-trips-head">
      <div>
        <h1 class="vds-page-h1">{{ isHistoryTab ? 'Lịch sử thuê xe' : 'Đơn thuê của tôi' }}</h1>
        <p class="vds-page-sub">Giữ chỗ, nhận xe, thanh toán và đánh giá sau mỗi chuyến</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadBookings">
        <RefreshCw :size="15" />
        <span>Làm mới</span>
      </button>
    </div>

    <div class="vds-filter-pills">
      <button
        v-for="tab in tabs"
        :key="tab.value"
        type="button"
        class="vds-pill-btn"
        :class="{ active: filter === tab.value }"
        @click="filter = tab.value"
      >
        {{ tab.label }}
      </button>
    </div>

    <StateBox v-if="loading" variant="loading" :count="4" />
    <StateBox v-else-if="!filteredBookings.length" variant="empty" title="Chưa có đơn thuê phù hợp" description="Tìm và đặt một phương tiện trên bản đồ Đà Nẵng" >
      <template #actions>
        <router-link to="/" class="vds-btn-primary vds-btn-sm">Tìm xe ngay</router-link>
      </template>
    </StateBox>

    <div v-else class="vds-trips-list">
      <article v-for="booking in filteredBookings" :key="booking.id" class="vds-card vds-trip-card">
        <div class="vds-trip-main">
          <div class="vds-trip-top">
            <h2 class="vds-trip-title">{{ booking.xe?.hang_xe }} {{ booking.xe?.dong_xe }}</h2>
            <span v-if="booking.xe?.bien_so" class="vds-plate">{{ booking.xe.bien_so }}</span>
            <StatusBadge :status="booking.trang_thai" type="booking" />
          </div>
          <div class="vds-trip-meta vds-tabular">
            <span class="vds-mono">{{ booking.ma_don }}</span>
            <span>·</span>
            <span>{{ formatDate(booking.thoi_gian_nhan) }} → {{ formatDate(booking.thoi_gian_tra) }}</span>
            <template v-if="booking.xe?.tram?.ten">
              <span>·</span>
              <span>{{ booking.xe.tram.ten }}</span>
            </template>
          </div>
          <div class="vds-trip-price vds-tabular">
            Tổng chi phí: <strong>{{ money(booking.chi_phi_cuoi || booking.chi_phi_du_kien) }}</strong>
          </div>
        </div>

        <div class="vds-trip-actions">
          <router-link
            v-if="booking.trang_thai === 'dang_giu_cho'"
            class="vds-btn-primary vds-btn-sm"
            :to="`/dat-xe/${booking.id}`"
          >
            Thanh toán cọc
          </router-link>
          <router-link class="vds-btn-secondary vds-btn-sm" :to="{ path: '/chat', query: { don_id: booking.id } }">
            Trao đổi
          </router-link>
          <button
            v-if="booking.trang_thai === 'da_duyet'"
            type="button"
            class="vds-btn-primary vds-btn-sm"
            @click="confirmPickup(booking)"
          >
            Xác nhận nhận xe
          </button>
          <button
            v-if="canCancel(booking)"
            type="button"
            class="vds-btn-danger vds-btn-sm"
            @click="cancel(booking)"
          >
            Hủy đơn
          </button>
          <button
            v-if="['cho_chu_xe_duyet', 'da_duyet', 'dang_thue', 'hoan_thanh'].includes(booking.trang_thai)"
            type="button"
            class="vds-btn-danger vds-btn-sm"
            @click="reportIssue(booking)"
          >
            Báo tranh chấp
          </button>
          <router-link
            v-if="booking.trang_thai === 'hoan_thanh'"
            class="vds-btn-primary vds-btn-sm"
            :to="`/danh-gia/${booking.id}`"
          >
            Đánh giá
          </router-link>
        </div>
      </article>
    </div>
  </section>
</template>

<script>
import { RefreshCw } from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { formatCurrency, formatDateTime } from '../../../utils/vehicleHelpers'

export default {
  name: 'DonThueCuaToi',
  components: { RefreshCw, StateBox, StatusBadge },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      loading: true,
      bookings: [],
      filter: '',
      tabs: [
        { label: 'Tất cả', value: '' },
        { label: 'Đang giữ chỗ', value: 'dang_giu_cho' },
        { label: 'Chờ duyệt', value: 'cho_chu_xe_duyet' },
        { label: 'Đang thuê', value: 'dang_thue' },
        { label: 'Hoàn thành', value: 'hoan_thanh' },
        { label: 'Đang tranh chấp', value: 'dang_tranh_chap' },
        { label: 'Đã hủy', value: 'da_huy' },
      ],
    }
  },
  computed: {
    isHistoryTab() {
      return this.$route.query.tab === 'history'
    },
    filteredBookings() {
      return this.filter ? this.bookings.filter((item) => item.trang_thai === this.filter) : this.bookings
    },
  },
  watch: {
    '$route.query.tab'(val) {
      this.filter = val === 'history' ? 'hoan_thanh' : ''
    },
  },
  mounted() {
    if (this.isHistoryTab) this.filter = 'hoan_thanh'
    this.loadBookings()
    this.listenMyBookings(() => this.loadBookings())
  },
  methods: {
    formatDate(val) {
      return formatDateTime(val)
    },
    money(value) {
      return formatCurrency(value)
    },
    async loadBookings() {
      this.loading = true
      try {
        const { data } = await api.get('/don-dat-xe/cua-toi')
        const list = Array.isArray(data?.data) ? data.data : (data?.data?.data || [])
        this.bookings = list
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    canCancel(booking) {
      return ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet'].includes(booking.trang_thai)
    },
    refundPercent(booking) {
      if (booking.trang_thai === 'dang_giu_cho') return null
      const hours = (new Date(String(booking.thoi_gian_nhan).replace(' ', 'T')) - new Date()) / 3600000
      if (hours > 24) return 100
      if (hours >= 2) return 50
      return 0
    },
    async cancel(booking) {
      const percent = this.refundPercent(booking)
      const note = percent === null
        ? 'Đơn chưa đặt cọc nên hủy miễn phí.'
        : `${percent > 0 ? `Bạn sẽ được hoàn ${percent}% tiền cọc` : 'Bạn sẽ không được hoàn tiền cọc'} (trên 24 giờ: 100%, 2–24 giờ: 50%, dưới 2 giờ: không hoàn).`
      if (!window.confirm(`Hủy đơn ${booking.ma_don}? ${note}`)) return
      try {
        const { data } = await api.post(`/don-dat-xe/${booking.id}/huy`)
        this.toastSuccess(data.hoan_tien > 0
          ? `Đã hủy đơn, hoàn ${formatCurrency(data.hoan_tien)} tiền cọc`
          : (data.phi_huy > 0 ? 'Đã hủy đơn, tiền cọc không được hoàn' : 'Đã hủy đơn'))
        await this.loadBookings()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async confirmPickup(booking) {
      try {
        await api.post(`/don-dat-xe/${booking.id}/xac-nhan-nhan-xe`)
        this.toastSuccess('Đã xác nhận nhận xe')
        await this.loadBookings()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async reportIssue(booking) {
      const lyDo = window.prompt('Nhập lý do tranh chấp')
      if (lyDo === null) return
      try {
        await api.post(`/don-dat-xe/${booking.id}/tranh-chap`, { ly_do: lyDo })
        this.toastSuccess('Đã gửi báo cáo tranh chấp')
        await this.loadBookings()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-trips-page {
  max-width: 1080px;
  margin: 0 auto;
}

.vds-trips-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.vds-filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 20px;
}

.vds-pill-btn {
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: background-color 140ms var(--vds-ease), color 140ms var(--vds-ease);
}

.vds-pill-btn.active {
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  border-color: transparent;
}

.vds-trips-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-trip-card {
  padding: 16px 20px;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.vds-trip-top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
}

.vds-trip-title {
  font-size: 16px;
  font-weight: 500;
  margin: 0;
}

.vds-trip-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 8px;
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-trip-price {
  font-size: 14px;
  margin-top: 6px;
}

.vds-trip-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.vds-btn-sm {
  padding: 6px 12px;
  font-size: 13px;
}
</style>
