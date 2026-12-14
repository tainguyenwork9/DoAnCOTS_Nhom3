<template>
  <div ref="mapShell" class="vds-map-shell" :class="{ 'is-dark-map': mapTheme === 'dark', 'is-raster-base': usingRasterBase, 'is-zoomed-out': zoomLevel < 13, 'is-fullscreen': isFullscreen }">
    <div ref="mapCanvas" class="vds-map-canvas" />

    <!-- Top-left search & status overlay -->
    <div class="vds-map-top-left">
      <div v-if="showPlateSearch" class="vds-map-search-box" :class="{ 'd-none d-md-flex': hideMobileSearch }">
        <Search :size="15" />
        <input
          v-model="plateQuery"
          type="text"
          class="vds-map-plate-input"
          placeholder="Tìm biển số xe..."
          @keyup.enter="jumpToPlate"
        />
        <button v-if="plateQuery" type="button" class="vds-icon-btn-xs" aria-label="Xóa" @click="plateQuery = ''">
          <X :size="14" />
        </button>
      </div>

      <div v-if="demoActive" class="vds-demo-banner">
        <Radio :size="14" />
        <span>Dữ liệu mô phỏng · Tuyến Đà Nẵng</span>
      </div>
      <div v-if="tilesOffline" class="vds-offline-map-pill">
        <span>Bản đồ nền cục bộ · Đà Nẵng</span>
      </div>
    </div>

    <!-- Top-center "Search this area" button -->
    <div v-if="areaDirty && showAreaSearch" class="vds-map-top-center">
      <button type="button" class="vds-area-btn" @click="emitSearchArea">
        <RotateCw :size="14" />
        <span>Tìm trong khu vực này</span>
      </button>
    </div>

    <!-- Top-right map controls -->
    <div class="vds-map-controls">
      <button
        type="button"
        class="vds-map-ctrl-btn"
        :class="{ active: mapTheme === 'dark' }"
        :title="mapTheme === 'dark' ? 'Chuyển bản đồ sáng' : 'Chuyển bản đồ tối'"
        @click="toggleMapTheme"
      >
        <Sun v-if="mapTheme === 'dark'" :size="16" />
        <Moon v-else :size="16" />
      </button>

      <button
        type="button"
        class="vds-map-ctrl-btn"
        :class="{ active: showStations }"
        title="Hiện / ẩn trạm xe"
        @click="toggleStations"
      >
        <MapPin :size="16" />
      </button>

      <button
        type="button"
        class="vds-map-ctrl-btn"
        :class="{ 'is-locating': locating }"
        :title="locating ? 'Đang xác định vị trí…' : 'Vị trí của tôi'"
        :aria-busy="locating"
        @click="locateUser"
      >
        <LocateFixed :size="16" />
      </button>

      <button
        type="button"
        class="vds-map-ctrl-btn"
        title="Tìm xe sẵn sàng gần nhất"
        @click="findNearestVehicle"
      >
        <Navigation :size="16" />
      </button>

      <button
        v-if="enableDemoToggle"
        type="button"
        class="vds-map-ctrl-btn"
        :class="{ active: demoActive }"
        title="Bật/tắt chế độ Demo mô phỏng GPS"
        @click="toggleDemoMode"
      >
        <Play v-if="!demoActive" :size="16" />
        <Pause v-else :size="16" />
      </button>

      <button
        type="button"
        class="vds-map-ctrl-btn"
        :title="isFullscreen ? 'Thu nhỏ bản đồ' : 'Toàn màn hình'"
        @click="toggleFullscreen"
      >
        <Minimize2 v-if="isFullscreen" :size="16" />
        <Maximize2 v-else :size="16" />
      </button>
    </div>

    <!-- Zoom +/- controls bottom-right -->
    <div class="vds-map-zoom-stack">
      <button type="button" class="vds-map-ctrl-btn" aria-label="Phóng to" @click="zoomIn">
        <Plus :size="16" />
      </button>
      <button type="button" class="vds-map-ctrl-btn" aria-label="Thu nhỏ" @click="zoomOut">
        <Minus :size="16" />
      </button>
    </div>

    <!-- Legend pill bottom-left -->
    <div class="vds-map-legend">
      <span v-for="item in legendItems" :key="item.key" class="vds-legend-item"><i :style="{ background: item.color }" />{{ item.label }}</span>
    </div>

    <!-- Floating Information Panel for Selected Vehicle -->
    <div v-if="selectedVehicleObj" class="vds-floating-info vds-panel">
      <div class="vds-fi-header">
        <img
          :src="vehicleImage(selectedVehicleObj)"
          :alt="selectedVehicleObj.dong_xe"
          class="vds-fi-thumb"
          loading="lazy"
          @error="onImageError($event, selectedVehicleObj)"
        />
        <div class="vds-fi-title-wrap">
          <div class="vds-fi-title-row">
            <strong>{{ selectedVehicleObj.hang_xe }} {{ selectedVehicleObj.dong_xe }}</strong>
            <button type="button" class="vds-icon-btn-xs" aria-label="Đóng" @click="clearSelection">
              <X :size="16" />
            </button>
          </div>
          <div class="vds-fi-sub vds-tabular">
            <span class="vds-plate">{{ selectedVehicleObj.bien_so || 'Chưa có biển số' }}</span>
            <span>·</span>
            <StatusBadge :status="selectedVehicleObj.trang_thai" />
          </div>
        </div>
      </div>

      <div class="vds-fi-grid vds-tabular">
        <div>
          <span class="vds-fi-label">Vị trí / Trạm</span>
          <strong>{{ selectedVehicleObj.tram?.ten || 'Đà Nẵng' }}</strong>
        </div>
        <div>
          <span class="vds-fi-label">Tọa độ GPS</span>
          <strong>{{ formatCoord(selectedTelemetry.lat) }}, {{ formatCoord(selectedTelemetry.lng) }}</strong>
        </div>
        <div>
          <span class="vds-fi-label">Tốc độ</span>
          <strong>{{ selectedTelemetry.speed !== null ? `${selectedTelemetry.speed} km/h` : '—' }}</strong>
        </div>
        <div>
          <span class="vds-fi-label">Hướng di chuyển</span>
          <strong>{{ selectedTelemetry.heading !== null ? `${Math.round(selectedTelemetry.heading)}°` : '—' }}</strong>
        </div>
        <div>
          <span class="vds-fi-label">Cập nhật cuối</span>
          <strong>{{ formatTime(selectedTelemetry.updatedAt || selectedVehicleObj.updated_at) }}</strong>
        </div>
        <div>
          <span class="vds-fi-label">Kết nối</span>
          <strong>{{ realtimeLabel }}</strong>
        </div>
      </div>

      <div v-if="historyNotice" class="vds-fi-notice">
        {{ historyNotice }}
      </div>

      <div class="vds-fi-actions">
        <button
          type="button"
          class="vds-btn-secondary vds-btn-sm"
          :class="{ 'is-following': followMode }"
          @click="toggleFollow"
        >
          <Crosshair :size="14" />
          <span>{{ followMode ? 'Đang theo dõi' : 'Theo dõi' }}</span>
        </button>

        <button type="button" class="vds-btn-secondary vds-btn-sm" @click="toggleHistory">
          <Route :size="14" />
          <span>Lịch sử</span>
        </button>

        <button
          v-if="canDispatch"
          type="button"
          class="vds-btn-primary vds-btn-sm"
          @click="$emit('dispatch-vehicle', selectedVehicleObj)"
        >
          <SlidersHorizontal :size="14" />
          <span>Điều phối</span>
        </button>

        <router-link
          v-else
          class="vds-btn-primary vds-btn-sm"
          :to="`/xe/${selectedVehicleObj.id}`"
        >
          <span>Chi tiết & Đặt xe</span>
        </router-link>
      </div>
    </div>
  </div>
