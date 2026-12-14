<template>
  <div class="vds-mapfirst-page" :class="{ 'is-sidebar-collapsed': sidebarCollapsed }">
    <!-- Left Search & Vehicle List Panel (Desktop 390px / Mobile Bottom Sheet) -->
    <aside
      class="vds-list-panel"
      :class="{ 'is-sheet-expanded': mobileSheetExpanded, 'is-map-focus': isMapFocus }"
    >
      <div class="vds-sheet-handle d-md-none" @click="mobileSheetExpanded = !mobileSheetExpanded">
        <span class="vds-sheet-bar" />
        <span class="vds-sheet-label vds-tabular">
          {{ filteredVehicles.length }} phương tiện · {{ mobileSheetExpanded ? 'Thu gọn' : 'Xem danh sách' }}
        </span>
      </div>

      <div class="vds-panel-head">
        <div class="vds-search-row">
          <div class="vds-search-input-wrap">
            <Search :size="16" class="vds-search-ico" />
            <input
              v-model="filters.tu_khoa"
              type="text"
              class="vds-search-field"
              placeholder="Tìm tên xe, hãng, biển số"
            />
            <button
              v-if="filters.tu_khoa"
              type="button"
              class="vds-clear-btn"
              aria-label="Xóa từ khóa"
              @click="filters.tu_khoa = ''"
            >
              <X :size="14" />
            </button>
          </div>

          <button
            type="button"
            class="vds-filter-toggle-btn"
            :class="{ active: showAdvancedFilters }"
            title="Bộ lọc nâng cao"
            @click="showAdvancedFilters = !showAdvancedFilters"
          >
            <SlidersHorizontal :size="16" />
          </button>
        </div>

        <!-- Category Pills -->
        <div class="vds-cat-pills" role="tablist">
          <button
            v-for="cat in categoryTabs"
            :key="cat.key"
            type="button"
            class="vds-cat-pill"
            :class="{ active: activeCategory === cat.key }"
            @click="activeCategory = cat.key"
          >
            {{ cat.label }}
          </button>
        </div>

        <!-- Expandable Advanced Filters -->
        <div v-if="showAdvancedFilters" class="vds-adv-filters">
          <div class="vds-adv-grid">
            <div>
              <label class="vds-adv-label">Trạm nhận xe</label>
              <select v-model="filters.tram_id" class="vds-select w-100">
                <option value="">Tất cả trạm Đà Nẵng</option>
                <option v-for="t in stations" :key="t.id" :value="t.id">{{ t.ten }}</option>
              </select>
            </div>
            <div>
              <label class="vds-adv-label">Hãng xe</label>
              <select v-model="filters.hang_xe" class="vds-select w-100">
                <option value="">Tất cả hãng</option>
                <option v-for="b in brandOptions" :key="b" :value="b">{{ b }}</option>
              </select>
            </div>
            <div>
              <label class="vds-adv-label">Nhận xe</label>
              <input v-model="filters.nhan_xe" type="datetime-local" class="vds-input w-100" />
            </div>
            <div>
              <label class="vds-adv-label">Trả xe</label>
              <input v-model="filters.tra_xe" type="datetime-local" class="vds-input w-100" />
            </div>
            <div>
              <label class="vds-adv-label">Giá tối thiểu / ngày</label>
              <input
                v-model.number="filters.gia_toi_thieu"
                type="number"
                min="0"
                step="50000"
                class="vds-input w-100 vds-tabular"
                placeholder="VD: 200000"
              />
            </div>
            <div>
              <label class="vds-adv-label">Giá tối đa / ngày</label>
              <input
                v-model.number="filters.gia_toi_da"
                type="number"
                min="0"
                step="50000"
                class="vds-input w-100 vds-tabular"
                placeholder="VD: 800000"
              />
            </div>
            <div>
              <label class="vds-adv-label">Khoảng cách tối đa (km)</label>
              <input
                v-model.number="filters.khoang_cach_km"
                type="number"
                min="1"
                class="vds-input w-100 vds-tabular"
                placeholder="VD: 10"
              />
            </div>
          </div>

          <div class="vds-adv-footer">
            <label class="vds-check-inline">
              <input v-model="filters.chi_yeu_thich" type="checkbox" />
              <span>Chỉ hiện xe yêu thích ({{ favorites.length }})</span>
            </label>
            <button type="button" class="vds-link-reset" @click="resetFilters">Đặt lại</button>
          </div>
        </div>

        <div class="vds-list-meta vds-tabular">
          <span>
            Hiển thị <strong>{{ filteredVehicles.length }}</strong> phương tiện
            <template v-if="areaBounds">trong khu vực bản đồ</template>
          </span>
          <button v-if="areaBounds" type="button" class="vds-link-reset" @click="areaBounds = null">
            Bỏ giới hạn vùng
          </button>
        </div>
      </div>

      <!-- Independent Scrollable Vehicle List -->
      <div ref="listScroller" class="vds-list-scroll">
        <StateBox v-if="loading" variant="loading" :count="5" />
        <StateBox v-else-if="loadError" variant="error" :description="loadError">
          <template #actions>
            <button type="button" class="vds-btn-primary vds-btn-sm" @click="loadData">Thử lại</button>
          </template>
        </StateBox>
        <StateBox v-else-if="!filteredVehicles.length" variant="empty" title="Không có xe phù hợp">
          <template #actions>
            <button type="button" class="vds-btn-secondary vds-btn-sm" @click="resetFilters">
              Xóa bộ lọc
            </button>
          </template>
        </StateBox>

        <article
          v-for="vehicle in filteredVehicles"
          :key="vehicle.id"
          :ref="`card-${vehicle.id}`"
          class="vds-vehicle-card"
          :class="{ 'is-selected': String(selectedId) === String(vehicle.id) }"
          @mouseenter="hoveredId = vehicle.id"
          @mouseleave="hoveredId = null"
          @click="selectVehicle(vehicle)"
        >
          <div class="vds-vc-media">
            <img
              :src="vehicleImg(vehicle)"
              :alt="`${vehicle.hang_xe} ${vehicle.dong_xe}`"
              loading="lazy"
              @error="onImageError($event, vehicle)"
            />
          </div>

          <div class="vds-vc-body">
            <div class="vds-vc-top">
              <div class="vds-vc-title-group">
                <h2 class="vds-vc-name">{{ vehicle.hang_xe }} {{ vehicle.dong_xe }}</h2>
                <div class="vds-vc-brand vds-tabular">
                  <span class="vds-plate">{{ vehicle.bien_so || 'Chưa gắn biển' }}</span>
                  <span>{{ vehicleSpecs(vehicle).seats }} chỗ · {{ vehicleSpecs(vehicle).transmission }}</span>
                </div>
              </div>

              <button
                type="button"
                class="vds-fav-btn"
                :class="{ active: isFavorite(vehicle.id) }"
                title="Lưu yêu thích trên trình duyệt"
                aria-label="Yêu thích"
                @click.stop="toggleFavorite(vehicle.id)"
              >
                <Heart :size="15" :fill="isFavorite(vehicle.id) ? 'currentColor' : 'none'" />
              </button>
            </div>

            <div class="vds-vc-loc">
              <MapPin :size="13" />
              <span>{{ vehicle.tram?.ten || 'Đà Nẵng' }}</span>
              <span v-if="distanceLabel(vehicle)" class="vds-tabular">· {{ distanceLabel(vehicle) }}</span>
            </div>

            <div class="vds-vc-bottom">
              <div class="vds-vc-price vds-tabular">
                <strong>{{ formatPrice(vehicle.bang_gia?.gia_theo_ngay || vehicle.gia_ngay) }}</strong>
                <span>/ngày</span>
              </div>

              <div class="vds-vc-actions">
                <StatusBadge :status="vehicle.trang_thai" />
                <router-link
                  :to="`/xe/${vehicle.id}`"
                  class="vds-btn-secondary vds-btn-xs"
                  @click.stop
                >
                  Chọn xe
                </router-link>
              </div>
            </div>
          </div>
        </article>
      </div>
    </aside>

    <!-- Collapse / Expand Sidebar Toggle (Desktop) -->
    <button
      type="button"
      class="vds-collapse-btn d-none d-md-flex"
      :title="sidebarCollapsed ? 'Mở danh sách xe' : 'Thu gọn danh sách xe'"
      @click="sidebarCollapsed = !sidebarCollapsed"
    >
      <ChevronRight v-if="sidebarCollapsed" :size="16" />
      <ChevronLeft v-else :size="16" />
    </button>

    <!-- Right Interactive Map -->
    <section class="vds-map-pane">
      <VehicleMap
        :vehicles="filteredVehicles"
        :stations="stations"
        :selected-id="selectedId"
        :hovered-id="hoveredId"
        :realtime-status="realtimeStatus"
        :show-plate-search="false"
        :hide-mobile-search="true"
        initial-theme="light"
        @select-vehicle="onMarkerSelect"
        @search-area="onAreaSearch"
        @nearest-found="onNearestFound"
        @user-located="onUserLocated"
      />
    </section>
  </div>
