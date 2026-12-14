<template>
  <section class="vds-owner-page">
    <div class="vds-owner-head">
      <div>
        <h1 class="vds-page-h1">Đội xe của tôi</h1>
        <p class="vds-page-sub">Vị trí, trạng thái và giá thuê của từng xe bạn đang cho thuê</p>
      </div>
      <router-link class="vds-btn-primary" to="/chu-xe/xe/moi">Đăng ký xe mới</router-link>
    </div>

    <div class="vds-card p-3 mb-3">
      <input
        id="search"
        v-model="keyword"
        class="vds-input w-100"
        placeholder="Tìm theo biển số, hãng hoặc dòng xe"
      />
    </div>

    <div v-if="vehicles.length" class="vds-card vds-owner-map mb-3">
      <VehicleMap
        :vehicles="filteredVehicles"
        :stations="stations"
        :selected-id="selectedId"
        :hovered-id="hoveredId"
        :realtime-status="realtimeStatus"
        :show-plate-search="false"
        :show-area-search="false"
        :enable-demo-toggle="false"
        :hide-mobile-search="true"
        @select-vehicle="onMarkerSelect"
      />
    </div>

    <StateBox v-if="loading" variant="loading" :count="4" />
    <StateBox v-else-if="!filteredVehicles.length" variant="empty" title="Chưa có phương tiện" description="Đăng ký phương tiện đầu tiên của bạn để bắt đầu cho thuê" />

    <div v-else class="vds-card overflow-hidden">
      <div class="vds-table-wrap">
        <table class="vds-table">
          <thead>
            <tr>
              <th>Phương tiện</th>
              <th class="d-none d-lg-table-cell">Biển số</th>
              <th class="d-none d-xl-table-cell">Trạm</th>
              <th class="d-none d-lg-table-cell">Trạng thái</th>
              <th class="text-end">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="xe in filteredVehicles"
              :key="xe.id"
              :ref="`row-${xe.id}`"
              :class="{ 'is-selected': String(selectedId) === String(xe.id) }"
              @mouseenter="hoveredId = xe.id"
              @mouseleave="hoveredId = null"
              @click="selectedId = xe.id"
            >
              <td>
                <strong>{{ xe.hang_xe }} {{ xe.dong_xe }}</strong>
                <div class="d-xl-none vds-mobile-sub vds-tabular">
                  <span class="d-lg-none vds-plate me-1">{{ xe.bien_so }}</span>{{ xe.tram?.ten || 'Đà Nẵng' }}
                </div>
                <div class="d-lg-none mt-1">
                  <StatusBadge :status="xe.trang_thai" />
                </div>
              </td>
              <td class="d-none d-lg-table-cell"><span class="vds-plate">{{ xe.bien_so }}</span></td>
              <td class="d-none d-xl-table-cell">{{ xe.tram?.ten || '—' }}</td>
              <td class="d-none d-lg-table-cell"><StatusBadge :status="xe.trang_thai" /></td>
              <td class="text-end">
                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                  <router-link class="vds-btn-secondary vds-btn-xs" :to="`/chu-xe/xe/${xe.id}/sua`">Sửa</router-link>
                  <router-link class="vds-btn-secondary vds-btn-xs" :to="`/chu-xe/xe/${xe.id}/gia`">Giá thuê</router-link>
                  <button type="button" class="vds-btn-danger vds-btn-xs" @click="removeVehicle(xe)">Xóa</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import VehicleMap from '../../Shared/VehicleMap.vue'

export default {
  name: 'QuanLyPhuongTien',
  components: { StateBox, StatusBadge, VehicleMap },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return { loading: true, vehicles: [], stations: [], keyword: '', selectedId: null, hoveredId: null }
  },
  computed: {
    filteredVehicles() {
      const value = this.keyword.toLowerCase()
      return this.vehicles.filter((xe) => `${xe.bien_so} ${xe.hang_xe} ${xe.dong_xe}`.toLowerCase().includes(value))
    },
  },
  mounted() {
    this.loadVehicles()
    this.loadStations()
    this.listenRealtime('xe', '.xe.trang-thai', () => this.loadVehicles())
    const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
    if (user?.id) {
      this.listenRealtime(`nguoi-dung.${user.id}`, '.xe.vi-tri', (event) => this.updateVehiclePosition(event), { isPrivate: true })
    }
  },
  methods: {
    async loadVehicles() {
      try {
        const { data } = await api.get('/chu-xe/xe')
        this.vehicles = data.data?.data || []
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async loadStations() {
      try {
        const { data } = await api.get('/tram')
        this.stations = data.data?.data || data.data || []
      } catch {
        this.stations = []
      }
    },
    onMarkerSelect(xe) {
      if (!xe) {
        this.selectedId = null
        return
      }
      this.selectedId = xe.id
      this.$nextTick(() => {
        const ref = this.$refs[`row-${xe.id}`]
        const row = Array.isArray(ref) ? ref[0] : ref
        row?.scrollIntoView?.({ behavior: 'smooth', block: 'center' })
      })
    },
    async removeVehicle(xe) {
      if (!window.confirm(`Xóa xe ${xe.bien_so}?`)) return
      try {
        await api.delete(`/chu-xe/xe/${xe.id}`)
        this.toastSuccess('Đã xóa phương tiện')
        await this.loadVehicles()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-owner-page {
  max-width: 1200px;
  margin: 0 auto;
}

.vds-btn-xs {
  min-height: 28px;
  padding: 4px 10px;
  font-size: 12px;
}

.vds-owner-map {
  height: 320px;
  overflow: hidden;
  padding: 0;
}

@media (max-width: 575px) {
  .vds-owner-map {
    height: 240px;
  }
}

.vds-table tr.is-selected td {
  background: var(--vds-primary-soft);
}
</style>
