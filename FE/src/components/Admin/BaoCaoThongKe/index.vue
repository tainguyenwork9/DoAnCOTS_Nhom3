<template>
  <section class="vds-admin-page">
    <div class="vds-page-head">
      <div>
        <h1 class="vds-page-h1">Báo cáo thống kê</h1>
        <p class="vds-page-sub">Doanh thu thuần, tỷ lệ hoàn thành đơn và tần suất khai thác từng trạm</p>
      </div>
      <form class="vds-filter-bar" @submit.prevent="loadStatistics">
        <select v-model="filters.kieu_thong_ke" class="vds-select" aria-label="Kiểu thống kê">
          <option value="ngay">Theo ngày</option>
          <option value="thang">Theo tháng</option>
          <option value="quy">Theo quý</option>
          <option value="nam">Theo năm</option>
        </select>
        <input v-model="filters.tu_ngay" class="vds-input vds-tabular" type="date" aria-label="Từ ngày" />
        <input v-model="filters.den_ngay" class="vds-input vds-tabular" type="date" aria-label="Đến ngày" />
        <button type="submit" class="vds-btn-primary">Lọc</button>
      </form>
    </div>

    <StateBox v-if="loading && !statistics" variant="loading" :count="3" class="mb-4" />

    <template v-if="statistics">
      <div class="vds-stats-kpis">
        <div class="vds-card vds-stat-kpi">
          <span class="vds-stat-label">Doanh thu thuần</span>
          <strong class="vds-stat-value">{{ formatCurrency(totalRevenue) }}</strong>
          <span class="vds-stat-note">{{ revenuePeriodLabel }} · đã trừ hoàn tiền</span>
        </div>
        <div class="vds-card vds-stat-kpi">
          <span class="vds-stat-label">Tổng đơn đặt xe</span>
          <strong class="vds-stat-value">{{ formatNumber(totalOrders) }}</strong>
          <span class="vds-stat-note">{{ formatNumber(processingOrders) }} đơn đang xử lý</span>
        </div>
        <div class="vds-card vds-stat-kpi">
          <span class="vds-stat-label">Tỷ lệ hoàn thành</span>
          <strong class="vds-stat-value">{{ formatPercent(statistics.ty_le_don?.ty_le_hoan_thanh) }}</strong>
          <span class="vds-stat-note">{{ formatNumber(completedOrders) }} / {{ formatNumber(totalOrders) }} đơn</span>
        </div>
        <div class="vds-card vds-stat-kpi">
          <span class="vds-stat-label">Tỷ lệ hủy đơn</span>
          <strong class="vds-stat-value">{{ formatPercent(statistics.ty_le_don?.ty_le_huy) }}</strong>
          <span class="vds-stat-note">{{ formatNumber(cancelledOrders) }} / {{ formatNumber(totalOrders) }} đơn</span>
        </div>
      </div>

      <div class="vds-charts-grid">
        <div class="vds-card vds-chart-card">
          <div class="vds-card-head">
            <h2 class="vds-section-title">Doanh thu theo kỳ</h2>
            <span v-if="latestRevenue" class="vds-card-meta vds-mono">
              {{ latestRevenue.ky }} · {{ formatCurrency(latestRevenue.tong) }}
            </span>
          </div>
          <div class="vds-chart-box"><canvas ref="revenueCanvas" aria-label="Biểu đồ doanh thu theo kỳ" role="img" /></div>
        </div>

        <div class="vds-side-stack">
          <div class="vds-card vds-list-card">
            <div class="vds-card-head"><h2 class="vds-section-title">Trạng thái đơn</h2></div>
            <div class="vds-list-body">
              <div class="vds-share-bar" role="img" :aria-label="`Hoàn thành ${completedOrders}, đã hủy ${cancelledOrders}, đang xử lý ${processingOrders}`">
                <span v-for="part in orderShares" :key="part.key" :class="`is-${part.key}`" :style="{ width: `${part.share}%` }" />
              </div>
              <ul class="vds-share-list">
                <li v-for="part in orderShares" :key="part.key">
                  <span class="vds-share-dot" :class="`is-${part.key}`" />
                  <span class="vds-share-name">{{ part.label }}</span>
                  <span class="vds-share-count vds-mono">{{ formatNumber(part.count) }}</span>
                  <span class="vds-share-pct vds-mono">{{ part.share.toFixed(0) }}%</span>
                </li>
              </ul>
            </div>
          </div>

          <div class="vds-card vds-list-card">
            <div class="vds-card-head">
              <h2 class="vds-section-title">Tần suất theo trạm</h2>
              <span class="vds-card-meta">lượt hoạt động</span>
            </div>
            <ol v-if="stationRanking.length" class="vds-rank-list">
              <li v-for="(station, index) in stationRanking" :key="station.ten" :class="{ 'is-top': index === 0 }">
                <div class="vds-rank-row">
                  <span class="vds-rank-name">{{ station.ten }}</span>
                  <span class="vds-rank-value vds-mono">{{ formatNumber(station.value) }}</span>
                </div>
                <div class="vds-rank-track"><span :style="{ width: `${station.ratio}%` }" /></div>
              </li>
            </ol>
            <p v-else class="vds-list-empty">Chưa có hoạt động trong kỳ</p>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>