</template>

<script>
import L from 'leaflet'
import { markRaw } from 'vue'
import {
  Crosshair,
  LocateFixed,
  Maximize2,
  MapPin,
  Minimize2,
  Minus,
  Moon,
  Navigation,
  Pause,
  Play,
  Plus,
  Radio,
  RotateCw,
  Route,
  Search,
  SlidersHorizontal,
  Sun,
  X,
} from 'lucide-vue-next'
import StatusBadge from './StatusBadge.vue'
import {
  computeBearing,
  DANANG_DEMO_ROUTES,
  formatShortTime,
  getStatusMeta,
  VEHICLE_STATUS_MAP,
  getVehicleFallbackSvg,
  getVehicleImage,
  getVehicleMarkerKind,
  haversineKm,
} from '../../utils/vehicleHelpers'
import { buildMapStyle, MAP_ATTRIBUTION } from '../../utils/mapStyle'

const DANANG_CENTER = [16.0544, 108.2022]

// Tải MapLibre (vẽ bản đồ vector) chỉ khi cần, để trang không có bản đồ không phải tải ~800 KB này
let vectorBasePromise = null
function loadVectorBase() {
  if (!vectorBasePromise) {
    vectorBasePromise = Promise.all([
      import('maplibre-gl'),
      import('maplibre-gl/dist/maplibre-gl.css'),
    ])
      .then(() => import('@maplibre/maplibre-gl-leaflet'))
      .then(() => {
        if (typeof L.maplibreGL !== 'function') throw new Error('maplibre-gl-leaflet chưa gắn vào Leaflet')
        const probe = document.createElement('canvas')
        if (!(probe.getContext('webgl2') || probe.getContext('webgl'))) throw new Error('Trình duyệt không hỗ trợ WebGL')
      })
      .catch((error) => {
        vectorBasePromise = null
        throw error
      })
  }
  return vectorBasePromise
}

// Màu trạng thái trên bản đồ: bảng màu dịu kiểu Google Maps để hòa với nền bản đồ
const MAP_STATUS_COLORS = {
  san_sang: '#188038',
  dang_thue: '#1a73e8',
  bao_tri: '#e37400',
  dang_tranh_chap: '#d93025',
  cho_duyet: '#80868b',
}
function mapStatusColor(status) {
  return MAP_STATUS_COLORS[status] || getStatusMeta(status).color
}

// Hình xe nhìn ngang, dạng phẳng (khung 40x26)
function vehicleGlyph(kind, body, detail, wheel) {
  const wheels = (a, b, r) => `
    <circle cx="${a}" cy="17.5" r="${r}" fill="${wheel}"/>
    <circle cx="${b}" cy="17.5" r="${r}" fill="${wheel}"/>
    <circle cx="${a}" cy="17.5" r="${(r * 0.4).toFixed(2)}" fill="${detail}"/>
    <circle cx="${b}" cy="17.5" r="${(r * 0.4).toFixed(2)}" fill="${detail}"/>`
  if (kind === 'motorbike') {
    return `
      <path d="M29.2 5.6 L28.2 2.4" stroke="${wheel}" stroke-width="2" stroke-linecap="round"/>
      <path d="M26.2 2.4 H30.6" stroke="${wheel}" stroke-width="2.2" stroke-linecap="round"/>
      <path d="M4 14.4 C4 11.6 5.6 10 8.4 10 H17.4 L19.4 14.2 H24.8 L28 5.4 H30.6 L33.2 12.8 C34.2 13.4 34.6 14.2 34.4 15.4 H27.2 C26.2 14.2 24.6 14 23.6 15.4 H13.4 C12.4 13.6 10.6 13 8.8 13.4 C7.4 13.8 6.6 14.6 6.3 15.4 H5 C4.4 15.4 4 15 4 14.4 Z" fill="${body}"/>
      <rect x="6.6" y="7.2" width="10.4" height="3" rx="1.5" fill="${wheel}"/>
      ${wheels(9.6, 30.4, 3.6)}`
  }
  const bolt = kind === 'electric' ? `<path d="M20.9 9.4 L17.9 13.6 H20.1 L19.3 16.4 L22.4 12.1 H20.2 Z" fill="${detail}"/>` : ''
  return `
    <path d="M2.8 15.6 V12.6 C2.8 11.4 3.6 10.7 4.8 10.4 L10.2 9.4 L14.6 5.3 C15.4 4.6 16.3 4.3 17.4 4.3 H25.8 C27.1 4.3 28.1 4.8 28.9 5.8 L32.2 9.6 L35.4 10.3 C36.6 10.6 37.2 11.4 37.2 12.6 V15.6 C37.2 16.5 36.6 17 35.8 17 H4.2 C3.4 17 2.8 16.5 2.8 15.6 Z" fill="${body}"/>
    <path d="M15.6 9.3 L17.6 6.1 H21.6 V9.3 Z" fill="${detail}" opacity="0.9"/>
    <path d="M23 6.1 H26 L28.9 9.3 H23 Z" fill="${detail}" opacity="0.9"/>
    ${bolt}
    ${wheels(10.8, 29.2, 3.8)}`
}

// Marker xe kiểu Google Maps: huy hiệu tròn nền trắng, viền xám nhạt, bóng mềm; hình xe tô màu trạng thái.
// Không xoay theo hướng (tránh lộn ngược), chỉ lật trái/phải theo hướng di chuyển.
function buildSideVehicleSvg(kind, color, heading = 0, isSelected = false, isHovered = false, theme = 'light') {
  const dark = theme === 'dark'
  const h = ((Number(heading) || 0) % 360 + 360) % 360
  const flip = h > 180 && h < 360 ? -1 : 1
  const scale = isSelected ? 1.15 : isHovered ? 1.08 : 1
  const surface = dark ? '#2d3136' : '#ffffff'
  const bg = isSelected ? color : surface
  const ring = isSelected ? surface : dark ? '#4a4f56' : '#dadce0'
  const body = isSelected ? '#ffffff' : color
  const detail = isSelected ? color : surface
  const wheel = isSelected ? '#ffffff' : dark ? '#c4c7cc' : '#3c4043'
  const shadow = dark
    ? 'drop-shadow(0 1px 2px rgba(0,0,0,0.5))'
    : 'drop-shadow(0 1px 2px rgba(60,64,67,0.3)) drop-shadow(0 1px 3px rgba(60,64,67,0.15))'

  return `
    <div style="width:34px;height:34px;transform:scale(${scale});transition:transform 160ms ease;filter:${shadow};">
      <svg width="34" height="34" viewBox="0 0 34 34">
        <circle cx="17" cy="17" r="15.5" fill="${bg}" stroke="${ring}" stroke-width="${isSelected ? 2.5 : 1}"/>
        <g transform="translate(17 17.6) scale(${0.66 * flip} 0.66) translate(-20 -11.5)">
          ${vehicleGlyph(kind, body, detail, wheel)}
        </g>
      </svg>
    </div>
  `
}