</template>

<script>
import {
  ChevronLeft,
  ChevronRight,
  Heart,
  MapPin,
  Search,
  SlidersHorizontal,
  X,
} from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import VehicleMap from '../../Shared/VehicleMap.vue'
import {
  formatCurrency,
  getVehicleFallbackSvg,
  getVehicleImage,
  getVehicleSpecs,
  haversineKm,
} from '../../../utils/vehicleHelpers'

const FAV_STORAGE_KEY = 'vds_favorites'

export default {
  name: 'TrangChu',
  components: {
    ChevronLeft,
    ChevronRight,
    Heart,
    MapPin,
    Search,
    SlidersHorizontal,
    X,
    StateBox,
    StatusBadge,
    VehicleMap,
  },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      vehicles: [],
      stations: [],
      loading: true,
      loadError: '',
      selectedId: null,
      hoveredId: null,
      sidebarCollapsed: false,
      mobileSheetExpanded: false,
      showAdvancedFilters: false,
      activeCategory: 'all',
      areaBounds: null,
      userLocation: [16.0544, 108.2022],
      favorites: JSON.parse(localStorage.getItem(FAV_STORAGE_KEY) || '[]'),
      searchTimer: null,
      debouncedKeyword: '',
      filters: {
        tu_khoa: '',
        tram_id: '',
        hang_xe: '',
        nhan_xe: '',
        tra_xe: '',
        gia_toi_thieu: '',
        gia_toi_da: '',
        khoang_cach_km: '',
        chi_yeu_thich: false,
      },
    }
  },
  computed: {
    categoryTabs() {
      const types = new Map()
      this.vehicles.forEach((v) => {
        if (v.loai_xe?.id) types.set(String(v.loai_xe.id), v.loai_xe.ten)
      })
      return [
        { key: 'all', label: 'Tất cả' },
        ...Array.from(types, ([key, label]) => ({ key, label })),
      ]
    },
    isMapFocus() {
      return Boolean(this.$route?.meta?.mapFocus)
    },
    brandOptions() {
      const set = new Set(this.vehicles.map((v) => v.hang_xe).filter(Boolean))
      return Array.from(set).sort()
    },
    filteredVehicles() {
      const q = this.debouncedKeyword.trim().toLowerCase()
      return this.vehicles.filter((v) => {
        if (this.activeCategory !== 'all' && String(v.loai_xe_id) !== this.activeCategory) {
          return false
        }
        if (q) {
          const hay = `${v.hang_xe || ''} ${v.dong_xe || ''} ${v.bien_so || ''} ${v.tram?.ten || ''}`.toLowerCase()
          if (!hay.includes(q)) return false
        }
        if (this.filters.tram_id && String(v.tram_id) !== String(this.filters.tram_id)) {
          return false
        }
        if (this.filters.hang_xe && v.hang_xe !== this.filters.hang_xe) {
          return false
        }
        if (this.filters.chi_yeu_thich && !this.favorites.includes(v.id)) {
          return false
        }
        const price = Number(v.bang_gia?.gia_theo_ngay || v.gia_ngay || 0)
        if (this.filters.gia_toi_thieu && price < Number(this.filters.gia_toi_thieu)) {
          return false
        }
        if (this.filters.gia_toi_da && price > Number(this.filters.gia_toi_da)) {
          return false
        }
        if (this.filters.khoang_cach_km && Number.isFinite(Number(v.vi_do))) {
          const d = haversineKm(this.userLocation[0], this.userLocation[1], Number(v.vi_do), Number(v.kinh_do))
          if (d > Number(this.filters.khoang_cach_km)) return false
        }
        if (this.areaBounds && Number.isFinite(Number(v.vi_do))) {
          const lat = Number(v.vi_do)
          const lng = Number(v.kinh_do)
          if (
            lat > this.areaBounds.north
            || lat < this.areaBounds.south
            || lng > this.areaBounds.east
            || lng < this.areaBounds.west
          ) {
            return false
          }
        }
        return true
      })
    },
  },
  watch: {
    isMapFocus(val) {
      this.sidebarCollapsed = val
    },
    'filters.nhan_xe'() {
      this.reloadForTimeSlot()
    },
    'filters.tra_xe'() {
      this.reloadForTimeSlot()
    },
    'filters.tu_khoa'(val) {
      clearTimeout(this.searchTimer)
      this.searchTimer = setTimeout(() => {
        this.debouncedKeyword = val
      }, 220)
    },
  },
  mounted() {
    this.sidebarCollapsed = this.isMapFocus
    this.loadData()
    this.listenRealtime('xe', '.xe.trang-thai', (event) => {
      this.applyVehicleRealtimeEvent(event)
    })
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition((pos) => {
        this.userLocation = [pos.coords.latitude, pos.coords.longitude]
      })
    }
  },
  beforeUnmount() {
    clearTimeout(this.searchTimer)
  },
  methods: {
    vehicleImg(v) {
      return getVehicleImage(v)
    },
    formatPrice(val) {
      return formatCurrency(val)
    },
    distanceLabel(v) {
      if (!Number.isFinite(Number(v.vi_do)) || !Number.isFinite(Number(v.kinh_do))) return ''
      const km = haversineKm(this.userLocation[0], this.userLocation[1], Number(v.vi_do), Number(v.kinh_do))
      return `${km.toFixed(1)} km`
    },
    async onRealtimeReconnect() {
      await this.loadData()
    },
    async loadData() {
      this.loading = true
      this.loadError = ''
      try {
        const [xeRes, tramRes] = await Promise.all([
          api.get('/xe', { params: { ...this.timeSlotParams(), per_page: 100 } }),
          api.get('/tram'),
        ])
        const rawVehicles = xeRes.data?.data?.data || xeRes.data?.data || xeRes.data || []
        const rawStations = tramRes.data?.data?.data || tramRes.data?.data || tramRes.data || []
        this.vehicles = Array.isArray(rawVehicles) ? rawVehicles : []
        this.stations = Array.isArray(rawStations) ? rawStations : []
        this.markSyncedNow()
      } catch (error) {
        this.loadError = error.response?.data?.message || 'Không thể tải danh sách phương tiện.'
      } finally {
        this.loading = false
      }
    },
    timeSlotParams() {
      const { nhan_xe: nhan, tra_xe: tra } = this.filters
      if (!nhan || !tra || new Date(tra) <= new Date(nhan)) return {}
      return { thoi_gian_nhan: nhan.replace('T', ' '), thoi_gian_tra: tra.replace('T', ' ') }
    },
    reloadForTimeSlot() {
      const { nhan_xe: nhan, tra_xe: tra } = this.filters
      if ((nhan && tra) || (!nhan && !tra)) this.loadData()
    },
    applyVehicleRealtimeEvent(event) {
      const targetId = event?.xe_id || event?.id
      if (event?.lich_thay_doi && Object.keys(this.timeSlotParams()).length) {
        this.loadData()
        return
      }
      if (!targetId) {
        this.loadData()
        return
      }
      const idx = this.vehicles.findIndex((v) => String(v.id) === String(targetId))
      if (idx >= 0) {
        if (event.trang_thai && event.trang_thai !== 'san_sang') {
          this.vehicles.splice(idx, 1)
          if (String(this.selectedId) === String(targetId)) this.selectedId = null
          this.markSyncedNow()
          return
        }
        const updated = { ...this.vehicles[idx] }
        if (event.trang_thai) updated.trang_thai = event.trang_thai
        if (event.vi_do !== undefined) updated.vi_do = event.vi_do
        if (event.kinh_do !== undefined) updated.kinh_do = event.kinh_do
        updated.updated_at = new Date().toISOString()
        this.vehicles.splice(idx, 1, updated)
        this.markSyncedNow()
      } else {
        this.loadData()
      }
    },
    selectVehicle(vehicle) {
      this.selectedId = vehicle ? vehicle.id : null
    },
    onMarkerSelect(vehicle) {
      if (!vehicle) {
        this.selectedId = null
        return
      }
      this.selectedId = vehicle.id
      this.$nextTick(() => {
        const refEntry = this.$refs[`card-${vehicle.id}`]
        const el = Array.isArray(refEntry) ? refEntry[0] : refEntry
        el?.scrollIntoView?.({ behavior: 'smooth', block: 'nearest' })
      })
    },
    onAreaSearch(bounds) {
      this.areaBounds = bounds
    },
    onUserLocated({ lat, lng }) {
      this.userLocation = [lat, lng]
    },
    onNearestFound({ vehicle, distanceKm }) {
      this.toastInfo(`Xe gần nhất: ${vehicle.hang_xe} ${vehicle.dong_xe} (${distanceKm.toFixed(1)} km)`)
    },
    isFavorite(id) {
      return this.favorites.includes(id)
    },
    vehicleSpecs(vehicle) {
      return getVehicleSpecs(vehicle)
    },
    onImageError(event, vehicle) {
      if (event?.target && !event.target.dataset.vdsFallback) {
        event.target.dataset.vdsFallback = '1'
        event.target.src = getVehicleFallbackSvg(vehicle)
      }
    },
    toggleFavorite(id) {
      if (this.isFavorite(id)) {
        this.favorites = this.favorites.filter((item) => item !== id)
      } else {
        this.favorites.push(id)
      }
      localStorage.setItem(FAV_STORAGE_KEY, JSON.stringify(this.favorites))
    },
    resetFilters() {
      this.activeCategory = 'all'
      this.areaBounds = null
      this.debouncedKeyword = ''
      this.filters = {
        tu_khoa: '',
        tram_id: '',
        hang_xe: '',
        nhan_xe: '',
        tra_xe: '',
        gia_toi_thieu: '',
        gia_toi_da: '',
        khoang_cach_km: '',
        chi_yeu_thich: false,
      }
    },
  },
}
</script>