<script>
import Chart from 'chart.js/auto'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import { formatCurrency } from '../../../utils/vehicleHelpers'

export default {
  name: 'BaoCaoThongKe',
  components: { StateBox },
  mixins: [toastMixin],
  data() {
    const today = new Date().toISOString().slice(0, 10)
    return {
      loading: false,
      filters: { kieu_thong_ke: 'thang', tu_ngay: '', den_ngay: today },
      statistics: null,
      charts: { revenue: null },
    }
  },
  computed: {
    revenues() {
      return this.statistics?.doanh_thu || []
    },
    totalRevenue() {
      return this.revenues.reduce((sum, item) => sum + Number(item.tong || 0), 0)
    },
    latestRevenue() {
      return this.revenues.length ? this.revenues[this.revenues.length - 1] : null
    },
    revenuePeriodLabel() {
      const list = this.revenues
      if (!list.length) return 'Chưa có kỳ nào'
      if (list.length === 1) return `Kỳ ${list[0].ky}`
      return `${list[0].ky} đến ${list[list.length - 1].ky}`
    },
    totalOrders() {
      const b = this.statistics?.ty_le_don || {}
      return Number(b.tong ?? b.tong_don ?? 0)
    },
    completedOrders() {
      return Number(this.statistics?.ty_le_don?.hoan_thanh || 0)
    },
    cancelledOrders() {
      return Number(this.statistics?.ty_le_don?.da_huy || 0)
    },
    processingOrders() {
      return Math.max(0, this.totalOrders - this.completedOrders - this.cancelledOrders)
    },
    orderShares() {
      const total = this.totalOrders || 1
      return [
        { key: 'done', label: 'Hoàn thành', count: this.completedOrders },
        { key: 'open', label: 'Đang xử lý', count: this.processingOrders },
        { key: 'cancel', label: 'Đã hủy', count: this.cancelledOrders },
      ].map((part) => ({ ...part, share: (part.count / total) * 100 }))
    },
    stationRanking() {
      const list = (this.statistics?.tan_suat_tram || [])
        .map((item) => ({ ten: item.ten, value: Number(item.so_don ?? item.so_luot ?? 0) }))
        .sort((a, b) => b.value - a.value)
      const max = Math.max(1, ...list.map((item) => item.value))
      return list.map((item) => ({ ...item, ratio: (item.value / max) * 100 }))
    },
  },
  mounted() {
    this.loadStatistics()
  },
  beforeUnmount() {
    this.destroyCharts()
  },
  methods: {
    formatCurrency(val) {
      return formatCurrency(val)
    },
    formatNumber(val) {
      return Number(val || 0).toLocaleString('vi-VN')
    },
    formatPercent(val) {
      return `${Number(val || 0).toLocaleString('vi-VN', { maximumFractionDigits: 1 })}%`
    },
    shortMoney(val) {
      const n = Number(val || 0)
      if (Math.abs(n) >= 1e6) return `${(n / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 })} tr`
      if (Math.abs(n) >= 1e3) return `${(n / 1e3).toLocaleString('vi-VN', { maximumFractionDigits: 0 })} k`
      return String(n)
    },
    async loadStatistics() {
      this.loading = true
      try {
        const { data } = await api.get('/admin/thong-ke', { params: this.filters })
        this.statistics = data?.data || data
        if (!this.revenues.length) this.toastInfo('Không có giao dịch trong khoảng này')
        await this.$nextTick()
        this.renderCharts()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    destroyCharts() {
      Object.values(this.charts).forEach((chart) => chart?.destroy())
      this.charts = { revenue: null }
    },
    renderCharts() {
      this.destroyCharts()
      if (!this.statistics || !this.$refs.revenueCanvas) return
      const css = getComputedStyle(this.$el)
      const accent = css.getPropertyValue('--vds-primary').trim() || '#1A5FD0'
      const muted = css.getPropertyValue('--vds-text-muted').trim() || '#7D8492'
      const grid = css.getPropertyValue('--vds-border').trim() || 'rgba(127,127,127,0.12)'
      const surface = css.getPropertyValue('--vds-surface').trim() || '#14171C'
      const mono = css.getPropertyValue('--vds-font-mono').trim() || 'monospace'
      const last = this.revenues.length - 1

      this.charts.revenue = new Chart(this.$refs.revenueCanvas, {
        type: 'line',
        data: {
          labels: this.revenues.map((item) => item.ky),
          datasets: [{
            label: 'Doanh thu thuần',
            data: this.revenues.map((item) => Number(item.tong)),
            borderColor: accent,
            borderWidth: 2,
            backgroundColor: 'transparent',
            fill: false,
            cubicInterpolationMode: 'monotone',
            pointRadius: (ctx) => (ctx.dataIndex === last ? 4 : 3),
            pointHoverRadius: 5,
            pointBackgroundColor: accent,
            pointBorderColor: surface,
            pointBorderWidth: 2,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              displayColors: false,
              callbacks: { label: (ctx) => formatCurrency(ctx.parsed.y) },
            },
          },
          scales: {
            x: {
              ticks: { color: muted, font: { family: mono, size: 11 } },
              grid: { display: false },
              border: { color: grid },
            },
            y: {
              beginAtZero: true,
              ticks: { color: muted, font: { family: mono, size: 11 }, maxTicksLimit: 5, callback: (v) => this.shortMoney(v) },
              grid: { color: grid },
              border: { display: false },
            },
          },
        },
      })
    },
  },
}
</script>

<style scoped>
.vds-admin-page {
  max-width: 1440px;
  margin: 0 auto;
}

.vds-filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.vds-stats-kpis {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 16px;
  margin-bottom: 16px;
}

.vds-stat-kpi {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  overflow: hidden;
}

.vds-stat-label {
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-stat-value {
  font-size: clamp(20px, 2vw, 28px);
  line-height: 1.1;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
  color: var(--vds-text);
}

.vds-stat-note {
  font-size: 12px;
  color: var(--vds-text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-charts-grid {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr);
  gap: 16px;
  align-items: start;
}

.vds-side-stack {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.vds-chart-card,
.vds-list-card {
  min-width: 0;
  overflow: hidden;
}

.vds-card-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 20px 0;
}

.vds-card-meta {
  font-size: 12px;
  color: var(--vds-text-muted);
  white-space: nowrap;
  flex-shrink: 0;
}

.vds-chart-box {
  padding: 16px 20px 20px;
  height: 360px;
  position: relative;
}

.vds-list-body {
  padding: 16px 20px 20px;
}

.vds-share-bar {
  display: flex;
  height: 8px;
  border-radius: 4px;
  overflow: hidden;
  background: var(--vds-surface-raised);
  gap: 2px;
}

.vds-share-bar span,
.vds-share-dot {
  background: var(--vds-muted-soft);
}

.vds-share-bar .is-done,
.vds-share-dot.is-done {
  background: var(--vds-primary);
}

.vds-share-bar .is-open,
.vds-share-dot.is-open {
  background: var(--vds-text-muted);
}

.vds-share-bar .is-cancel,
.vds-share-dot.is-cancel {
  background: var(--vds-danger);
  opacity: 0.8;
}

.vds-share-list {
  list-style: none;
  margin: 16px 0 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vds-share-list li {
  display: grid;
  grid-template-columns: 8px 1fr auto 44px;
  align-items: center;
  gap: 10px;
  font-size: 13px;
}

.vds-share-dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.vds-share-name {
  color: var(--vds-text-secondary);
}

.vds-share-count {
  color: var(--vds-text);
  font-size: 12px;
}

.vds-share-pct {
  color: var(--vds-text-muted);
  font-size: 12px;
  text-align: right;
}

.vds-rank-list {
  list-style: none;
  margin: 0;
  padding: 12px 20px 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-rank-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
  margin-bottom: 6px;
}

.vds-rank-name {
  color: var(--vds-text-secondary);
}

.vds-rank-value {
  font-size: 12px;
  color: var(--vds-text);
}

.vds-rank-track {
  height: 4px;
  border-radius: 2px;
  background: var(--vds-surface-raised);
  overflow: hidden;
}

.vds-rank-track span {
  display: block;
  height: 100%;
  border-radius: 2px;
  background: var(--vds-text-muted);
}

.is-top .vds-rank-track span {
  background: var(--vds-primary);
}

.is-top .vds-rank-name {
  color: var(--vds-text);
}

.vds-list-empty {
  padding: 16px 20px 20px;
  margin: 0;
  font-size: 13px;
  color: var(--vds-text-muted);
}

@media (max-width: 1199px) {
  .vds-charts-grid {
    grid-template-columns: 1fr;
  }

  .vds-side-stack {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: start;
  }
}

@media (max-width: 991px) {
  .vds-stats-kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 767px) {
  .vds-side-stack {
    grid-template-columns: 1fr;
  }

  .vds-chart-box {
    height: 280px;
  }

  .vds-stat-value {
    font-size: 22px;
  }

  .vds-stat-kpi:first-child {
    grid-column: 1 / -1;
  }

  .vds-stat-kpi {
    padding: 16px;
  }
}
</style>
