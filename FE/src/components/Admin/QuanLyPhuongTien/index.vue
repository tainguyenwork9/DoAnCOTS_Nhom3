<template>
  <section class="vds-admin-page">
    <div class="vds-page-head">
      <div>
        <h1 class="vds-page-h1">Quản lý phương tiện</h1>
        <p class="vds-page-sub">Duyệt xe mới đăng ký, quản lý trạm và loại xe tại Đà Nẵng</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadAll">
        <RefreshCw :size="15" />
        <span>Làm mới</span>
      </button>
    </div>

    <div class="vds-tabs-bar">
      <button
        v-for="item in tabs"
        :key="item.key"
        type="button"
        class="vds-tab-btn"
        :class="{ active: activeTab === item.key }"
        @click="activeTab = item.key"
      >
        {{ item.label }}
      </button>
    </div>

    <!-- Tab 1: Vehicle Approval -->
    <div v-if="activeTab === 'vehicles'" class="vds-card vds-table-card">
      <div class="vds-filter-strip">
        <input v-model="vehicleQuery" type="text" class="vds-input vds-filter-input" placeholder="Tìm biển số, dòng xe, chủ xe" />
        <select v-model="vehicleStatusFilter" class="vds-select vds-filter-select" aria-label="Lọc trạng thái xe">
          <option value="">Tất cả trạng thái ({{ vehicles.length }})</option>
          <option value="cho_duyet">Chờ duyệt ({{ pendingVehicleCount }})</option>
          <option value="san_sang">Sẵn sàng</option>
          <option value="dang_thue">Đang di chuyển</option>
          <option value="bao_tri">Cần bảo trì</option>
          <option value="dang_tranh_chap">Đang tranh chấp</option>
        </select>
      </div>
      <StateBox v-if="loading" variant="loading" :count="4" class="p-3" />
      <div v-else class="vds-table-wrap">
        <table class="vds-table">
          <thead>
            <tr>
              <th>Phương tiện</th>
              <th class="d-none d-xl-table-cell">Chủ xe</th>
              <th class="d-none d-lg-table-cell">Biển số</th>
              <th class="d-none d-xl-table-cell">Loại xe</th>
              <th class="d-none d-lg-table-cell">Trạng thái</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="vehicle in filteredVehicles" :key="vehicle.id">
              <td>
                <strong>{{ vehicle.hang_xe }} {{ vehicle.dong_xe }}</strong>
                <div class="d-xl-none vds-mobile-sub vds-tabular">
                  <span class="d-lg-none vds-plate me-1">{{ vehicle.bien_so }}</span>{{ categoryLabel(vehicle) }}<template v-if="vehicle.chu_xe?.ten"> · {{ vehicle.chu_xe.ten }}</template>
                </div>
                <div class="d-lg-none mt-1">
                  <StatusBadge :status="vehicle.trang_thai" />
                </div>
              </td>
              <td class="d-none d-xl-table-cell">{{ vehicle.chu_xe?.ten || '—' }}</td>
              <td class="d-none d-lg-table-cell"><span class="vds-plate">{{ vehicle.bien_so }}</span></td>
              <td class="d-none d-xl-table-cell">{{ categoryLabel(vehicle) }}</td>
              <td class="d-none d-lg-table-cell"><StatusBadge :status="vehicle.trang_thai" /></td>
              <td class="text-end text-nowrap">
                <template v-if="vehicle.trang_thai === 'cho_duyet'">
                  <button type="button" class="vds-btn-primary vds-btn-xs me-1" @click="reviewVehicle(vehicle, true)">
                    Duyệt
                  </button>
                  <button type="button" class="vds-btn-danger vds-btn-xs" @click="reviewVehicle(vehicle, false)">
                    Từ chối
                  </button>
                </template>
                <span v-else class="vds-reviewed-note">Đã kiểm duyệt</span>
              </td>
            </tr>
            <tr v-if="!filteredVehicles.length">
              <td colspan="6" class="vds-empty-cell">Không có phương tiện phù hợp</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Tab 2: Vehicle Types -->
    <div v-else-if="activeTab === 'types'" class="vds-split-grid">
      <form class="vds-card vds-form-card" @submit.prevent="saveType">
        <h2 class="vds-card-title">{{ typeForm.id ? 'Sửa loại xe' : 'Thêm loại xe' }}</h2>
        <div class="vds-field">
          <label for="type-name">Tên loại xe</label>
          <input id="type-name" v-model.trim="typeForm.ten" class="vds-input w-100" required maxlength="100" />
        </div>
        <div class="vds-field">
          <label for="type-multiplier">Hệ số giá sàn (0.1–10)</label>
          <input
            id="type-multiplier"
            v-model.number="typeForm.he_so_gia_san"
            class="vds-input w-100 vds-tabular"
            type="number"
            min="0.1"
            max="10"
            step="0.1"
            required
          />
        </div>
        <div class="vds-field">
          <label for="type-base">Giá nền theo giờ (VND)</label>
          <input id="type-base" v-model.number="typeForm.gia_nen" class="vds-input w-100 vds-tabular" type="number" min="0" step="1000" required />
          <small class="vds-hint">Giá sàn = giá nền × hệ số = {{ money(typeForm.gia_nen * typeForm.he_so_gia_san) }}/giờ</small>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button type="submit" class="vds-btn-primary">Lưu loại xe</button>
          <button v-if="typeForm.id" type="button" class="vds-btn-secondary" @click="resetType">Hủy</button>
        </div>
      </form>

      <div class="vds-card vds-table-card">
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr>
                <th>Tên loại xe</th>
                <th class="d-none d-lg-table-cell">Hệ số</th>
                <th class="d-none d-lg-table-cell">Giá nền</th>
                <th>Giá sàn/giờ</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="type in vehicleTypes" :key="type.id">
                <td>
                  <strong>{{ type.ten }}</strong>
                  <div class="d-lg-none vds-mobile-sub vds-tabular">Hệ số {{ type.he_so_gia_san }} · Nền {{ money(type.gia_nen) }}</div>
                </td>
                <td class="d-none d-lg-table-cell vds-tabular text-nowrap">{{ type.he_so_gia_san }}</td>
                <td class="d-none d-lg-table-cell vds-tabular text-nowrap">{{ money(type.gia_nen) }}</td>
                <td class="vds-tabular text-nowrap">{{ money(type.gia_nen * type.he_so_gia_san) }}</td>
                <td class="text-end text-nowrap">
                  <button type="button" class="vds-btn-secondary vds-btn-xs me-2" @click="editType(type)">Sửa</button>
                  <button type="button" class="vds-btn-danger vds-btn-xs" @click="deleteType(type)">Xóa</button>
                </td>
              </tr>
              <tr v-if="!vehicleTypes.length">
                <td colspan="5" class="vds-empty-cell">Chưa có loại xe.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Tab 3: Stations -->
    <div v-else-if="activeTab === 'stations'" class="vds-split-grid">
      <form class="vds-card vds-form-card" @submit.prevent="saveStation">
        <h2 class="vds-card-title">{{ stationForm.id ? 'Sửa trạm phương tiện' : 'Thêm trạm mới' }}</h2>
        <div class="vds-field">
          <label for="station-name">Tên trạm</label>
          <input id="station-name" v-model.trim="stationForm.ten" class="vds-input w-100" required />
        </div>
        <div class="vds-field">
          <label for="station-address">Địa chỉ</label>
          <input id="station-address" v-model.trim="stationForm.dia_chi" class="vds-input w-100" required />
        </div>
        <div class="vds-coord-grid">
          <div class="vds-field">
            <label for="station-lat">Vĩ độ</label>
            <input id="station-lat" v-model.number="stationForm.vi_do" class="vds-input w-100 vds-tabular" type="number" min="-90" max="90" step="any" required />
          </div>
          <div class="vds-field">
            <label for="station-lng">Kinh độ</label>
            <input id="station-lng" v-model.number="stationForm.kinh_do" class="vds-input w-100 vds-tabular" type="number" min="-180" max="180" step="any" required />
          </div>
        </div>
        <div class="vds-field">
          <label for="station-radius">Bán kính cho phép (mét)</label>
          <input id="station-radius" v-model.number="stationForm.ban_kinh" class="vds-input w-100 vds-tabular" type="number" min="100" max="50000" step="100" required />
        </div>
        <div class="d-flex gap-2 mt-3">
          <button type="submit" class="vds-btn-primary">Lưu trạm</button>
          <button v-if="stationForm.id" type="button" class="vds-btn-secondary" @click="resetStation">Hủy</button>
        </div>
      </form>

      <div class="vds-card vds-table-card">
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr>
                <th>Tên trạm</th>
                <th class="d-none d-xl-table-cell">Địa chỉ</th>
                <th class="d-none d-xl-table-cell">Tọa độ GPS</th>
                <th>Bán kính</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="station in stations" :key="station.id">
                <td>
                  <strong>{{ station.ten }}</strong>
                  <div class="d-xl-none vds-mobile-sub">{{ station.dia_chi }}</div>
                </td>
                <td class="d-none d-xl-table-cell">{{ station.dia_chi }}</td>
                <td class="d-none d-xl-table-cell vds-tabular text-nowrap">{{ station.vi_do }}, {{ station.kinh_do }}</td>
                <td class="vds-tabular text-nowrap">{{ station.ban_kinh }} m</td>
                <td class="text-end text-nowrap">
                  <button type="button" class="vds-btn-secondary vds-btn-xs me-2" @click="editStation(station)">Sửa</button>
                  <button type="button" class="vds-btn-danger vds-btn-xs" @click="deleteStation(station)">Xóa</button>
                </td>
              </tr>
              <tr v-if="!stations.length">
                <td colspan="5" class="vds-empty-cell">Chưa có trạm phương tiện.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Tab 4: Holidays -->
    <div v-else class="vds-split-grid">
      <form class="vds-card vds-form-card" @submit.prevent="saveHoliday">
        <h2 class="vds-card-title">Thêm ngày lễ</h2>
        <div class="vds-field">
          <label for="holiday-date">Ngày</label>
          <input id="holiday-date" v-model="holidayForm.ngay" class="vds-input w-100 vds-tabular" type="date" required />
        </div>
        <div class="vds-field">
          <label for="holiday-name">Tên ngày lễ</label>
          <input id="holiday-name" v-model.trim="holidayForm.ten" class="vds-input w-100" required maxlength="255" />
        </div>
        <p class="vds-hint">Giờ thuê rơi vào ngày lễ áp phụ thu ngày lễ của từng xe.</p>
        <div class="d-flex gap-2 mt-3">
          <button type="submit" class="vds-btn-primary">Thêm</button>
        </div>
      </form>

      <div class="vds-card vds-table-card">
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr><th>Ngày</th><th>Tên ngày lễ</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
              <tr v-for="holiday in holidays" :key="holiday.id">
                <td class="vds-tabular">{{ holiday.ngay }}</td>
                <td><strong>{{ holiday.ten }}</strong></td>
                <td class="text-end text-nowrap">
                  <button type="button" class="vds-btn-danger vds-btn-xs" @click="deleteHoliday(holiday)">Xóa</button>
                </td>
              </tr>
              <tr v-if="!holidays.length">
                <td colspan="3" class="vds-empty-cell">Chưa có ngày lễ.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import { RefreshCw } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { formatCurrency, getVehicleCategoryLabel } from '../../../utils/vehicleHelpers'