<style scoped>
.vds-mapfirst-page {
  position: relative;
  display: flex;
  width: 100%;
  height: calc(100dvh - var(--vds-header-height));
  min-height: 0;
  overflow: hidden;
  background: var(--vds-bg);
}

.vds-list-panel {
  width: 400px;
  flex-shrink: 0;
  height: 100%;
  display: flex;
  flex-direction: column;
  background: var(--vds-surface);
  border-right: 1px solid var(--vds-border);
  transition: width 220ms var(--vds-ease);
  z-index: 20;
}

.vds-mapfirst-page.is-sidebar-collapsed .vds-list-panel {
  width: 0;
  overflow: hidden;
  border-right: none;
}

.vds-collapse-btn {
  position: absolute;
  left: 400px;
  top: 50%;
  transform: translateY(-50%);
  z-index: 480;
  width: 22px;
  height: 52px;
  border-radius: 0 8px 8px 0;
  border: 1px solid var(--vds-border);
  border-left: none;
  background: var(--vds-surface);
  color: var(--vds-text);
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: var(--vds-shadow-sm);
  transition: left 220ms var(--vds-ease);
}

.vds-mapfirst-page.is-sidebar-collapsed .vds-collapse-btn {
  left: 0;
}

.vds-panel-head {
  padding: 16px 16px 10px;
  border-bottom: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.vds-search-row {
  display: flex;
  gap: 8px;
}

.vds-search-input-wrap {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0 10px;
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--vds-border);
  background: var(--vds-bg);
}

