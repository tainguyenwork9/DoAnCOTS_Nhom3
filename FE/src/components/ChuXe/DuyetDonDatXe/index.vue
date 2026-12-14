<template>
  <section class="vds-owner-page">
    <div class="vds-owner-head">
      <div>
        <h1 class="vds-page-h1">Duyệt đơn đặt xe</h1>
        <p class="vds-page-sub">Đơn mới hiện ngay khi khách đặt cọc. Kiểm tra eKYC của khách rồi duyệt hoặc từ chối</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadOrders">Làm mới</button>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />
    <StateBox v-else-if="!orders.length" variant="empty" title="Chưa có đơn đặt xe" description="Yêu cầu đặt xe mới sẽ tự động hiển thị tại đây khi khách đặt cọc" />

    <template v-else>
      <section v-for="group in orderGroups" :key="group.key" class="vds-order-group">
        <div class="vds-group-head">
          <h2 class="vds-section-title">{{ group.title }}</h2>
          <span class="vds-group-count vds-mono">{{ group.items.length }}</span>
        </div>
        <div class="vds-card vds-order-list">
          <article v-for="order in group.items" :key="order.id" class="vds-order-row" :class="{ 'is-pending': order.trang_thai === 'cho_chu_xe_duyet' }">
            <div class="vds-order-vehicle">
              <strong class="vds-order-model">{{ order.xe?.hang_xe }} {{ order.xe?.dong_xe }}</strong>
              <div class="vds-order-sub">
                <span v-if="order.xe?.bien_so" class="vds-plate">{{ order.xe.bien_so }}</span>
                <span class="vds-mono vds-order-code">{{ order.ma_don }}</span>
              </div>
            </div>
            <dl class="vds-order-time vds-tabular">
              <dt>Nhận</dt>
              <dd>{{ formatTime(order.thoi_gian_nhan) }}</dd>
              <dt>Trả</dt>
              <dd>{{ formatTime(order.thoi_gian_tra) }}</dd>
            </dl>
            <div class="vds-order-renter">
              <span>{{ order.nguoi_thue?.ten }}</span>
              <span class="vds-order-meta vds-tabular">
                {{ order.nguoi_thue?.so_dien_thoai }} · eKYC {{ ekycLabel(order.nguoi_thue?.ho_so_ekyc?.trang_thai).toLowerCase() }}
              </span>
            </div>
            <div class="vds-order-status">
              <StatusBadge :status="order.trang_thai" type="booking" />
            </div>
            <div class="vds-order-actions">
              <button v-if="order.trang_thai === 'cho_chu_xe_duyet'" type="button" class="vds-btn-primary vds-btn-sm" @click="decide(order, true)">
                Duyệt đơn
              </button>
              <button v-if="order.trang_thai === 'cho_chu_xe_duyet'" type="button" class="vds-btn-danger vds-btn-sm" @click="decide(order, false)">
                Từ chối
              </button>
              <router-link class="vds-btn-secondary vds-btn-sm" :to="{ path: '/chat', query: { don_id: order.id } }">
                Trao đổi
              </router-link>
            </div>
          </article>
        </div>
      </section>
    </template>

    <div v-if="rejecting" class="vds-reject-backdrop" @click.self="closeReject">
      <form class="vds-reject-dialog" role="dialog" aria-modal="true" aria-labelledby="reject-title" @submit.prevent="submitReject" @keydown.esc="closeReject">
        <h2 id="reject-title" class="vds-section-title">Từ chối đơn {{ rejecting.ma_don }}</h2>
        <p class="vds-reject-note">Khách được hoàn 100% tiền cọc, xe trở lại trạng thái Sẵn sàng</p>
        <label for="reject-reason" class="vds-label">Lý do từ chối</label>
        <textarea
          id="reject-reason"
          ref="rejectReason"
          v-model="rejectReason"
          class="vds-input w-100"
          rows="3"
          maxlength="500"
          placeholder="Ví dụ: xe cần bảo dưỡng đột xuất trong khung giờ này"
        />
        <div class="vds-reject-actions">
          <button type="button" class="vds-btn-secondary" :disabled="rejectBusy" @click="closeReject">Hủy</button>
          <button type="submit" class="vds-btn-danger" :disabled="rejectBusy">
            {{ rejectBusy ? 'Đang từ chối...' : 'Từ chối' }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { formatDateTime, getStatusMeta } from '../../../utils/vehicleHelpers'

export default {
  name: 'DuyetDonDatXe',
  components: { StateBox, StatusBadge },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return { loading: true, orders: [], rejecting: null, rejectReason: '', rejectBusy: false }
  },
  computed: {
    orderGroups() {
      const pending = this.orders.filter((o) => o.trang_thai === 'cho_chu_xe_duyet')
      const others = this.orders.filter((o) => o.trang_thai !== 'cho_chu_xe_duyet')
      return [
        { key: 'pending', title: 'Chờ bạn duyệt', items: pending },
        { key: 'others', title: pending.length ? 'Các đơn khác' : 'Tất cả đơn', items: others },
      ].filter((g) => g.items.length)
    },
  },
  mounted() {
    this.loadOrders()
    // Âm báo do thanh trên cùng (TopRocker) phát; ở đây chỉ đồng bộ danh sách đơn.
    this.listenMyBookings(() => this.loadOrders())
  },
  methods: {
    formatTime(val) {
      return formatDateTime(val)
    },
    ekycLabel(status) {
      return status ? getStatusMeta(status, 'ekyc').label : 'Chưa xác thực'
    },
    async loadOrders() {
      try {
        const { data } = await api.get('/don-dat-xe/chu-xe')
        const list = Array.isArray(data?.data) ? data.data : (data?.data?.data || [])
        this.orders = list
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async decide(order, approve) {
      if (!approve) {
        this.rejecting = order
        this.rejectReason = ''
        this.$nextTick(() => this.$refs.rejectReason?.focus())
        return
      }
      try {
        await api.post(`/don-dat-xe/${order.id}/duyet`)
        this.toastSuccess('Đã duyệt đơn')
        await this.loadOrders()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    closeReject() {
      if (this.rejectBusy) return
      this.rejecting = null
    },
    async submitReject() {
      if (!this.rejecting || this.rejectBusy) return
      // Lý do trống vẫn gửi lên máy chủ để nhận đúng thông báo "Vui lòng nhập lý do từ chối"
      this.rejectBusy = true
      try {
        await api.post(`/don-dat-xe/${this.rejecting.id}/tu-choi`, { ly_do: this.rejectReason.trim() })
        this.toastSuccess('Đã từ chối đơn, hoàn 100% tiền cọc cho khách')
        this.rejecting = null
        await this.loadOrders()
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.rejectBusy = false
      }
    },
  },
}
</script>

<style scoped>
.vds-reject-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  padding: 16px;
  background: rgba(20, 23, 28, 0.48);
}

.vds-reject-dialog {
  width: min(460px, 100%);
  padding: 24px;
  border: 1px solid var(--vds-border);
  border-radius: var(--vds-radius-xl);
  background: var(--vds-surface);
  box-shadow: var(--vds-shadow-md);
}

.vds-reject-dialog .vds-section-title {
  margin: 0 0 4px;
}

.vds-reject-note {
  margin: 0 0 16px;
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-reject-dialog .vds-label {
  display: block;
  margin-bottom: 8px;
  font-size: 13px;
  font-weight: 500;
}

.vds-reject-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 16px;
}

.vds-owner-page {
  max-width: 1280px;
  margin: 0 auto;
}

.vds-order-group + .vds-order-group {
  margin-top: 32px;
}

.vds-group-head {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-bottom: 12px;
}

.vds-group-count {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-order-list {
  overflow: hidden;
}

.vds-order-row {
  display: grid;
  grid-template-columns: minmax(180px, 1.2fr) minmax(180px, 1fr) minmax(170px, 1fr) minmax(150px, 180px) auto;
  align-items: center;
  gap: 16px;
  padding: 16px 20px;
  border-bottom: 1px solid var(--vds-border);
  transition: background-color 140ms var(--vds-ease);
}

.vds-order-row:last-child {
  border-bottom: 0;
}

.vds-order-row:hover {
  background: var(--vds-surface-raised);
}

.vds-order-row.is-pending {
  box-shadow: inset 2px 0 0 var(--vds-primary);
}

.vds-order-model {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: var(--vds-text);
}

.vds-order-sub {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 4px;
  min-width: 0;
}

.vds-order-code {
  font-size: 12px;
  color: var(--vds-text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-order-time {
  display: grid;
  grid-template-columns: 36px auto;
  gap: 2px 8px;
  margin: 0;
  font-size: 13px;
}

.vds-order-time dt {
  font-weight: 400;
  color: var(--vds-text-muted);
}

.vds-order-time dd {
  margin: 0;
  color: var(--vds-text);
}

.vds-order-renter {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 14px;
  min-width: 0;
}

.vds-order-meta {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-order-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.vds-btn-sm {
  min-height: 32px;
  padding: 4px 12px;
  font-size: 13px;
}

@media (max-width: 1199px) {
  .vds-order-row {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
  }

  .vds-order-renter {
    grid-column: 1 / 2;
  }

  .vds-order-status {
    grid-column: 2 / 3;
  }

  .vds-order-actions {
    grid-column: 3 / 4;
    grid-row: 1 / 3;
    flex-direction: column;
    align-items: stretch;
  }
}

@media (max-width: 991px) {
  .vds-order-row {
    grid-template-columns: 1fr;
    gap: 12px;
    padding: 16px;
  }

  .vds-order-renter,
  .vds-order-status,
  .vds-order-actions {
    grid-column: auto;
    grid-row: auto;
  }

  .vds-order-actions {
    flex-direction: row;
    flex-wrap: wrap;
    justify-content: flex-start;
  }
}
</style>