export default {
  name: 'AdminQuanLyPhuongTien',
  components: { RefreshCw, StateBox, StatusBadge },
  mixins: [toastMixin],
  data() {
    return {
      loading: true,
      activeTab: 'vehicles',
      vehicleQuery: '',
      vehicleStatusFilter: '',
      tabs: [
        { key: 'vehicles', label: 'Duyệt xe' },
        { key: 'types', label: 'Loại xe' },
        { key: 'stations', label: 'Trạm phương tiện' },
        { key: 'holidays', label: 'Ngày lễ' },
      ],
      holidays: [],
      holidayForm: { ngay: '', ten: '' },
      vehicles: [],
      vehicleTypes: [],
      stations: [],
      typeForm: { id: null, ten: '', he_so_gia_san: 1, gia_nen: 0 },
      stationForm: { id: null, ten: '', dia_chi: '', vi_do: 16.0544, kinh_do: 108.2022, ban_kinh: 1000 },
    }
  },
  computed: {
    pendingVehicleCount() {
      return this.vehicles.filter((v) => v.trang_thai === 'cho_duyet').length
    },
    filteredVehicles() {
      const q = this.vehicleQuery.trim().toLowerCase()
      return this.vehicles
        .filter((v) => {
          if (this.vehicleStatusFilter && v.trang_thai !== this.vehicleStatusFilter) return false
          if (q && !`${v.bien_so || ''} ${v.hang_xe || ''} ${v.dong_xe || ''} ${v.chu_xe?.ten || ''}`.toLowerCase().includes(q)) return false
          return true
        })
        .sort((a, b) => (a.trang_thai === 'cho_duyet' ? -1 : 1) - (b.trang_thai === 'cho_duyet' ? -1 : 1))
    },
  },
  mounted() {
    this.loadAll()
  },
  methods: {
    categoryLabel(vehicle) {
      return getVehicleCategoryLabel(vehicle)
    },
    async loadAll() {
      this.loading = true
      try {
        await Promise.all([this.loadVehicles(), this.loadTypes(), this.loadStations(), this.loadHolidays()])
      } finally {
        this.loading = false
      }
    },
    async loadVehicles() {
      try {
        const { data } = await api.get('/admin/xe')
        this.vehicles = data.data?.data || []
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async loadTypes() {
      try {
        const { data } = await api.get('/admin/loai-xe')
        this.vehicleTypes = data.data?.data || data.data || []
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async loadStations() {
      try {
        const { data } = await api.get('/admin/tram')
        this.stations = data.data?.data || data.data || []
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async reviewVehicle(vehicle, accepted) {
      try {
        await api.post(`/admin/xe/${vehicle.id}/duyet`, { chap_nhan: accepted })
        this.toastSuccess(accepted ? 'Đã duyệt phương tiện' : 'Đã từ chối phương tiện')
        await this.loadVehicles()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async saveType() {
      try {
        const payload = { ten: this.typeForm.ten, he_so_gia_san: this.typeForm.he_so_gia_san, gia_nen: this.typeForm.gia_nen }
        const isNew = !this.typeForm.id
        if (isNew) {
          await api.post('/admin/loai-xe', payload)
        } else {
          await api.put(`/admin/loai-xe/${this.typeForm.id}`, payload)
        }
        this.toastSuccess(isNew ? 'Đã thêm danh mục' : 'Đã lưu loại xe')
        this.resetType()
        await this.loadTypes()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    editType(type) {
      this.typeForm = { id: type.id, ten: type.ten, he_so_gia_san: Number(type.he_so_gia_san), gia_nen: Number(type.gia_nen || 0) }
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
    resetType() {
      this.typeForm = { id: null, ten: '', he_so_gia_san: 1, gia_nen: 0 }
    },
    async deleteType(type) {
      if (!window.confirm(`Xóa loại xe “${type.ten}”?`)) return
      try {
        await api.delete(`/admin/loai-xe/${type.id}`)
        await this.loadTypes()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async saveStation() {
      try {
        const payload = { ...this.stationForm }
        delete payload.id
        if (this.stationForm.id) {
          await api.put(`/admin/tram/${this.stationForm.id}`, payload)
        } else {
          await api.post('/admin/tram', payload)
        }
        this.toastSuccess('Đã lưu trạm')
        this.resetStation()
        await this.loadStations()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    editStation(station) {
      this.stationForm = {
        id: station.id,
        ten: station.ten,
        dia_chi: station.dia_chi,
        vi_do: Number(station.vi_do),
        kinh_do: Number(station.kinh_do),
        ban_kinh: Number(station.ban_kinh || 1000),
      }
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
    resetStation() {
      this.stationForm = { id: null, ten: '', dia_chi: '', vi_do: 16.0544, kinh_do: 108.2022, ban_kinh: 1000 }
    },
    money(value) {
      return formatCurrency(Math.ceil(Number(value || 0)))
    },
    async loadHolidays() {
      try {
        const { data } = await api.get('/admin/ngay-le')
        this.holidays = data.data || []
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async saveHoliday() {
      try {
        const { data } = await api.post('/admin/ngay-le', this.holidayForm)
        this.toastSuccess(data.message || 'Đã thêm ngày lễ')
        this.holidayForm = { ngay: '', ten: '' }
        await this.loadHolidays()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async deleteHoliday(holiday) {
      if (!window.confirm(`Xóa ngày lễ “${holiday.ten}”?`)) return
      try {
        await api.delete(`/admin/ngay-le/${holiday.id}`)
        await this.loadHolidays()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async deleteStation(station) {
      if (!window.confirm(`Xóa trạm “${station.ten}”?`)) return
      try {
        await api.delete(`/admin/tram/${station.id}`)
        await this.loadStations()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-hint {
  display: block;
  margin-top: 4px;
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-admin-page {
  max-width: 1360px;
  margin: 0 auto;
}

.vds-tabs-bar {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
  border-bottom: 1px solid var(--vds-border);
  padding-bottom: 10px;
}

.vds-tab-btn {
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.vds-filter-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--vds-border);
}

.vds-filter-input {
  flex: 1 1 200px;
  height: 34px;
  padding: 6px 10px;
  font-size: 13px;
}

.vds-filter-select {
  height: 34px;
  padding: 6px 10px;
  font-size: 13px;
}

.vds-tab-btn.active {
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  border-color: transparent;
}

.vds-table-card {
  overflow: hidden;
}

.vds-table tbody tr:last-child td {
  border-bottom: none;
}

.vds-empty-cell {
  text-align: center;
  padding: 32px !important;
  color: var(--vds-text-secondary);
}

.vds-split-grid {
  display: grid;
  grid-template-columns: minmax(260px, 320px) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.vds-form-card {
  padding: 20px;
}

.vds-card-title {
  font-size: 16px;
  font-weight: 500;
  margin: 0 0 16px;
}

.vds-field {
  margin-bottom: 12px;
}

.vds-field label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 4px;
}

.vds-coord-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.vds-btn-xs {
  min-height: 28px;
  padding: 4px 10px;
  font-size: 12px;
}

@media (max-width: 1199px) {
  .vds-split-grid {
    grid-template-columns: 1fr;
  }
}

.vds-reviewed-note {
  font-size: 13px;
  color: var(--vds-text-muted);
}
</style>