export default {
  name: 'VehicleMap',
  components: {
    Crosshair,
    LocateFixed,
    Maximize2,
    MapPin,
    Minimize2,
    Minus,
    Moon,
    Navigation,
    Pause,
    Play,
    Plus,
    Radio,
    RotateCw,
    Route,
    Search,
    SlidersHorizontal,
    StatusBadge,
    Sun,
    X,
  },
  props: {
    vehicles: { type: Array, default: () => [] },
    stations: { type: Array, default: () => [] },
    selectedId: { type: [Number, String], default: null },
    hoveredId: { type: [Number, String], default: null },
    initialTheme: { type: String, default: 'light' },
    realtimeStatus: { type: String, default: 'connecting' },
    canDispatch: { type: Boolean, default: false },
    showAreaSearch: { type: Boolean, default: true },
    showPlateSearch: { type: Boolean, default: true },
    hideMobileSearch: { type: Boolean, default: false },
    enableDemoToggle: { type: Boolean, default: true },
  },
  emits: ['select-vehicle', 'search-area', 'dispatch-vehicle', 'nearest-found', 'user-located'],
  data() {
    return {
      map: null,
      tileLayer: null,
      baseLayer: null,
      tilesOffline: false,
      markerLayer: null,
      stationLayer: null,
      routeLayer: null,
      userMarker: null,
      userAccuracyCircle: null,
      userAddress: '',
      locating: false,
      locateWatchId: null,
      locateTimer: null,
      locateBest: null,
      locateFirstFix: true,
      locateSeq: 0,
      locateHighAccuracy: true,
      vectorLayer: null,
      zoomLevel: 13,
      usingRasterBase: false,
      markerMap: markRaw(new Map()),
      animFrames: markRaw(new Map()),
      animTargets: markRaw(new Map()),
      isZooming: false,
      telemetryMap: new Map(),
      mapTheme: this.initialTheme,
      showStations: true,
      isFullscreen: false,
      followMode: false,
      areaDirty: false,
      programmaticMove: false,
      plateQuery: '',
      demoActive: false,
      demoTimer: null,
      demoProgress: markRaw(new Map()),
      historyVisible: false,
      historyNotice: '',
      userCoords: null,
    }
  },
  computed: {
    legendItems() {
      return ['san_sang', 'dang_thue', 'bao_tri', 'dang_tranh_chap'].map((key) => ({
        key,
        label: key === 'dang_tranh_chap' ? 'Tranh chấp' : VEHICLE_STATUS_MAP[key].label,
        color: mapStatusColor(key),
      }))
    },
    selectedVehicleObj() {
      if (!this.selectedId) return null
      return this.vehicles.find((v) => String(v.id) === String(this.selectedId)) || null
    },
    selectedTelemetry() {
      if (!this.selectedVehicleObj) return { lat: 0, lng: 0, speed: null, heading: null, updatedAt: null }
      const t = this.telemetryMap.get(String(this.selectedVehicleObj.id))
      if (t) return t
      return {
        lat: Number(this.selectedVehicleObj.vi_do),
        lng: Number(this.selectedVehicleObj.kinh_do),
        speed: null,
        heading: null,
        updatedAt: this.selectedVehicleObj.updated_at || null,
      }
    },
    realtimeLabel() {
      const map = {
        connecting: 'Đang kết nối',
        connected: 'Trực tuyến',
        reconnecting: 'Đang kết nối lại',
        disconnected: 'Mất kết nối',
      }
      return map[this.realtimeStatus] || 'Đang kết nối'
    },
  },
  watch: {
    vehicles: {
      handler() {
        this.syncVehiclesToMap()
      },
      deep: true,
    },
    stations: {
      handler() {
        this.renderStations()
      },
      deep: true,
    },
    selectedId(newVal) {
      this.historyNotice = ''
      this.syncVehiclesToMap()
      if (newVal) {
        const v = this.vehicles.find((item) => String(item.id) === String(newVal))
        if (v) this.panToVehicle(v)
      }
      if (this.historyVisible) this.renderHistoryRoute()
    },
    hoveredId() {
      this.syncVehiclesToMap()
    },
  },
  mounted() {
    this.initMap()
    document.addEventListener('fullscreenchange', this.onFullscreenChange)
  },
  beforeUnmount() {
    this.resizeObserver?.disconnect()
    this.resizeObserver = null
    document.removeEventListener('fullscreenchange', this.onFullscreenChange)
    this.stopDemoMode()
    this.stopLocating()
    this.animFrames.forEach((id) => cancelAnimationFrame(id))
    this.animFrames.clear()
    if (this.vectorLayer && this.map) {
      try {
        this.map.removeLayer(this.vectorLayer)
      } catch (_) {
        // ignore maplibre unmount cleanup race
      }
      this.vectorLayer = null
    }
    if (this.map) {
      this.map.remove()
      this.map = null
    }
  },
  methods: {
    vehicleImage(v) {
      return getVehicleImage(v)
    },
    onImageError(event, v) {
      if (event?.target && !event.target.dataset.vdsFallback) {
        event.target.dataset.vdsFallback = '1'
        event.target.src = getVehicleFallbackSvg(v)
      }
    },
    formatCoord(val) {
      const n = Number(val)
      return Number.isFinite(n) ? n.toFixed(5) : '—'
    },
    formatTime(val) {
      return formatShortTime(val)
    },
    initMap() {
      if (!this.$refs.mapCanvas || this.map) return

      // markRaw: không để Vue bọc Proxy quanh đối tượng Leaflet (gây giật/trễ khi zoom)
      this.map = markRaw(L.map(this.$refs.mapCanvas, {
        center: DANANG_CENTER,
        zoom: 13,
        zoomControl: false,
        attributionControl: true,
      }))

      const basePane = this.map.createPane('vdsBasePane')
      basePane.style.zIndex = '150'
      this.baseLayer = markRaw(L.layerGroup().addTo(this.map))
      this.renderDanangVectorBase()

      this.applyTileLayer()
      this.routeLayer = markRaw(L.layerGroup().addTo(this.map))
      this.stationLayer = markRaw(L.layerGroup().addTo(this.map))
      this.markerLayer = markRaw(L.layerGroup().addTo(this.map))

      this.map.on('zoomstart', () => {
        this.isZooming = true
      })
      this.map.on('zoomend', () => {
        this.isZooming = false
        this.zoomLevel = this.map.getZoom()
        // Đặt ngay các xe đang chạy hiệu ứng về đúng điểm đích sau zoom
        this.animTargets.forEach((target, key) => {
          this.markerMap.get(key)?.setLatLng(target)
        })
      })
      this.map.on('moveend zoomend', () => {
        if (!this.programmaticMove) {
          this.areaDirty = true
        }
        this.programmaticMove = false
        this.syncVehiclesToMap()
      })

      this.renderStations()
      this.syncVehiclesToMap()
      this.$nextTick(() => {
        this.map?.invalidateSize()
      })
      this.watchContainerSize()
    },
    // Khung bản đồ đổi kích thước mà cửa sổ không đổi (thu/mở danh sách xe, bố cục tải xong,
    // thanh cuộn xuất hiện...) thì Leaflet không tự biết, lớp bản đồ nền chỉ phủ kích thước cũ
    // và để lại một dải xám. Theo dõi kích thước thật của khung để cập nhật lại.
    watchContainerSize() {
      if (typeof ResizeObserver === 'undefined' || !this.$refs.mapCanvas) return
      let timer = null
      this.resizeObserver = new ResizeObserver(() => {
        clearTimeout(timer)
        timer = setTimeout(() => {
          if (!this.map) return
          const el = this.$refs.mapCanvas
          const size = this.map.getSize()
          if (el && (Math.round(el.clientWidth) !== size.x || Math.round(el.clientHeight) !== size.y)) {
            this.map.invalidateSize({ pan: false })
            // Cập nhật ngay khung lớp bản đồ nền (plugin chỉ làm ở khung hình kế tiếp)
            this.vectorLayer?._resizeContainer?.()
            this.vectorLayer?._update?.()
            this.vectorLayer?._glMap?.resize?.()
          }
        }, 60)
      })
      this.resizeObserver.observe(this.$refs.mapCanvas)
    },
    async applyTileLayer() {
      if (!this.map) return
      this.tilesOffline = false
      this.renderDanangVectorBase()

      // Đổi sáng/tối: chỉ thay style, không dựng lại lớp nền
      const glMap = this.vectorLayer?.getMaplibreMap?.()
      if (glMap) {
        glMap.setStyle(buildMapStyle(this.mapTheme))
        return
      }

      try {
        await loadVectorBase()
        if (!this.map) return
        this.vectorLayer = markRaw(
          L.maplibreGL({
            style: buildMapStyle(this.mapTheme),
            attribution: MAP_ATTRIBUTION,
          }),
        )
        this.vectorLayer.addTo(this.map)
        this.vectorLayer.getMaplibreMap()?.on('error', (e) => {
          if (e?.sourceId || e?.tile) this.tilesOffline = true
        })
        this.usingRasterBase = false
      } catch (error) {
        // Không có WebGL hoặc không tải được thư viện: quay về nền ảnh OSM
        console.warn('[VehicleMap] Không dùng được bản đồ vector, chuyển sang nền OSM.', error)
        this.applyRasterTileLayer()
      }
    },
    applyRasterTileLayer() {
      if (!this.map) return
      if (this.tileLayer) {
        this.map.removeLayer(this.tileLayer)
      }
      this.usingRasterBase = true
      this.tileLayer = markRaw(L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
      }))
      this.tileLayer.on('tileerror', () => {
        this.tilesOffline = true
      })
      this.tileLayer.on('tileload', () => {
        this.tilesOffline = false
      })
      this.tileLayer.addTo(this.map)
    },
    renderDanangVectorBase() {
      if (!this.map || !this.baseLayer) return
      this.baseLayer.clearLayers()
      const isDark = this.mapTheme === 'dark'
      const waterColor = isDark ? '#0F2236' : '#CFE3F8'
      const roadMajor = isDark ? '#2E3440' : '#FFFFFF'
      const roadMinor = isDark ? '#222730' : '#E2E8F0'
      const bridgeColor = isDark ? '#F59E0B' : '#94A3B8'
      const parkColor = isDark ? '#162820' : '#DCFCE7'
      const labelColor = isDark ? 'rgba(226,232,240,0.55)' : 'rgba(51,65,85,0.65)'

      // Vịnh Đà Nẵng & Biển Đông
      L.polygon(
        [
          [16.14, 108.13],
          [16.14, 108.23],
          [16.10, 108.232],
          [16.085, 108.215],
          [16.075, 108.195],
          [16.078, 108.16],
          [16.11, 108.13],
        ],
        { pane: 'vdsBasePane', stroke: false, fillColor: waterColor, fillOpacity: 0.9, interactive: false },
      ).addTo(this.baseLayer)

      L.polygon(
        [
          [16.14, 108.235],
          [16.14, 108.32],
          [15.98, 108.32],
          [15.98, 108.268],
          [16.045, 108.251],
          [16.075, 108.248],
          [16.105, 108.265],
        ],
        { pane: 'vdsBasePane', stroke: false, fillColor: waterColor, fillOpacity: 0.9, interactive: false },
      ).addTo(this.baseLayer)

      // Sân bay Đà Nẵng
      L.polygon(
        [
          [16.058, 108.192],
          [16.058, 108.208],
          [16.034, 108.208],
          [16.034, 108.192],
        ],
        { pane: 'vdsBasePane', color: roadMinor, weight: 1, fillColor: parkColor, fillOpacity: 0.45, interactive: false },
      ).addTo(this.baseLayer)

      // Sông Hàn
      L.polyline(
        [
          [16.098, 108.221],
          [16.082, 108.225],
          [16.071, 108.2255],
          [16.061, 108.2265],
          [16.049, 108.228],
          [16.032, 108.232],
          [16.012, 108.235],
        ],
        { pane: 'vdsBasePane', color: waterColor, weight: 18, opacity: 0.95, interactive: false },
      ).addTo(this.baseLayer)

      // Tuyến đường chính tại Đà Nẵng
      const majorRoads = [
        [[16.085, 108.222], [16.045, 108.224]], // Bạch Đằng
        [[16.085, 108.230], [16.045, 108.231]], // Trần Hưng Đạo
        [[16.054, 108.198], [16.061, 108.226], [16.061, 108.248]], // Nguyễn Văn Linh - Võ Văn Kiệt
        [[16.072, 108.205], [16.072, 108.248]], // Lê Duẩn - Phạm Văn Đồng
        [[16.079, 108.246], [16.020, 108.258]], // Võ Nguyên Giáp
        [[16.070, 108.155], [16.066, 108.205]], // Điện Biên Phủ
        [[16.082, 108.148], [16.040, 108.176]], // Tôn Đức Thắng - Trường Chinh
        [[16.092, 108.234], [16.038, 108.241]], // Ngô Quyền
      ]
      majorRoads.forEach((coords) => {
        L.polyline(coords, { pane: 'vdsBasePane', color: roadMajor, weight: 3.5, opacity: 0.85, interactive: false }).addTo(this.baseLayer)
      })

      // Các cây cầu nổi bật
      const bridges = [
        [[16.094, 108.219], [16.094, 108.228]], // Cầu Thuận Phước
        [[16.072, 108.223], [16.072, 108.230]], // Cầu Sông Hàn
        [[16.061, 108.224], [16.061, 108.230]], // Cầu Rồng
        [[16.049, 108.225], [16.049, 108.231]], // Cầu Trần Thị Lý
      ]
      bridges.forEach((coords) => {
        L.polyline(coords, { pane: 'vdsBasePane', color: bridgeColor, weight: 4.5, opacity: 0.9, interactive: false }).addTo(this.baseLayer)
      })

      // Nhãn khu vực
      const districts = [
        [16.067, 108.214, 'HẢI CHÂU'],
        [16.083, 108.242, 'SƠN TRÀ'],
        [16.066, 108.183, 'THANH KHÊ'],
        [16.038, 108.244, 'NGŨ HÀNH SƠN'],
        [16.074, 108.150, 'LIÊN CHIỂU'],
        [16.026, 108.198, 'CẨM LỆ'],
      ]
      districts.forEach(([lat, lng, title]) => {
        const icon = L.divIcon({
          className: 'vds-district-watermark',
          iconSize: [120, 20],
          iconAnchor: [60, 10],
          html: `<div style="font-size:11px;font-weight:500;letter-spacing:0.04em;color:${labelColor};text-align:center;pointer-events:none;white-space:nowrap;">${title}</div>`,
        })
        L.marker([lat, lng], { icon, pane: 'vdsBasePane', interactive: false }).addTo(this.baseLayer)
      })
    },
    toggleMapTheme() {
      this.mapTheme = this.mapTheme === 'dark' ? 'light' : 'dark'
      this.applyTileLayer()
      this.syncVehiclesToMap()
    },
    zoomIn() {
      this.map?.zoomIn()
    },
    zoomOut() {
      this.map?.zoomOut()
    },
    toggleFullscreen() {
      const el = this.$refs.mapShell
      if (!el) return
      if (!document.fullscreenElement) {
        el.requestFullscreen?.()
      } else {
        document.exitFullscreen?.()
      }
    },
    onFullscreenChange() {
      this.isFullscreen = Boolean(document.fullscreenElement)
      setTimeout(() => this.map?.invalidateSize(), 150)
    },
    toggleStations() {
      this.showStations = !this.showStations
      this.renderStations()
    },
    renderStations() {
      if (!this.stationLayer) return
      this.stationLayer.clearLayers()
      if (!this.showStations) return

      this.stations.forEach((station) => {
        const lat = Number(station.vi_do)
        const lng = Number(station.kinh_do)
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return

        const icon = L.divIcon({
          className: 'vds-station-marker',
          iconSize: [22, 22],
          iconAnchor: [11, 11],
          html: `
            <div class="vds-station-pin">
              <span class="vds-station-icon" aria-hidden="true">P</span>
              <span class="vds-station-name">Trạm ${station.ten}</span>
            </div>
          `,
        })
        L.marker([lat, lng], { icon })
          .bindTooltip(
            `Trạm ${station.ten}${station.dia_chi && !station.dia_chi.startsWith(station.ten) ? ` · ${station.dia_chi}` : ''} · bán kính ${Math.round(Number(station.ban_kinh || 0) / 100) / 10} km`,
            { direction: 'top', offset: [0, -10] },
          )
          .addTo(this.stationLayer)
      })
    },
    syncVehiclesToMap() {
      if (!this.map || !this.markerLayer) return

      const zoom = this.map.getZoom()
      const valid = this.vehicles.filter((v) => {
        const t = this.telemetryMap.get(String(v.id))
        const lat = t ? t.lat : Number(v.vi_do)
        const lng = t ? t.lng : Number(v.kinh_do)
        return Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0)
      })

      // Simple spatial grid clustering when zoomed out (< 13) and many vehicles
      if (zoom < 13 && valid.length > 10) {
        this.renderClusters(valid, zoom)
        return
      }

      // Remove stale cluster markers if any
      const activeIds = new Set(valid.map((v) => String(v.id)))
      for (const [key, marker] of this.markerMap.entries()) {
        if (key.startsWith('cluster:') || !activeIds.has(key)) {
          this.markerLayer.removeLayer(marker)
          this.markerMap.delete(key)
        }
      }

      valid.forEach((v) => {
        const idKey = String(v.id)
        const existingTelemetry = this.telemetryMap.get(idKey)
        const targetLat = this.demoActive && existingTelemetry ? existingTelemetry.lat : Number(v.vi_do)
        const targetLng = this.demoActive && existingTelemetry ? existingTelemetry.lng : Number(v.kinh_do)
        const heading = existingTelemetry?.heading ?? Number(v.huong_di_chuyen || 0)

        if (!this.demoActive) {
          const incomingTs = v.updated_at ? new Date(v.updated_at).getTime() : Date.now()
          const prevTs = existingTelemetry?.ts || 0
          if (incomingTs >= prevTs) {
            this.telemetryMap.set(idKey, {
              lat: targetLat,
              lng: targetLng,
              speed: v.toc_do ?? null,
              heading: Number.isFinite(Number(v.huong_di_chuyen)) ? Number(v.huong_di_chuyen) : null,
              updatedAt: v.updated_at || new Date().toISOString(),
              ts: incomingTs,
            })
          }
        }

        const isSelected = String(this.selectedId) === idKey
        const isHovered = String(this.hoveredId) === idKey
        const statusColor = mapStatusColor(v.trang_thai)
        const kind = getVehicleMarkerKind(v)

        const facesLeft = ((Number(heading) || 0) % 360 + 360) % 360 > 180
        const iconKey = `${kind}|${statusColor}|${facesLeft}|${isSelected}|${isHovered}|${this.mapTheme}`
        const makeIcon = () => L.divIcon({
          className: 'vds-leaflet-marker',
          iconSize: [34, 34],
          iconAnchor: [17, 17],
          html: buildSideVehicleSvg(kind, statusColor, heading, isSelected, isHovered, this.mapTheme),
        })

        const existingMarker = this.markerMap.get(idKey)
        if (existingMarker) {
          // Chỉ thay DOM icon khi giao diện thực sự đổi (tránh vẽ lại toàn bộ xe mỗi lần zoom/kéo/hover)
          if (existingMarker.vdsIconKey !== iconKey) {
            existingMarker.setIcon(makeIcon())
            existingMarker.vdsIconKey = iconKey
            existingMarker.setZIndexOffset(isSelected ? 1000 : isHovered ? 500 : 0)
          }
          const cur = existingMarker.getLatLng()
          if (Math.abs(cur.lat - targetLat) > 0.00001 || Math.abs(cur.lng - targetLng) > 0.00001) {
            this.animateMarker(idKey, existingMarker, [cur.lat, cur.lng], [targetLat, targetLng], Number(v.chu_ky_ms) || 0)
          }
        } else {
          const marker = L.marker([targetLat, targetLng], {
            icon: makeIcon(),
            zIndexOffset: isSelected ? 1000 : 0,
          })
          marker.vdsIconKey = iconKey
          marker.on('click', () => {
            this.$emit('select-vehicle', v)
          })
          marker.bindTooltip(`${v.hang_xe || ''} ${v.dong_xe || ''} · ${v.bien_so || ''}`, {
            direction: 'top',
            offset: [0, -14],
          })
          marker.addTo(this.markerLayer)
          this.markerMap.set(idKey, marker)
        }
      })

      if (this.followMode && this.selectedVehicleObj) {
        const t = this.selectedTelemetry
        if (Number.isFinite(t.lat) && Number.isFinite(t.lng)) {
          this.programmaticMove = true
          this.map.panTo([t.lat, t.lng], { animate: true })
        }
      }
    },
    renderClusters(vehicles, zoom) {
      // Dùng lại marker sẵn có theo khóa (xe đơn lẻ / cụm) thay vì xóa và tạo lại toàn bộ mỗi lần zoom
      const cellSize = zoom <= 11 ? 0.03 : 0.015
      const buckets = new Map()
      vehicles.forEach((v) => {
        const t = this.telemetryMap.get(String(v.id))
        const lat = t ? t.lat : Number(v.vi_do)
        const lng = t ? t.lng : Number(v.kinh_do)
        const key = `${Math.floor(lat / cellSize)}_${Math.floor(lng / cellSize)}`
        if (!buckets.has(key)) buckets.set(key, [])
        buckets.get(key).push({ v, lat, lng })
      })

      const wanted = new Set()
      buckets.forEach((items, key) => {
        if (items.length === 1) {
          const { v, lat, lng } = items[0]
          const idKey = String(v.id)
          const isSelected = String(this.selectedId) === idKey
          const kind = getVehicleMarkerKind(v)
          const color = mapStatusColor(v.trang_thai)
          const iconKey = `${kind}|${color}|false|${isSelected}|false|${this.mapTheme}`
          wanted.add(idKey)
          let marker = this.markerMap.get(idKey)
          if (!marker) {
            marker = L.marker([lat, lng]).addTo(this.markerLayer)
            marker.on('click', () => this.$emit('select-vehicle', v))
            marker.bindTooltip(`${v.hang_xe || ''} ${v.dong_xe || ''} · ${v.bien_so || ''}`, { direction: 'top', offset: [0, -14] })
            this.markerMap.set(idKey, marker)
          } else {
            marker.setLatLng([lat, lng])
          }
          if (marker.vdsIconKey !== iconKey) {
            marker.setIcon(L.divIcon({
              className: 'vds-leaflet-marker',
              iconSize: [34, 34],
              iconAnchor: [17, 17],
              html: buildSideVehicleSvg(kind, color, 0, isSelected, false, this.mapTheme),
            }))
            marker.vdsIconKey = iconKey
          }
          return
        }

        const avgLat = items.reduce((sum, i) => sum + i.lat, 0) / items.length
        const avgLng = items.reduce((sum, i) => sum + i.lng, 0) / items.length
        const clusterKey = `cluster:${cellSize}:${key}`
        wanted.add(clusterKey)
        let marker = this.markerMap.get(clusterKey)
        if (!marker) {
          marker = L.marker([avgLat, avgLng]).addTo(this.markerLayer)
          marker.on('click', () => {
            const at = marker.getLatLng()
            this.programmaticMove = true
            this.map.setView(at, Math.min(16, this.map.getZoom() + 2))
          })
          this.markerMap.set(clusterKey, marker)
        } else {
          marker.setLatLng([avgLat, avgLng])
        }
        if (marker.vdsIconKey !== String(items.length)) {
          marker.setIcon(L.divIcon({
            className: 'vds-cluster-marker',
            iconSize: [38, 38],
            iconAnchor: [19, 19],
            html: `<div class="vds-cluster-pill">${items.length}</div>`,
          }))
          marker.vdsIconKey = String(items.length)
        }
      })

      for (const [key, marker] of this.markerMap.entries()) {
        if (!wanted.has(key)) {
          this.markerLayer.removeLayer(marker)
          this.markerMap.delete(key)
        }
      }
    },
    clearAllVehicleMarkers() {
      this.markerMap.forEach((m) => this.markerLayer?.removeLayer(m))
      this.markerMap.clear()
    },
    // gpsMs > 0: vị trí GPS đến đều đặn, trượt tuyến tính hết chu kỳ để xe chạy liền mạch không giật
    animateMarker(idKey, marker, from, to, gpsMs = 0) {
      if (this.animFrames.has(idKey)) {
        cancelAnimationFrame(this.animFrames.get(idKey))
      }
      const prefersReduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
      if (prefersReduced) {
        marker.setLatLng(to)
        return
      }
      if (this.isZooming || !this.map?.getPanes()) {
        marker.setLatLng(to)
        return
      }
      const duration = gpsMs > 0 ? Math.min(gpsMs, 5000) : 650
      const start = performance.now()
      this.animTargets.set(idKey, to)
      const step = (now) => {
        const progress = Math.min(1, (now - start) / duration)
        // Trong lúc Leaflet đang zoom, không đổi vị trí (tránh xe lệch khỏi bản đồ); zoomend sẽ đặt đúng điểm
        if (!this.isZooming) {
          const eased = gpsMs > 0 ? progress : 1 - ((1 - progress) ** 3)
          marker.setLatLng([from[0] + (to[0] - from[0]) * eased, from[1] + (to[1] - from[1]) * eased])
        }
        if (progress < 1) {
          this.animFrames.set(idKey, requestAnimationFrame(step))
        } else {
          if (this.isZooming) marker.setLatLng(to)
          this.animFrames.delete(idKey)
          this.animTargets.delete(idKey)
        }
      }
      this.animFrames.set(idKey, requestAnimationFrame(step))
    },
    panToVehicle(v) {
      if (!this.map) return
      const t = this.telemetryMap.get(String(v.id))
      const lat = t ? t.lat : Number(v.vi_do)
      const lng = t ? t.lng : Number(v.kinh_do)
      if (!Number.isFinite(lat) || !Number.isFinite(lng)) return
      this.programmaticMove = true
      this.map.flyTo([lat, lng], Math.max(this.map.getZoom(), 15), { duration: 0.55 })
    },
    emitSearchArea() {
      if (!this.map) return
      const bounds = this.map.getBounds()
      this.areaDirty = false
      this.$emit('search-area', {
        north: bounds.getNorth(),
        south: bounds.getSouth(),
        east: bounds.getEast(),
        west: bounds.getWest(),
      })
    },
    locateUser() {
      if (!this.map) return
      if (!window.isSecureContext) {
        this.locateToast('error', 'Trình duyệt chỉ cho phép định vị trên HTTPS hoặc localhost.')
        return
      }
      if (!navigator.geolocation) {
        this.locateToast('error', 'Trình duyệt không hỗ trợ định vị.')
        return
      }
      this.stopLocating()
      this.locateSeq += 1
      this.locating = true
      this.locateBest = null
      this.locateFirstFix = true
      this.locateHighAccuracy = true
      this.checkLocationPermission()
      this.startWatch(true)
      // Giới hạn tổng: nếu tới lúc này vẫn chưa có vị trí nào thì báo rõ lý do, không im lặng
      this.locateTimer = setTimeout(() => this.finishLocating(), 20000)
    },
    async checkLocationPermission() {
      try {
        const status = await navigator.permissions?.query({ name: 'geolocation' })
        if (status?.state === 'prompt') {
          this.locateToast('info', 'Trình duyệt đang hỏi quyền vị trí — hãy bấm "Cho phép" (Allow) ở góc trên.')
        }
      } catch {
        // Trình duyệt không hỗ trợ Permissions API: bỏ qua
      }
    },
    startWatch(highAccuracy) {
      if (this.locateWatchId !== null) navigator.geolocation.clearWatch(this.locateWatchId)
      // Theo dõi vài giây để lấy được vị trí chính xác nhất (GPS / Wi-Fi), không chỉ lấy lần đầu
      this.locateWatchId = navigator.geolocation.watchPosition(
        (pos) => this.onLocationFix(pos),
        (error) => this.onLocationError(error),
        { enableHighAccuracy: highAccuracy, timeout: highAccuracy ? 10000 : 15000, maximumAge: highAccuracy ? 0 : 60000 },
      )
    },
    onLocationFix(pos) {
      const { latitude, longitude, accuracy } = pos.coords
      if (this.locateBest && accuracy >= this.locateBest.accuracy) return
      const firstFix = !this.locateBest
      this.locateBest = { lat: latitude, lng: longitude, accuracy }
      this.showUserPosition(this.locateBest)
      if (accuracy <= 25) {
        this.finishLocating()
      } else if (firstFix) {
        // Đã có vị trí: chờ thêm tối đa 8 giây để tín hiệu chính xác hơn rồi chốt
        clearTimeout(this.locateTimer)
        this.locateTimer = setTimeout(() => this.finishLocating(), 8000)
      }
    },
    onLocationError(error) {
      if (this.locateBest) {
        this.finishLocating()
        return
      }
      // GPS chính xác cao không có kết quả (máy tính không có GPS...): thử lại bằng định vị theo mạng/Wi-Fi
      if (error?.code !== 1 && this.locateHighAccuracy) {
        this.locateHighAccuracy = false
        this.startWatch(false)
        return
      }
      this.stopLocating()
      const messages = {
        1: 'Bạn đang chặn quyền vị trí. Bấm biểu tượng ổ khóa trên thanh địa chỉ → Vị trí → Cho phép, rồi bấm lại nút định vị.',
        2: 'Không xác định được vị trí. Trên Windows: Cài đặt → Quyền riêng tư & bảo mật → Vị trí → bật "Dịch vụ vị trí" và "Cho phép ứng dụng máy tính truy cập vị trí", rồi thử lại.',
        3: 'Máy không trả về vị trí. Trên Windows: Cài đặt → Quyền riêng tư & bảo mật → Vị trí → bật "Dịch vụ vị trí" và "Cho phép ứng dụng máy tính truy cập vị trí", rồi thử lại.',
      }
      this.locateToast('error', messages[error?.code] || 'Không lấy được vị trí của bạn.')
    },
    showUserPosition({ lat, lng, accuracy }) {
      const coords = [lat, lng]
      this.userCoords = coords
      if (!this.userMarker) {
        this.userAccuracyCircle = markRaw(L.circle(coords, {
          radius: accuracy,
          color: '#1a73e8',
          weight: 1,
          opacity: 0.4,
          fillColor: '#1a73e8',
          fillOpacity: 0.12,
          interactive: false,
        }).addTo(this.map))
        this.userMarker = markRaw(L.circleMarker(coords, {
          radius: 7,
          fillColor: '#1a73e8',
          color: '#FFFFFF',
          weight: 3,
          fillOpacity: 1,
        }).addTo(this.map))
      } else {
        this.userMarker.setLatLng(coords)
        this.userAccuracyCircle.setLatLng(coords).setRadius(accuracy)
      }
      this.userMarker.bindTooltip(`Vị trí của bạn (sai số ±${this.formatAccuracy(accuracy)})`)

      // Lần đầu: bay tới; các lần sau chỉ chỉnh lại khung nhìn khi chính xác hơn
      this.programmaticMove = true
      if (accuracy > 1500) {
        this.map.flyToBounds(this.userAccuracyCircle.getBounds(), { duration: this.locateFirstFix ? 0.6 : 0.3, maxZoom: 15 })
      } else {
        const zoom = accuracy <= 60 ? 17 : accuracy <= 300 ? 16 : 15
        this.map.flyTo(coords, Math.max(zoom, this.locateFirstFix ? 0 : this.map.getZoom()), { duration: this.locateFirstFix ? 0.6 : 0.3 })
      }
      this.locateFirstFix = false
    },
    async finishLocating() {
      const best = this.locateBest
      const seq = this.locateSeq
      this.stopLocating()
      if (!best) {
        this.locateToast('error', 
          'Chưa nhận được vị trí. Kiểm tra: (1) biểu tượng vị trí trên thanh địa chỉ → chọn "Luôn cho phép"; (2) Windows: Cài đặt → Quyền riêng tư & bảo mật → Vị trí → bật Dịch vụ vị trí.',
        )
        return
      }
      // Di chuyển bản đồ do định vị, không phải người dùng kéo: không hiện "Tìm trong khu vực này"
      setTimeout(() => {
        this.areaDirty = false
      }, 700)
      this.$emit('user-located', { ...best })
      if (best.accuracy > 1500) {
        this.locateToast('info', `Vị trí chỉ là ước lượng (sai số ±${this.formatAccuracy(best.accuracy)}). Bật Wi-Fi hoặc GPS để chính xác hơn.`)
      }
      const address = await this.reverseGeocode(best.lat, best.lng)
      // Bỏ qua nếu người dùng đã bấm định vị lại trong lúc đang tra địa chỉ
      if (!this.userMarker || seq !== this.locateSeq) return
      this.userAddress = address
      const el = document.createElement('div')
      el.className = 'vds-user-popup'
      const title = document.createElement('strong')
      title.textContent = 'Vị trí của bạn'
      const addr = document.createElement('div')
      addr.textContent = address || `${best.lat.toFixed(5)}, ${best.lng.toFixed(5)}`
      const acc = document.createElement('small')
      acc.textContent = `Sai số ±${this.formatAccuracy(best.accuracy)}`
      el.append(title, addr, acc)
      this.userMarker.bindPopup(el, { offset: [0, -4], maxWidth: 280 }).openPopup()
    },
    locateToast(type, message) {
      // Hướng dẫn quyền vị trí khá dài: giữ thông báo lâu hơn mặc định
      this.$toast?.[type]?.(message, { duration: 9000 })
    },
    stopLocating() {
      if (this.locateWatchId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(this.locateWatchId)
      }
      clearTimeout(this.locateTimer)
      this.locateWatchId = null
      this.locateTimer = null
      this.locating = false
    },
    async reverseGeocode(lat, lng) {
      try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=vi&lat=${lat}&lon=${lng}`
        const res = await fetch(url, { headers: { Accept: 'application/json' } })
        if (!res.ok) return ''
        const data = await res.json()
        return (data.display_name || '').replace(/, Việt Nam$/, '')
      } catch {
        return ''
      }
    },
    formatAccuracy(m) {
      return m >= 1000 ? `${(m / 1000).toFixed(1)} km` : `${Math.round(m)} m`
    },
    findNearestVehicle() {
      const origin = this.userCoords || (this.map ? [this.map.getCenter().lat, this.map.getCenter().lng] : DANANG_CENTER)
      const candidates = this.vehicles.filter((v) => v.trang_thai === 'san_sang' && Number.isFinite(Number(v.vi_do)))
      if (!candidates.length) {
        this.$toast?.info?.('Không có xe sẵn sàng nào trong danh sách hiện tại')
        return
      }
      let best = candidates[0]
      let bestDist = Infinity
      candidates.forEach((v) => {
        const d = haversineKm(origin[0], origin[1], Number(v.vi_do), Number(v.kinh_do))
        if (d < bestDist) {
          bestDist = d
          best = v
        }
      })
      this.$emit('select-vehicle', best)
      this.$emit('nearest-found', { vehicle: best, distanceKm: bestDist })
    },
    jumpToPlate() {
      const q = this.plateQuery.trim().toLowerCase()
      if (!q) return
      const found = this.vehicles.find((v) => (v.bien_so || '').toLowerCase().includes(q) || `${v.hang_xe} ${v.dong_xe}`.toLowerCase().includes(q))
      if (found) {
        this.$emit('select-vehicle', found)
      }
    },
    clearSelection() {
      this.followMode = false
      this.historyVisible = false
      this.historyNotice = ''
      this.routeLayer?.clearLayers()
      this.$emit('select-vehicle', null)
    },
    toggleFollow() {
      this.followMode = !this.followMode
      if (this.followMode && this.selectedVehicleObj) {
        this.panToVehicle(this.selectedVehicleObj)
      }
    },
    toggleHistory() {
      this.historyVisible = !this.historyVisible
      this.renderHistoryRoute()
    },
    renderHistoryRoute() {
      if (!this.routeLayer) return
      this.routeLayer.clearLayers()
      this.historyNotice = ''
      if (!this.historyVisible || !this.selectedVehicleObj) return

      if (this.demoActive) {
        const idx = Number(this.selectedVehicleObj.id || 0) % DANANG_DEMO_ROUTES.length
        const route = DANANG_DEMO_ROUTES[idx]
        L.polyline(route, { color: '#82AAFF', weight: 4, opacity: 0.9, dashArray: '6 6' }).addTo(this.routeLayer)
        this.historyNotice = 'Đang hiển thị tuyến mô phỏng tại Đà Nẵng (Dữ liệu mô phỏng).'
      } else {
        this.historyNotice = 'Bật chế độ Demo GPS trên bản đồ để xem tuyến di chuyển mô phỏng tại Đà Nẵng'
      }
    },
    toggleDemoMode() {
      if (this.demoActive) {
        this.stopDemoMode()
      } else {
        this.startDemoMode()
      }
    },
    startDemoMode() {
      this.demoActive = true
      this.vehicles.forEach((v, idx) => {
        const route = DANANG_DEMO_ROUTES[idx % DANANG_DEMO_ROUTES.length]
        this.demoProgress.set(String(v.id), { route, step: idx % route.length, t: 0 })
      })
      this.demoTimer = setInterval(() => {
        this.vehicles.forEach((v) => {
          const idKey = String(v.id)
          const state = this.demoProgress.get(idKey)
          if (!state) return
          const curr = state.route[state.step]
          const nextIdx = (state.step + 1) % state.route.length
          const next = state.route[nextIdx]
          state.t += 0.2
          if (state.t >= 1) {
            state.step = nextIdx
            state.t = 0
          }
          const lat = curr[0] + (next[0] - curr[0]) * state.t
          const lng = curr[1] + (next[1] - curr[1]) * state.t
          const heading = computeBearing(curr[0], curr[1], next[0], next[1])
          this.telemetryMap.set(idKey, {
            lat,
            lng,
            speed: 28 + (Number(v.id || 1) % 18),
            heading,
            updatedAt: new Date().toISOString(),
            ts: Date.now(),
          })
        })
        this.syncVehiclesToMap()
      }, 1500)
    },
    stopDemoMode() {
      this.demoActive = false
      if (this.demoTimer) {
        clearInterval(this.demoTimer)
        this.demoTimer = null
      }
      this.telemetryMap.clear()
      this.syncVehiclesToMap()
    },
  },
}
</script>

<style scoped>
.vds-map-shell {
  position: relative;
  width: 100%;
  height: 100%;
  min-height: 100%;
  background: var(--vds-map-bg);
  overflow: hidden;
}

.vds-map-shell.is-fullscreen {
  height: 100vh;
}

.vds-map-canvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 1;
}

/* Chỉ đảo màu khi đang dùng nền ảnh OSM dự phòng; nền vector đã có bảng màu tối riêng */
.vds-map-shell.is-dark-map.is-raster-base :deep(.leaflet-tile-pane) {
  filter: invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%);
}

.vds-map-top-left {
  position: absolute;
  top: 12px;
  left: 12px;
  z-index: 450;
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-width: calc(100% - 80px);
}

.vds-map-search-box {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--vds-surface);
  color: var(--vds-text);
  border: 1px solid var(--vds-border);
  border-radius: 10px;
  padding: 6px 10px;
  box-shadow: var(--vds-shadow-md);
  width: 220px;
}

.vds-map-plate-input {
  border: none;
  background: transparent;
  color: var(--vds-text) !important;
  font-size: 13px;
  width: 100%;
  outline: none;
}

.vds-map-plate-input::placeholder {
  color: var(--vds-text-muted);
  opacity: 1;
}

.vds-demo-banner {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 8px;
  background: #101828;
  color: var(--vds-primary);
  font-size: 12px;
  font-weight: 600;
  box-shadow: var(--vds-shadow-sm);
}

.vds-offline-map-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 8px;
  background: rgba(16, 24, 40, 0.72);
  color: #F5F5F5;
  font-size: 11px;
  font-weight: 500;
  backdrop-filter: blur(4px);
}

.vds-map-top-center {
  position: absolute;
  top: 12px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 450;
}

.vds-area-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: 999px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  box-shadow: var(--vds-shadow-md);
  cursor: pointer;
}

.vds-area-btn:hover {
  background: var(--vds-surface-raised);
}

.vds-map-controls {
  position: absolute;
  top: 12px;
  right: 12px;
  z-index: 450;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.vds-map-zoom-stack {
  position: absolute;
  right: 12px;
  bottom: 24px;
  z-index: 450;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.vds-map-ctrl-btn {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: var(--vds-shadow-sm);
  cursor: pointer;
  transition: background-color 150ms ease, color 150ms ease;
}

.vds-map-ctrl-btn:hover {
  background: var(--vds-surface-raised);
}

.vds-map-ctrl-btn.active {
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  border-color: transparent;
}
/* Cụm xe kiểu Google: nền trắng, số màu xanh */
.vds-map-shell :deep(.vds-cluster-pill) {
  background: #ffffff;
  color: #1a73e8;
  border: 1px solid #dadce0;
  box-shadow: 0 1px 2px rgba(60, 64, 67, 0.3), 0 1px 3px rgba(60, 64, 67, 0.15);
  font-weight: 600;
}

.vds-map-shell.is-dark-map :deep(.vds-cluster-pill) {
  background: #2d3136;
  color: #8ab4f8;
  border-color: #4a4f56;
}

/* Trạm xe kiểu điểm POI của Google: biểu tượng bãi xe "P" + tên trạm */
.vds-map-shell :deep(.vds-station-marker) {
  background: transparent;
  border: none;
}

.vds-map-shell :deep(.vds-station-pin) {
  position: relative;
  width: 22px;
  height: 22px;
}

.vds-map-shell :deep(.vds-station-icon) {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  background: #1a73e8;
  color: #ffffff;
  border: 2px solid #ffffff;
  box-shadow: 0 1px 2px rgba(60, 64, 67, 0.3), 0 1px 3px rgba(60, 64, 67, 0.15);
  display: flex;
  align-items: center;
  justify-content: center;
  font: 700 12px/1 system-ui, sans-serif;
}

.vds-map-shell :deep(.vds-station-name) {
  position: absolute;
  left: 27px;
  top: 50%;
  transform: translateY(-50%);
  white-space: nowrap;
  font: 600 12px/1.2 system-ui, sans-serif;
  color: #1967d2;
  text-shadow: 0 0 2px #fff, 0 0 2px #fff, 0 0 3px #fff, 0 0 3px #fff;
  pointer-events: none;
}

.vds-map-shell.is-dark-map :deep(.vds-station-icon) {
  border-color: #2d3136;
}

.vds-map-shell.is-dark-map :deep(.vds-station-name) {
  color: #8ab4f8;
  text-shadow: 0 0 2px #1f2329, 0 0 2px #1f2329, 0 0 3px #1f2329, 0 0 3px #1f2329;
}

/* Thu nhỏ bản đồ: ẩn tên trạm cho đỡ rối */
.vds-map-shell.is-zoomed-out :deep(.vds-station-name) {
  display: none;
}


.vds-map-ctrl-btn.is-locating {
  color: #1a73e8;
  animation: vds-locating 1s ease-in-out infinite alternate;
}

@keyframes vds-locating {
  from { opacity: 1; }
  to { opacity: 0.45; }
}

.vds-map-shell :deep(.vds-user-popup) {
  display: grid;
  gap: 2px;
  font-size: 13px;
  line-height: 1.4;
}

.vds-map-shell :deep(.vds-user-popup small) {
  color: #5f6368;
}

.vds-map-legend {
  position: absolute;
  left: 12px;
  bottom: 12px;
  z-index: 440;
  max-width: calc(100% - 88px);
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  padding: 6px 12px;
  border-radius: 8px;
  background: var(--vds-surface);
  border: 1px solid var(--vds-border);
  font-size: 12px;
  line-height: 16px;
  font-weight: 400;
  color: var(--vds-text-secondary);
  box-shadow: var(--vds-shadow-sm);
}

.vds-map-shell.is-dark-map :deep(.leaflet-control-attribution) {
  background: rgba(20, 23, 28, 0.86) !important;
  color: #7D8492 !important;
}

.vds-map-shell.is-dark-map :deep(.leaflet-control-attribution a) {
  color: #A3A9B5 !important;
}

.vds-legend-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.vds-legend-item i {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  display: inline-block;
}

.vds-floating-info {
  position: absolute;
  left: 16px;
  bottom: 48px;
  z-index: 460;
  width: 360px;
  max-width: calc(100% - 72px);
  max-height: calc(100% - 60px);
  overflow-y: auto;
  padding: 16px;
  background: var(--vds-surface);
  color: var(--vds-text);
}

.vds-fi-header {
  display: flex;
  gap: 12px;
  align-items: center;
  margin-bottom: 12px;
}

.vds-fi-thumb {
  width: 68px;
  height: 50px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid var(--vds-border);
  flex-shrink: 0;
}

.vds-fi-title-wrap {
  flex: 1;
  min-width: 0;
}

.vds-fi-title-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  font-size: 14px;
}

.vds-fi-title-row strong {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-fi-sub {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin-top: 4px;
}

.vds-fi-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px 12px;
  padding: 10px 0;
  border-top: 1px solid var(--vds-border);
  border-bottom: 1px solid var(--vds-border);
  font-size: 12px;
}

.vds-fi-label {
  display: block;
  font-size: 11px;
  color: var(--vds-text-secondary);
}

.vds-fi-notice {
  margin-top: 8px;
  padding: 6px 10px;
  border-radius: 6px;
  background: var(--vds-surface-raised);
  color: var(--vds-text-secondary);
  font-size: 12px;
}

.vds-fi-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.vds-btn-sm {
  padding: 6px 10px;
  font-size: 12px;
}

.vds-btn-secondary.is-following {
  border-color: var(--vds-primary);
  color: var(--vds-primary);
  background: var(--vds-primary-soft);
}

.vds-icon-btn-xs {
  border: none;
  background: transparent;
  color: var(--vds-text-secondary);
  padding: 2px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

@media (max-width: 1024px) {
  .vds-map-top-center {
    top: 56px;
  }
}

@media (max-width: 767px) {
  .vds-map-legend {
    display: none;
  }

  .vds-map-zoom-stack {
    bottom: var(--vds-map-bottom-offset, 24px);
  }

  .vds-map-shell :deep(.leaflet-bottom.leaflet-right) {
    bottom: var(--vds-map-bottom-offset, 0px);
  }

  .vds-floating-info {
    left: 12px;
    right: 12px;
    width: auto;
    max-width: none;
    bottom: var(--vds-map-bottom-offset, 16px);
  }

  .vds-map-search-box {
    width: 170px;
  }
}
</style>