.vds-search-ico {
  color: var(--vds-text-secondary);
  flex-shrink: 0;
}

.vds-search-field {
  border: none;
  background: transparent;
  width: 100%;
  font-size: 14px;
  color: var(--vds-text);
  outline: none;
}

.vds-clear-btn {
  border: none;
  background: transparent;
  color: var(--vds-text-secondary);
  cursor: pointer;
  padding: 2px;
  display: inline-flex;
}

.vds-filter-toggle-btn {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.vds-filter-toggle-btn.active {
  background: var(--vds-primary-soft);
  border-color: var(--vds-primary);
  color: var(--vds-primary);
}

.vds-cat-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.vds-cat-pill {
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  border-radius: 8px;
  padding: 4px 10px;
  font-size: 12px;
  font-weight: 500;
  white-space: nowrap;
  cursor: pointer;
  transition: background-color 140ms var(--vds-ease), color 140ms var(--vds-ease), border-color 140ms var(--vds-ease);
}

.vds-cat-pill.active {
  background: var(--vds-text);
  color: var(--vds-surface);
  border-color: var(--vds-text);
}

.vds-adv-filters {
  padding: 10px;
  border-radius: 10px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
}

.vds-adv-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.vds-adv-grid .vds-select,
.vds-adv-grid .vds-input {
  height: 36px;
  font-size: 13px;
  padding: 6px 10px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-adv-label {
  display: block;
  font-size: 11px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 4px;
}

.vds-adv-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 10px;
  font-size: 12px;
}

.vds-check-inline {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.vds-link-reset {
  border: none;
  background: transparent;
  color: var(--vds-primary);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.vds-list-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-list-scroll {
  flex: 1;
  overflow-y: auto;
  scrollbar-width: thin;
  padding: 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-vehicle-card {
  display: flex;
  gap: 12px;
  padding: 12px;
  border-radius: 12px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  cursor: pointer;
  transition: border-color 140ms var(--vds-ease), background-color 140ms var(--vds-ease);
}

.vds-vehicle-card:hover {
  border-color: var(--vds-border-strong);
  background: var(--vds-bg);
}

.vds-vehicle-card.is-selected {
  border-color: var(--vds-primary);
  box-shadow: inset 0 0 0 1px var(--vds-primary);
  background: var(--vds-surface);
}

.vds-vehicle-card.is-selected .vds-btn-secondary {
  background: var(--vds-primary);
  border-color: var(--vds-primary);
  color: var(--vds-primary-ink);
}

.vds-vc-media {
  width: 112px;
  height: 88px;
  border-radius: 6px;
  overflow: hidden;
  flex-shrink: 0;
  background: var(--vds-surface-raised);
}

.vds-vc-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.vds-vc-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 4px;
}

.vds-vc-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 6px;
}

.vds-vc-title-group {
  min-width: 0;
}

.vds-vc-name {
  font-size: 14px;
  font-weight: 500;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-vc-brand {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 6px;
  font-size: 12px;
  color: var(--vds-text-muted);
  margin-top: 4px;
}

.vds-fav-btn {
  border: none;
  background: transparent;
  color: var(--vds-text-secondary);
  padding: 2px;
  cursor: pointer;
}

.vds-fav-btn.active {
  color: var(--vds-danger);
}

.vds-vc-loc {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-vc-bottom {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 6px;
  margin-top: 2px;
}

.vds-vc-price {
  white-space: nowrap;
}

.vds-vc-price strong {
  font-size: 15px;
  font-weight: 500;
  color: var(--vds-text);
}

.vds-vc-price span {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-vc-actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

.vds-btn-xs {
  min-height: 28px;
  padding: 4px 10px;
  font-size: 12px;
}

.vds-map-pane {
  position: relative;
  flex: 1 1 0%;
  min-width: 0;
  height: 100%;
  min-height: 100%;
}

@media (max-width: 1024px) and (min-width: 768px) {
  .vds-list-panel {
    width: 320px;
  }

  .vds-collapse-btn {
    left: 320px;
  }

  .vds-vc-media {
    width: 78px;
    height: 68px;
  }
}

@media (max-width: 767px) {
  .vds-mapfirst-page {
    display: block;
    height: calc(100dvh - var(--vds-header-height) - 56px);
    --vds-map-bottom-offset: 170px;
  }

  .vds-map-pane {
    height: 100%;
    min-height: 260px;
  }

  .vds-cat-pill {
    padding: 4px 8px;
    font-size: 11.5px;
  }

  .vds-list-scroll {
    scrollbar-width: none;
    -ms-overflow-style: none;
    padding: 8px 12px 16px;
  }

  .vds-list-scroll::-webkit-scrollbar {
    display: none;
  }

  .vds-list-panel {
    position: fixed;
    top: auto;
    left: 0;
    right: 0;
    bottom: 56px;
    width: 100%;
    height: 162px !important;
    overflow: hidden;
    border-right: none;
    border-top: 1px solid var(--vds-border);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -8px 24px rgba(16, 24, 40, 0.12);
    z-index: 500;
    transition: height 240ms var(--vds-ease);
  }

  .vds-list-panel:not(.is-sheet-expanded) .vds-list-scroll,
  .vds-list-panel:not(.is-sheet-expanded) .vds-list-meta {
    display: none;
  }

  .vds-vc-media {
    width: 80px;
    height: 68px;
  }

  .vds-list-panel.is-sheet-expanded {
    height: 70dvh !important;
  }

  .vds-list-panel.is-map-focus:not(.is-sheet-expanded) {
    height: 120px !important;
  }

  .vds-sheet-handle {
    padding: 8px 16px 4px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    cursor: pointer;
  }

  .vds-sheet-bar {
    width: 36px;
    height: 4px;
    border-radius: 999px;
    background: var(--vds-border);
  }

  .vds-sheet-label {
    font-size: 12px;
    font-weight: 500;
    color: var(--vds-text-secondary);
  }
}
</style>
