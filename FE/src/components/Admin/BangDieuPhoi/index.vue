<template>
  <div class="vds-ops-dispatch">
    <!-- Left Vehicle List Panel (340px) -->
    <aside class="vds-ops-list-panel">
      <div class="vds-ops-panel-head">
        <div class="vds-ops-kpi-strip vds-tabular">
          <div class="vds-kpi-chip">
            <span>Tổng xe</span>
            <strong>{{ vehicles.length }}</strong>
          </div>
          <div class="vds-kpi-chip is-success">
            <span>Sẵn sàng</span>
            <strong>{{ counts.san_sang || 0 }}</strong>
          </div>
          <div class="vds-kpi-chip is-info">
            <span>Đang chạy</span>
            <strong>{{ counts.dang_thue || 0 }}</strong>
          </div>
          <div class="vds-kpi-chip is-warn">
            <span>Bảo trì</span>
            <strong>{{ counts.bao_tri || 0 }}</strong>
          </div>
          <div class="vds-kpi-chip is-warn">
            <span>Giữ chỗ</span>
            <strong>{{ holdCount }}</strong>
          </div>
        </div>

        <div class="vds-ops-search-row">
          <div class="vds-ops-search-box">
            <Search :size="15" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Tìm biển số, dòng xe..."
            />
          </div>
          <button
            type="button"
            class="vds-btn-secondary vds-btn-icon"
            title="Đồng bộ dữ liệu"
            :disabled="loading"
            @click="loadFleet"
          >
            <RefreshCw :size="15" :class="{ 'vds-spin': loading }" />
          </button>
        </div>

        <div class="vds-ops-status-pills">
          <button
            v-for="tab in statusTabs"
            :key="tab.key"
            type="button"
            class="vds-ops-pill"
            :class="{ active: statusFilter === tab.key }"
            @click="statusFilter = tab.key"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div class="vds-ops-scroll">
        <StateBox v-if="loading && !vehicles.length" variant="loading" :count="5" />
        <StateBox v-else-if="loadError" variant="error" :description="loadError">
          <template #actions>
            <button type="button" class="vds-btn-primary vds-btn-sm" @click="loadFleet">Thử lại</button>
          </template>
        </StateBox>
        <StateBox v-else-if="!filteredVehicles.length" variant="empty" />

        <article
          v-for="v in filteredVehicles"
          :key="v.id"
          :ref="`ops-card-${v.id}`"
          class="vds-ops-vrow"
          :class="{ active: String(selectedId) === String(v.id) }"
          @mouseenter="hoveredId = v.id"
          @mouseleave="hoveredId = null"
          @click="selectVehicle(v)"
        >
          <img :src="vehicleImg(v)" :alt="v.dong_xe" class="vds-ops-vthumb" loading="lazy" />
          <div class="vds-ops-vinfo">
            <div class="vds-ops-vtop">
              <span class="vds-plate">{{ v.bien_so || `#${v.id}` }}</span>
              <StatusBadge :status="v.trang_thai" />
            </div>
            <div class="vds-ops-vname">{{ v.hang_xe }} {{ v.dong_xe }}</div>
            <div class="vds-ops-vmeta vds-tabular">
              <span>{{ v.tram?.ten || 'Chưa gán trạm' }}</span>
              <span>{{ shortTime(v.updated_at) }}</span>
            </div>
          </div>
        </article>
      </div>
    </aside>

    <!-- Main Dark Map + Floating Dispatch Controls -->
    <section class="vds-ops-map-stage">
      <VehicleMap
        :vehicles="filteredVehicles"
        :stations="stations"
        :selected-id="selectedId"
        :hovered-id="hoveredId"
        :realtime-status="realtimeStatus"
        :can-dispatch="true"
        :show-plate-search="false"
        :show-area-search="false"
        :hide-mobile-search="true"
        initial-theme="dark"
        @select-vehicle="onMarkerSelect"
        @dispatch-vehicle="openDispatchDrawer"
      />

      <!-- Top-right Alerts Pill -->
      <div class="vds-ops-alerts-dock">
        <button
          type="button"
          class="vds-ops-alert-toggle"
          :class="{ 'has-alerts': alerts.length > 0 }"
          @click="alertsOpen = !alertsOpen"
        >
          <AlertTriangle :size="15" />
          <span class="vds-tabular">Cảnh báo GPS ({{ alerts.length }})</span>
        </button>

        <div v-if="alertsOpen" class="vds-ops-alert-panel vds-panel">
          <div class="vds-alert-panel-head">
            <strong>Cảnh báo vượt ranh giới</strong>
            <button v-if="alerts.length" type="button" class="vds-link-btn" @click="alerts = []">Xóa</button>
          </div>
          <div class="vds-alert-list">
            <div
              v-for="(alert, index) in alerts"
              :key="`${alert.xe_id}-${index}`"
              class="vds-alert-row vds-tabular"
            >
              <span class="vds-plate">{{ alert.bien_so || `Xe #${alert.xe_id}` }}</span>
              <span v-if="alert.khoang_cach">Cách trạm {{ alert.khoang_cach }} m (cho phép {{ alert.ban_kinh }} m)</span>
              <span v-else>{{ alert.vi_do }}, {{ alert.kinh_do }}</span>
            </div>
            <div v-if="!alerts.length" class="vds-alert-empty">
              Chưa ghi nhận cảnh báo vượt ranh giới Đà Nẵng
            </div>
          </div>
        </div>
      </div>

      <!-- Dispatch Action Drawer when user clicks Điều phối -->
      <div v-if="dispatchTarget" class="vds-dispatch-drawer vds-panel">
        <div class="vds-dd-head">
          <div>
            <strong>Điều phối · {{ dispatchTarget.hang_xe }} {{ dispatchTarget.dong_xe }}</strong>
            <div class="vds-dd-sub"><span class="vds-plate">{{ dispatchTarget.bien_so }}</span> · {{ dispatchTarget.tram?.ten }}</div>
          </div>
          <button type="button" class="vds-icon-btn-xs" @click="dispatchTarget = null">
            <X :size="16" />
          </button>
        </div>

        <div class="vds-dd-section">
          <div class="vds-dd-label">Trạng thái vận hành</div>
          <div class="vds-dd-btn-row">
            <button
              type="button"
              class="vds-btn-secondary vds-btn-sm"
              :disabled="actionBusy"
              @click="toggleMaintenance(dispatchTarget)"
            >
              <Wrench :size="14" />
              <span>{{ dispatchTarget.trang_thai === 'bao_tri' ? 'Chuyển Sẵn sàng' : 'Chuyển Cần bảo trì' }}</span>
            </button>

            <button
              v-if="holdBooking(dispatchTarget)"
              type="button"
              class="vds-btn-secondary vds-btn-sm"
              :disabled="actionBusy"
              @click="releaseHold(dispatchTarget)"
            >
              <Unlock :size="14" />
              <span>Giải phóng giữ chỗ</span>
            </button>

            <button
              v-if="activeBookings(dispatchTarget).length"
              type="button"
              class="vds-btn-primary vds-btn-sm"
              :disabled="actionBusy"
              @click="replaceVehicle(dispatchTarget)"
            >
              <ArrowLeftRight :size="14" />
              <span>Điều phối xe thay thế</span>
            </button>
          </div>
        </div>

        <div v-if="activeBookings(dispatchTarget).length" class="vds-dd-section">
          <div class="vds-dd-label">Đơn đang hoạt động</div>
          <div
            v-for="booking in activeBookings(dispatchTarget)"
            :key="booking.id"
            class="vds-dd-booking vds-tabular"
          >
            <span>{{ booking.ma_don }}</span>
            <StatusBadge :status="booking.trang_thai" type="booking" />
          </div>
        </div>

        <form class="vds-dd-section" @submit.prevent="submitGpsUpdate">
          <div class="vds-dd-label">Cập nhật tọa độ GPS thủ công</div>
          <div class="vds-dd-gps-grid">
            <input v-model.number="gpsForm.vi_do" type="number" step="any" class="vds-input vds-tabular" placeholder="Vĩ độ" required />
            <input v-model.number="gpsForm.kinh_do" type="number" step="any" class="vds-input vds-tabular" placeholder="Kinh độ" required />
            <button type="submit" class="vds-btn-primary vds-btn-sm" :disabled="actionBusy">Lưu GPS</button>
          </div>
        </form>
      </div>
    </section>
  </div>
