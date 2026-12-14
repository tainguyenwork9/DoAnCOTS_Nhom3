<template>
  <section class="vds-admin-page">
    <div class="vds-page-head">
      <div>
        <h1 class="vds-page-h1">Giao dịch &amp; Tranh chấp</h1>
        <p class="vds-page-sub">Dòng tiền cọc, hoàn cọc và khiếu nại, xử lý dựa trên biên bản bàn giao</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadAll">
        <RefreshCw :size="15" />
        <span>Làm mới</span>
      </button>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />

    <template v-else>
      <div class="vds-kpi-grid vds-tabular">
        <div v-for="card in summaryCards" :key="card.key" class="vds-card vds-kpi-box">
          <span>{{ card.label }}</span>
          <strong>{{ money(transactions[card.key]) }}</strong>
          <small class="vds-kpi-sub">{{ card.note }}</small>
        </div>
      </div>

      <div class="vds-section-tabs">
        <button
          type="button"
          class="vds-sec-tab"
          :class="{ active: activeSection === 'disputes' }"
          @click="activeSection = 'disputes'"
        >
          Tranh chấp
          <span class="vds-tab-count vds-mono">{{ disputes.length }}</span>
        </button>
        <button
          type="button"
          class="vds-sec-tab"
          :class="{ active: activeSection === 'transactions' }"
          @click="activeSection = 'transactions'"
        >
          Giao dịch gần đây
          <span class="vds-tab-count vds-mono">{{ transactionRows.length }}</span>
        </button>
      </div>

      <div v-if="activeSection === 'disputes'" class="vds-card mb-4 overflow-hidden">
        <div class="vds-card-head">
          <strong>Danh sách tranh chấp</strong>
          <span class="vds-card-meta vds-mono">{{ openDisputeCount }} đang mở</span>
        </div>
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr>
                <th>Đơn thuê</th>
                <th class="d-none d-md-table-cell">Người báo</th>
                <th class="d-none d-lg-table-cell">Lý do</th>
                <th class="d-none d-md-table-cell">Trạng thái</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in disputes" :key="item.id">
                <td class="vds-tabular">
                  <strong class="vds-mono">{{ item.don_dat_xe?.ma_don || item.don_dat_xe_id }}</strong>
                  <div class="d-md-none vds-mobile-sub">
                    {{ item.nguoi_bao?.ten || '—' }} · {{ item.ly_do }}
                  </div>
                  <div class="d-md-none mt-1">
                    <StatusBadge :status="item.trang_thai" type="dispute" />
                  </div>
                </td>
                <td class="d-none d-md-table-cell">{{ item.nguoi_bao?.ten || '—' }}</td>
                <td class="d-none d-lg-table-cell">{{ item.ly_do }}</td>
                <td class="d-none d-md-table-cell"><StatusBadge :status="item.trang_thai" type="dispute" /></td>
                <td class="text-end">
                  <button type="button" class="vds-btn-secondary vds-btn-xs" @click="openEvidence(item)">
                    Phân xử
                  </button>
                </td>
              </tr>
              <tr v-if="!disputes.length">
                <td colspan="5" class="vds-empty-cell">Không có tranh chấp nào đang mở</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div v-else class="vds-card mb-4 overflow-hidden">
        <div class="vds-card-head">
          <strong>Giao dịch gần đây</strong>
          <input
            v-model="txSearch"
            type="text"
            class="vds-input vds-tx-search"
            placeholder="Tìm mã giao dịch, mã đơn"
          />
        </div>
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr>
                <th>Mã giao dịch</th>
                <th class="d-none d-xl-table-cell">Đơn thuê</th>
                <th class="d-none d-xl-table-cell">Loại</th>
                <th class="d-none d-sm-table-cell">Số tiền</th>
                <th class="d-none d-xl-table-cell">Trạng thái</th>
                <th class="d-none d-xl-table-cell">Thời điểm</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in filteredTransactions" :key="item.id">
                <td class="vds-tabular">
                  <strong class="vds-mono vds-tx-code">{{ item.ma_giao_dich }}</strong>
                  <div class="d-xl-none vds-mobile-sub">
                    {{ item.don_dat_xe?.ma_don || item.don_dat_xe_id }} · {{ typeLabel(item.loai) }}<span class="d-sm-none"> · <strong>{{ money(item.so_tien) }}</strong></span>
                  </div>
                  <div class="d-xl-none mt-1">
                    <StatusBadge :status="item.trang_thai" type="transaction" />
                  </div>
                </td>
                <td class="d-none d-xl-table-cell vds-mono">{{ item.don_dat_xe?.ma_don || item.don_dat_xe_id }}</td>
                <td class="d-none d-xl-table-cell">{{ typeLabel(item.loai) }}</td>
                <td class="d-none d-sm-table-cell vds-tabular text-nowrap"><strong>{{ money(item.so_tien) }}</strong></td>
                <td class="d-none d-xl-table-cell"><StatusBadge :status="item.trang_thai" type="transaction" /></td>
                <td class="d-none d-xl-table-cell vds-tabular text-nowrap">{{ formatTime(item.thoi_diem_thanh_toan || item.created_at) }}</td>
                <td class="text-end">
                  <button
                    v-if="['hoan_coc', 'hoan_coc_du'].includes(item.loai) && item.trang_thai !== 'thanh_cong'"
                    type="button"
                    class="vds-btn-primary vds-btn-xs"
                    @click="confirmRefund(item)"
                  >
                    Xác nhận hoàn cọc
                  </button>
                  <span v-else class="vds-tx-done">—</span>
                </td>
              </tr>
              <tr v-if="!filteredTransactions.length">
                <td colspan="7" class="vds-empty-cell">Chưa có giao dịch phù hợp</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <div v-if="selectedDispute" class="vds-evidence-backdrop" @click.self="selectedDispute = null">
      <div class="vds-evidence-panel vds-panel">
        <div class="vds-ev-head">
          <strong class="vds-tabular">
            Hộp bằng chứng · Đơn {{ evidence?.data?.don_dat_xe?.ma_don || selectedDispute.don_dat_xe_id }}
          </strong>
          <button type="button" class="vds-icon-btn" @click="selectedDispute = null">
            <X :size="18" />
          </button>
        </div>

        <div class="vds-ev-body">
          <h2 class="vds-ev-sec-title">Ảnh bàn giao / nhận xe</h2>
          <div v-if="!(evidence?.bang_giao || []).length" class="vds-ev-empty">
            Chưa ghi nhận ảnh bàn giao / nhận xe cho đơn này.
          </div>
          <div v-for="handoff in evidence?.bang_giao || []" :key="handoff.id" class="vds-ev-block">
            <p class="vds-tabular vds-ev-meta">{{ handoff.loai || handoff.trang_thai }} · {{ handoff.so_km }} km · {{ formatTime(handoff.created_at) }}</p>
            <div class="d-flex flex-wrap gap-2">
              <img
                v-for="photo in handoff.anh_ban_giao || []"
                :key="photo.id"
                :src="photo.url"
                alt="Ảnh bằng chứng bàn giao"
                class="vds-ev-photo"
              />
            </div>
          </div>

          <h2 class="vds-ev-sec-title mt-4">Lịch sử trao đổi</h2>
          <div v-if="!(evidence?.tin_nhan || []).length" class="vds-ev-empty">
            Chưa có tin nhắn trao đổi giữa các bên.
          </div>
          <article v-for="message in evidence?.tin_nhan || []" :key="message.id" class="vds-ev-msg">
            <strong>{{ message.nguoi_gui?.ten }}</strong>
            <p>{{ message.noi_dung }}</p>
            <small class="vds-tabular">{{ formatTime(message.created_at) }}</small>
          </article>

          <h2 class="vds-ev-sec-title mt-4">Nhật ký thao tác</h2>
          <div class="vds-ev-logs">
            <div v-for="log in evidence?.nhat_ky || []" :key="log.id" class="vds-ev-log vds-tabular">
              <strong>{{ logActionLabel(log.hanh_dong) }}</strong>
              <span>{{ formatTime(log.created_at) }} · {{ log.nguoi_dung_id ? `Tài khoản #${log.nguoi_dung_id}` : 'Hệ thống' }}</span>
            </div>
          </div>

          <h2 class="vds-ev-sec-title mt-4">Log định vị GPS</h2>
          <div v-if="!(evidence?.vi_tri_xe || []).length" class="vds-ev-empty">
            Chưa có dữ liệu vị trí trong thời gian thuê.
          </div>
          <div v-else class="vds-ev-logs">
            <div v-for="point in evidence.vi_tri_xe" :key="point.id" class="vds-ev-log vds-tabular">
              <strong>{{ Number(point.vi_do).toFixed(5) }}, {{ Number(point.kinh_do).toFixed(5) }}</strong>
              <span>{{ formatTime(point.thoi_diem) }}</span>
            </div>
          </div>

          <form v-if="selectedDispute.trang_thai === 'dang_mo'" class="vds-ev-form" @submit.prevent="resolveDispute">
            <h2 class="vds-ev-sec-title">Phân xử tranh chấp</h2>
            <div class="mb-3">
              <label for="outcome" class="vds-field-label">Kết quả xử lý</label>
              <textarea id="outcome" v-model.trim="resolution.ket_luan" class="vds-input w-100" rows="3" required />
            </div>
            <div class="mb-3">
              <label for="compensation" class="vds-field-label">Số tiền bồi thường (VND)</label>
              <input id="compensation" v-model.number="resolution.boi_thuong" class="vds-input w-100 vds-tabular" type="number" min="0" required />
            </div>
            <button type="submit" class="vds-btn-primary">Lưu phán quyết</button>
          </form>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import { RefreshCw, X } from 'lucide-vue-next'
import api from '../../../api'
import realtimeMixin from '../../../mixins/realtimeMixin'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { formatDateTime, getTransactionTypeLabel } from '../../../utils/vehicleHelpers'

export default {
  name: 'GiaoDichTranhChap',
  components: { RefreshCw, StateBox, StatusBadge, X },
  mixins: [realtimeMixin, toastMixin],
  data() {
    return {
      loading: true,
      activeSection: 'transactions',
      txSearch: '',
      transactions: {},
      transactionRows: [],
      disputes: [],
      selectedDispute: null,
      evidence: null,
      resolution: { ket_luan: '', boi_thuong: 0 },
      summaryCards: [
        { key: 'tong_giu_coc', label: 'Tổng tiền giữ cọc', note: 'Tổng cọc đã thu từ khách thuê' },
        { key: 'tong_hoan_coc', label: 'Tổng tiền hoàn cọc', note: 'Bao gồm hoàn hủy và hoàn dư sau phân xử' },
        { key: 'tong_doanh_thu', label: 'Doanh thu thuần', note: 'Tổng cọc trừ các khoản đã hoàn' },
      ],
    }
  },
  computed: {
    openDisputeCount() {
      return this.disputes.filter((d) => d.trang_thai === 'dang_mo').length
    },
    filteredTransactions() {
      const q = this.txSearch.trim().toLowerCase()
      if (!q) return this.transactionRows
      return this.transactionRows.filter((item) => {
        const hay = `${item.ma_giao_dich || ''} ${item.don_dat_xe?.ma_don || ''}`.toLowerCase()
        return hay.includes(q)
      })
    },
  },
  mounted() {
    this.loadAll()
    // Tranh chấp mới/được phân xử làm đổi trạng thái xe -> tải lại danh sách giao dịch, tranh chấp.
    this.listenRealtime('xe', '.xe.trang-thai', (event) => {
      if (['dang_tranh_chap', 'san_sang'].includes(event?.trang_thai)) this.loadAll()
    })
  },
  methods: {
    formatTime(val) {
      return formatDateTime(val)
    },
    typeLabel(type) {
      return getTransactionTypeLabel(type)
    },
    logActionLabel(action) {
      const map = {
        seed_demo: 'Khởi tạo dữ liệu hệ thống',
        tao_don: 'Tạo đơn đặt xe',
        giu_cho: 'Giữ chỗ phương tiện',
        duyet_don: 'Duyệt đơn thuê',
        ban_giao_xe: 'Bàn giao xe',
        nhan_lai_xe: 'Nhận lại xe',
        tao_tranh_chap: 'Mở tranh chấp',
        phan_xu_tranh_chap: 'Phân xử tranh chấp',
      }
      return map[action] || action || 'Thao tác hệ thống'
    },
    money(value) {
      return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(Number(value) || 0)
    },
    async loadAll() {
      try {
        const [transactions, disputes] = await Promise.all([api.get('/admin/giao-dich'), api.get('/admin/tranh-chap')])
        this.transactions = transactions.data
        this.transactionRows = transactions.data.data?.data || []
        this.disputes = disputes.data.data?.data || []
        if (this.loading && this.disputes.some((d) => d.trang_thai === 'dang_mo')) {
          this.activeSection = 'disputes'
        }
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async confirmRefund(item) {
      try {
        await api.post(`/admin/giao-dich/${item.id}/hoan-coc`)
        this.toastSuccess('Đã xác nhận hoàn cọc')
        await this.loadAll()
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async openEvidence(item) {
      this.selectedDispute = item
      this.evidence = null
      this.resolution = { ket_luan: '', boi_thuong: 0 }
      try {
        const { data } = await api.get(`/admin/tranh-chap/${item.id}`)
        this.evidence = data
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async resolveDispute() {
      try {
        await api.post(`/admin/tranh-chap/${this.selectedDispute.id}/phan-xu`, {
          ket_luan: this.resolution.ket_luan,
          boi_thuong: this.resolution.boi_thuong,
        })
        this.toastSuccess('Đã lưu kết quả phân xử và xử lý giao dịch liên quan')
        this.selectedDispute = null
        await this.loadAll()
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-admin-page {
  max-width: 1360px;
  margin: 0 auto;
}

.vds-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin-bottom: 20px;
}

.vds-kpi-box {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  overflow: hidden;
}

.vds-kpi-box span {
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-kpi-box strong {
  font-size: clamp(18px, 2vw, 24px);
  line-height: 1.15;
  font-weight: 500;
  white-space: nowrap;
}

.vds-kpi-sub {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-section-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.vds-sec-tab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 8px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.vds-sec-tab.active {
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  border-color: transparent;
}

.vds-tab-count {
  font-size: 12px;
  opacity: 0.85;
}

.vds-card-head {
  padding: 12px 16px;
  border-bottom: 1px solid var(--vds-border);
  font-size: 14px;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.vds-card-meta {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-tx-search {
  width: 240px;
  max-width: 100%;
  height: 32px;
  padding: 4px 10px;
  font-size: 13px;
}

.vds-tx-code {
  font-size: 12px;
}

.vds-empty-cell {
  text-align: center;
  padding: 28px !important;
  color: var(--vds-text-secondary);
}

.vds-btn-xs {
  padding: 4px 10px;
  font-size: 12px;
}

.vds-evidence-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1200;
  background: rgba(0, 0, 0, 0.65);
  display: flex;
  justify-content: flex-end;
}

.vds-evidence-panel {
  width: min(680px, 100vw);
  height: 100vh;
  border-radius: 0;
  display: flex;
  flex-direction: column;
}

.vds-ev-head {
  padding: 16px 20px;
  border-bottom: 1px solid var(--vds-border);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.vds-ev-body {
  flex: 1;
  overflow-y: auto;
  padding: 20px;
}

.vds-ev-sec-title {
  font-size: 14px;
  font-weight: 500;
  margin: 0 0 10px;
}

.vds-ev-empty {
  padding: 10px 12px;
  border: 1px dashed var(--vds-border);
  border-radius: var(--vds-radius-md);
  color: var(--vds-text-secondary);
  font-size: 13px;
}

.vds-tx-done {
  color: var(--vds-text-tertiary, var(--vds-text-secondary));
}

.vds-ev-block {
  padding: 12px;
  border-radius: 10px;
  background: var(--vds-surface-raised);
  margin-bottom: 10px;
}

.vds-ev-meta {
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin-bottom: 8px;
}

.vds-ev-photo {
  width: 150px;
  height: 110px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid var(--vds-border);
}

.vds-ev-msg {
  padding: 8px 0;
  border-bottom: 1px solid var(--vds-border);
  font-size: 13px;
}

.vds-ev-msg p {
  margin: 4px 0;
}

.vds-ev-msg small {
  color: var(--vds-text-secondary);
}

.vds-ev-logs {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.vds-ev-log {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  padding: 8px 10px;
  border-radius: 8px;
  background: var(--vds-surface-raised);
}

.vds-ev-form {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--vds-border);
}

.vds-field-label {
  display: block;
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin-bottom: 4px;
}

.vds-icon-btn {
  border: none;
  background: transparent;
  color: var(--vds-text);
  cursor: pointer;
}

@media (max-width: 767px) {
  .vds-kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