</template>

<script>
import {
  AlertTriangle,
  ArrowLeftRight,
  RefreshCw,
  Search,
  Unlock,
  Wrench,
  X,
} from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import VehicleMap from '../../Shared/VehicleMap.vue'
import { formatShortTime, getVehicleImage } from '../../../utils/vehicleHelpers'

export default {
  name: 'BangDieuPhoi',
  components: {
    AlertTriangle,
    ArrowLeftRight,
    RefreshCw,
    Search,
    StateBox,
    StatusBadge,
    Unlock,
    VehicleMap,
    Wrench,
    X,
  },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      vehicles: [],
      stations: [],
      counts: {},
      alerts: [],
      loading: true,
      loadError: '',
      actionBusy: false,
      searchQuery: '',
      statusFilter: 'all',
      selectedId: null,
      hoveredId: null,
      alertsOpen: false,
      dispatchTarget: null,
      gpsForm: { vi_do: '', kinh_do: '' },
      statusTabs: [
        { key: 'all', label: 'Tất cả' },
        { key: 'san_sang', label: 'Sẵn sàng' },
        { key: 'dang_thue', label: 'Đang di chuyển' },
        { key: 'giu_cho', label: 'Có đơn giữ chỗ' },
        { key: 'bao_tri', label: 'Cần bảo trì' },
        { key: 'dang_tranh_chap', label: 'Đang tranh chấp' },
      ],
    }
  },
  computed: {
    holdCount() {
      return this.vehicles.reduce((total, v) => total
        + this.activeBookings(v).filter((b) => b.trang_thai === 'dang_giu_cho').length, 0)
    },
    filteredVehicles() {
      const q = this.searchQuery.trim().toLowerCase()
      return this.vehicles.filter((v) => {
        if (this.statusFilter === 'giu_cho') {
          if (!this.activeBookings(v).some((b) => b.trang_thai === 'dang_giu_cho')) return false
        } else if (this.statusFilter !== 'all' && v.trang_thai !== this.statusFilter) return false
        if (q) {
          const hay = `${v.bien_so || ''} ${v.hang_xe || ''} ${v.dong_xe || ''} ${v.tram?.ten || ''}`.toLowerCase()
          if (!hay.includes(q)) return false
        }
        return true
      })
    },
  },
  mounted() {
    this.loadFleet()
    this.connectRealtime()
    window.vdsEcho?.channel('xe').listen('.xe.trang-thai', () => this.loadFleet())
    window.vdsEcho?.private('dieu-phoi')
      .listen('.dieu-phoi.canh-bao', (event) => {
        this.alerts.unshift(event)
        this.alertsOpen = true
        this.playNotificationSound()
      })
      .listen('.xe.vi-tri', (event) => this.updateVehiclePosition(event))
  },
  beforeUnmount() {
    window.vdsEcho?.leave('xe')
    window.vdsEcho?.leave('dieu-phoi')
  },
  methods: {
    vehicleImg(v) {
      return getVehicleImage(v)
    },
    shortTime(val) {
      return formatShortTime(val)
    },
    async onRealtimeReconnect() {
      await this.loadFleet()
    },
    async loadFleet() {
      this.loading = true
      this.loadError = ''
      try {
        const [fleetRes, tramRes] = await Promise.all([api.get('/admin/dieu-phoi'), api.get('/tram')])
        this.vehicles = fleetRes.data.xe || []
        this.counts = fleetRes.data.dem || {}
        this.stations = tramRes.data.data || tramRes.data || []
        this.markSyncedNow()
        if (this.dispatchTarget) {
          this.dispatchTarget = this.vehicles.find((v) => v.id === this.dispatchTarget.id) || null
        }
      } catch (error) {
        this.loadError = error.response?.data?.message || 'Không thể tải dữ liệu điều phối.'
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    selectVehicle(v) {
      this.selectedId = v ? v.id : null
    },
    onMarkerSelect(v) {
      if (!v) {
        this.selectedId = null
        return
      }
      this.selectedId = v.id
      this.$nextTick(() => {
        const entry = this.$refs[`ops-card-${v.id}`]
        const el = Array.isArray(entry) ? entry[0] : entry
        el?.scrollIntoView?.({ behavior: 'smooth', block: 'nearest' })
      })
    },
    openDispatchDrawer(v) {
      this.alertsOpen = false
      this.dispatchTarget = v
      this.gpsForm = { vi_do: Number(v.vi_do || 16.0544), kinh_do: Number(v.kinh_do || 108.2022) }
    },
    activeBookings(vehicle) {
      return vehicle?.don_dat_xe || []
    },
    holdBooking(vehicle) {
      return this.activeBookings(vehicle).find((b) => b.trang_thai === 'dang_giu_cho')
    },
    async toggleMaintenance(vehicle) {
      this.actionBusy = true
      const nextStatus = vehicle.trang_thai === 'bao_tri' ? 'san_sang' : 'bao_tri'
      try {
        await api.patch(`/admin/xe/${vehicle.id}/trang-thai`, { trang_thai: nextStatus })
        this.toastSuccess('Đã cập nhật trạng thái phương tiện')
        await this.loadFleet()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.actionBusy = false
      }
    },
    async releaseHold(vehicle) {
      const booking = this.holdBooking(vehicle)
      if (!booking) return
      this.actionBusy = true
      try {
        await api.post(`/admin/don-dat-xe/${booking.id}/giai-phong`)
        this.toastSuccess('Đã giải phóng giữ chỗ')
        await this.loadFleet()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.actionBusy = false
      }
    },
    async replaceVehicle(vehicle) {
      const booking = this.activeBookings(vehicle)[0]
      if (!booking) return
      this.actionBusy = true
      try {
        await api.post(`/admin/don-dat-xe/${booking.id}/xe-thay-the`)
        this.toastSuccess('Đã điều phối xe thay thế')
        await this.loadFleet()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.actionBusy = false
      }
    },
    async submitGpsUpdate() {
      if (!this.dispatchTarget) return
      this.actionBusy = true
      try {
        const { data } = await api.patch(`/admin/xe/${this.dispatchTarget.id}/gps`, this.gpsForm)
        this.toastSuccess(data.canh_bao ? 'Đã cập nhật GPS (Ngoài ranh giới Đà Nẵng)' : 'Đã cập nhật tọa độ GPS')
        await this.loadFleet()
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
.vds-ops-dispatch {
  display: flex;
  width: 100%;
  height: 100%;
  overflow: hidden;
  background: var(--vds-bg);
}

.vds-ops-list-panel {
  width: 340px;
  flex-shrink: 0;
  height: 100%;
  background: var(--vds-surface);
  border-right: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
}

.vds-ops-panel-head {
  padding: 12px;
  border-bottom: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.vds-ops-kpi-strip {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 8px;
}

.vds-kpi-chip {
  grid-column: span 2;
  padding: 8px;
  border-radius: 8px;
  background: var(--vds-surface-raised);
  border: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.vds-kpi-chip:nth-child(4),
.vds-kpi-chip:nth-child(5) {
  grid-column: span 3;
}

.vds-kpi-chip span {
  font-size: 10px;
  color: var(--vds-text-secondary);
}

.vds-kpi-chip strong {
  font-size: 15px;
  line-height: 1.1;
}

.vds-kpi-chip.is-success strong { color: var(--vds-success); }
.vds-kpi-chip.is-info strong { color: var(--vds-info); }
.vds-kpi-chip.is-warn strong { color: var(--vds-warning); }

.vds-ops-search-row {
  display: flex;
  gap: 8px;
}

.vds-ops-search-box {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0 10px;
  height: 36px;
  border-radius: 8px;
  background: var(--vds-surface-raised);
  border: 1px solid var(--vds-border);
  color: var(--vds-text-secondary);
}

.vds-ops-search-box input {
  border: none;
  background: transparent;
  color: var(--vds-text) !important;
  font-size: 13px;
  width: 100%;
  outline: none;
}

.vds-ops-search-box input::placeholder {
  color: var(--vds-text-secondary) !important;
  opacity: 0.9 !important;
}

.vds-btn-icon {
  width: 36px;
  height: 36px;
  padding: 0;
}

.vds-ops-status-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  scrollbar-width: none;
}

.vds-ops-status-pills::-webkit-scrollbar {
  display: none;
}

.vds-ops-pill {
  border: 1px solid var(--vds-border);
  background: var(--vds-surface-raised);
  color: var(--vds-text-secondary);
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 11px;
  font-weight: 500;
  white-space: nowrap;
  cursor: pointer;
}

.vds-ops-pill.active {
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  border-color: transparent;
}

.vds-ops-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 10px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vds-ops-vrow {
  display: flex;
  gap: 10px;
  padding: 8px;
  border-radius: 10px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface-raised);
  cursor: pointer;
  transition: border-color 150ms ease;
}

.vds-ops-vrow:hover {
  border-color: var(--vds-text-secondary);
}

.vds-ops-vrow.active {
  border-color: var(--vds-primary);
  background: var(--vds-primary-soft);
}

.vds-ops-vthumb {
  width: 56px;
  height: 46px;
  border-radius: 6px;
  object-fit: cover;
  flex-shrink: 0;
}

.vds-ops-vinfo {
  flex: 1;
  min-width: 0;
}

.vds-ops-vtop {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 6px;
  font-size: 13px;
}

.vds-ops-vtop strong {
  white-space: nowrap;
  flex-shrink: 0;
}

.vds-ops-vname {
  font-size: 12px;
  color: var(--vds-text);
  margin-top: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-ops-vmeta {
  display: flex;
  justify-content: space-between;
  font-size: 11px;
  color: var(--vds-text-secondary);
  margin-top: 4px;
}

.vds-ops-map-stage {
  position: relative;
  flex: 1;
  min-width: 0;
  height: 100%;
}

.vds-ops-alerts-dock {
  position: absolute;
  top: 12px;
  right: 60px;
  z-index: 460;
}

.vds-ops-alert-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border-radius: 8px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
}

.vds-ops-alert-toggle.has-alerts {
  border-color: var(--vds-danger);
  color: var(--vds-danger);
}

.vds-ops-alert-panel {
  margin-top: 8px;
  width: 280px;
  padding: 12px;
  background: var(--vds-surface);
}

.vds-alert-panel-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin-bottom: 8px;
}

.vds-alert-list {
  max-height: 200px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.vds-alert-row {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  padding: 6px 8px;
  border-radius: 6px;
  background: var(--vds-danger-soft);
  color: var(--vds-danger);
}

.vds-alert-empty {
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-dispatch-drawer {
  position: absolute;
  top: 60px;
  right: 60px;
  z-index: 470;
  width: 340px;
  max-width: calc(100% - 24px);
  max-height: calc(100% - 72px);
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 16px;
  background: var(--vds-surface);
}

.vds-dd-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 8px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--vds-border);
}

.vds-dd-sub {
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin-top: 2px;
}

.vds-dd-section {
  padding-top: 10px;
  margin-top: 10px;
  border-top: 1px solid var(--vds-border);
}

.vds-dd-section:first-of-type {
  border-top: none;
  margin-top: 0;
}

.vds-dd-label {
  font-size: 11px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 8px;
}

.vds-dd-btn-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.vds-dd-booking {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 8px;
  border-radius: 6px;
  background: var(--vds-surface-raised);
  font-size: 12px;
  margin-bottom: 6px;
}

.vds-dd-gps-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(96px, 1fr));
  gap: 8px;
}

.vds-btn-sm {
  padding: 6px 10px;
  font-size: 12px;
}

.vds-icon-btn-xs {
  border: none;
  background: transparent;
  color: var(--vds-text-secondary);
  cursor: pointer;
}

.vds-link-btn {
  border: none;
  background: transparent;
  color: var(--vds-primary);
  font-size: 12px;
  cursor: pointer;
}

.vds-spin {
  animation: vds-spin 0.8s linear infinite;
}

@keyframes vds-spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 819px) {
  .vds-ops-dispatch {
    flex-direction: column-reverse;
    height: auto;
    min-height: calc(100dvh - 56px);
  }

  .vds-ops-list-panel {
    width: 100%;
    height: auto;
    max-height: none;
    border-right: none;
    border-top: 1px solid var(--vds-border);
  }

  .vds-ops-map-stage {
    width: 100%;
    height: 400px;
    min-height: 400px;
    flex: none;
  }

  .vds-ops-alerts-dock {
    top: 12px;
    bottom: auto;
    left: 12px;
    right: auto;
  }

  .vds-dispatch-drawer {
    left: 12px;
    right: 12px;
    width: auto;
    top: 56px;
  }
}
</style>
