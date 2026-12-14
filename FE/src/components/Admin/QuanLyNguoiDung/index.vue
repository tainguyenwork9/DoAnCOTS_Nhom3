<template>
  <section class="vds-admin-page">
    <div class="vds-page-head">
      <div>
        <h1 class="vds-page-h1">Quản lý người dùng</h1>
        <p class="vds-page-sub">Khóa, mở tài khoản và duyệt hồ sơ CCCD, GPLX</p>
      </div>
      <button type="button" class="vds-btn-secondary" @click="loadData">
        <RefreshCw :size="15" />
        <span>Làm mới</span>
      </button>
    </div>

    <StateBox v-if="loading" variant="loading" :count="4" />

    <div v-else class="vds-users-grid">
      <div class="vds-card vds-table-card">
        <div class="vds-card-head">
          <strong>Danh sách người dùng</strong>
          <span class="vds-mono vds-head-count">{{ filteredUsers.length }}/{{ users.length }} tài khoản</span>
        </div>
        <div class="vds-filter-strip">
          <input v-model="userQuery" type="text" class="vds-input vds-filter-input" placeholder="Tìm tên hoặc email" />
          <select v-model="roleFilter" class="vds-select vds-filter-select" aria-label="Lọc theo vai trò">
            <option value="">Tất cả vai trò</option>
            <option value="nguoi_thue">Khách thuê</option>
            <option value="chu_xe">Chủ xe</option>
            <option value="admin">Quản trị viên</option>
          </select>
          <select v-model="statusFilter" class="vds-select vds-filter-select" aria-label="Lọc theo trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="hoat_dong">Hoạt động</option>
            <option value="tam_khoa">Tạm khóa</option>
          </select>
        </div>
        <div class="vds-table-wrap">
          <table class="vds-table">
            <thead>
              <tr>
                <th>Họ tên &amp; Email</th>
                <th class="d-none d-md-table-cell">Vai trò</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in filteredUsers" :key="user.id">
                <td>
                  <strong>{{ user.ten }}</strong>
                  <div class="vds-sub-cell">{{ user.email }}</div>
                  <div class="vds-sub-cell d-md-none">{{ roleLabel(user.vai_tro?.ten) }}</div>
                </td>
                <td class="d-none d-md-table-cell text-nowrap">{{ roleLabel(user.vai_tro?.ten) }}</td>
                <td><StatusBadge :status="user.trang_thai" type="user" /></td>
                <td class="text-end text-nowrap">
                  <button
                    v-if="user.vai_tro?.ten !== 'admin'"
                    type="button"
                    class="vds-btn-secondary vds-btn-xs"
                    :disabled="togglingUserId === user.id"
                    @click="toggleStatus(user)"
                  >
                    {{ togglingUserId === user.id ? 'Đang lưu...' : (user.trang_thai === 'hoat_dong' ? 'Khóa' : 'Mở khóa') }}
                  </button>
                  <span v-else class="vds-text-muted">—</span>
                </td>
              </tr>
              <tr v-if="!filteredUsers.length">
                <td colspan="4" class="vds-empty-cell">Không có tài khoản phù hợp</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="vds-card vds-ekyc-card">
        <div class="vds-card-head">
          <strong>Danh sách hồ sơ eKYC</strong>
          <span class="vds-mono vds-head-count">{{ ekycList.length }} hồ sơ</span>
        </div>

        <div class="vds-ekyc-list">
          <StateBox v-if="!ekycList.length" variant="empty" title="Chưa có hồ sơ eKYC" description="Chưa có hồ sơ định danh nào được gửi" />
          <article v-for="item in sortedEkycList" :key="item.id" class="vds-ekyc-item">
            <div class="vds-ekyc-top">
              <strong>{{ item.nguoi_dung?.ten || `Người dùng #${item.nguoi_dung_id}` }}</strong>
              <StatusBadge :status="item.trang_thai" type="ekyc" />
            </div>
            <div class="vds-ekyc-meta vds-tabular">
              CCCD: {{ item.so_cccd }} · GPLX: {{ item.so_gplx }}
              <template v-if="item.ngay_sinh"> · Sinh {{ item.ngay_sinh }} · {{ item.gioi_tinh === 'nu' ? 'Nữ' : 'Nam' }}</template>
              · {{ roleLabel(item.nguoi_dung?.vai_tro?.ten) }}
            </div>
            <div v-if="item.ket_qua_kiem_tra" class="vds-ekyc-check">
              <span class="vds-ekyc-tag is-ok">Số CCCD đúng cấu trúc</span>
              <span class="vds-ekyc-tag" :class="item.ket_qua_kiem_tra.ma_qr === 'khop' ? 'is-ok' : 'is-warn'">
                {{ qrLabel(item.ket_qua_kiem_tra) }}
              </span>
              <span v-if="item.ket_qua_kiem_tra.can_kiem_tra_ky" class="vds-ekyc-tag is-warn">Cần kiểm tra kỹ</span>
            </div>
            <div class="vds-ekyc-photos">
              <button
                v-for="field in imageFields"
                :key="field.key"
                type="button"
                class="vds-btn-secondary vds-btn-xs"
                @click="preview(item, field.key)"
              >
                <Eye :size="13" />
                <span>{{ field.label }}</span>
              </button>
            </div>
            <div v-if="item.trang_thai === 'cho_duyet'" class="vds-ekyc-actions">
              <button
                type="button"
                class="vds-btn-primary vds-btn-xs"
                :disabled="reviewingId === item.id"
                @click="review(item, true)"
              >
                {{ reviewingId === item.id && reviewingAction === 'approve' ? 'Đang duyệt...' : 'Duyệt hồ sơ' }}
              </button>
              <button
                type="button"
                class="vds-btn-danger vds-btn-xs"
                :disabled="reviewingId === item.id"
                @click="review(item, false)"
              >
                {{ reviewingId === item.id && reviewingAction === 'reject' ? 'Đang từ chối...' : 'Từ chối' }}
              </button>
            </div>
          </article>
        </div>
      </div>
    </div>

    <div v-if="imageUrl" class="vds-modal-backdrop" @click="imageUrl = ''">
      <div class="position-relative" @click.stop>
        <button
          type="button"
          class="vds-btn-secondary vds-btn-xs position-absolute top-0 end-0 m-2"
          aria-label="Đóng ảnh"
          @click="imageUrl = ''"
        >
          Đóng ×
        </button>
        <img :src="imageUrl" alt="Ảnh xác thực eKYC" class="vds-ekyc-preview" />
      </div>
    </div>
  </section>
</template>

<script>
import { Eye, RefreshCw } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import { getRoleLabel } from '../../../utils/vehicleHelpers'

export default {
  name: 'QuanLyNguoiDung',
  components: { Eye, RefreshCw, StateBox, StatusBadge },
  mixins: [toastMixin],
  data() {
    return {
      loading: true,
      reviewingId: null,
      reviewingAction: '',
      togglingUserId: null,
      userQuery: '',
      roleFilter: '',
      statusFilter: '',
      users: [],
      ekycList: [],
      imageUrl: '',
      imageFields: [
        { key: 'anh_cccd_truoc', label: 'CCCD mặt trước' },
        { key: 'anh_cccd_sau', label: 'CCCD mặt sau' },
        { key: 'anh_gplx', label: 'GPLX' },
      ],
    }
  },
  computed: {
    filteredUsers() {
      const q = this.userQuery.trim().toLowerCase()
      return this.users.filter((u) => {
        if (this.roleFilter && u.vai_tro?.ten !== this.roleFilter) return false
        if (this.statusFilter && u.trang_thai !== this.statusFilter) return false
        if (q && !`${u.ten || ''} ${u.email || ''}`.toLowerCase().includes(q)) return false
        return true
      })
    },
    sortedEkycList() {
      return [...this.ekycList].sort((a, b) => (a.trang_thai === 'cho_duyet' ? -1 : 1) - (b.trang_thai === 'cho_duyet' ? -1 : 1))
    },
  },
  mounted() {
    this.loadData()
  },
  beforeUnmount() {
    if (this.imageUrl) URL.revokeObjectURL(this.imageUrl)
  },
  methods: {
    roleLabel(role) {
      return getRoleLabel(role)
    },
    qrLabel(result) {
      const value = result?.ma_qr
      const label = {
        khop: 'Mã QR khớp thông tin',
        khong_khop: 'Mã QR không khớp',
        khong_doc_duoc: 'Không đọc được mã QR',
      }[value] || value
      if (value !== 'khong_khop' || !result?.chi_tiet) return label
      const names = { so_cccd: 'số CCCD', ngay_sinh: 'ngày sinh', gioi_tinh: 'giới tính' }
      const lech = Object.entries(result.chi_tiet).filter(([, ok]) => ok === false).map(([key]) => names[key] || key)
      return lech.length ? `${label} (lệch ${lech.join(', ')})` : label
    },
    async loadData() {
      try {
        const [users, ekyc] = await Promise.all([api.get('/admin/nguoi-dung'), api.get('/admin/ekyc')])
        this.users = users.data.data?.data || []
        this.ekycList = ekyc.data.data?.data || []
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    async toggleStatus(user) {
      if (this.togglingUserId === user.id) return
      this.togglingUserId = user.id
      try {
        await api.patch(`/admin/nguoi-dung/${user.id}/trang-thai`)
        user.trang_thai = user.trang_thai === 'hoat_dong' ? 'tam_khoa' : 'hoat_dong'
        this.toastSuccess(user.trang_thai === 'tam_khoa' ? 'Đã khóa tài khoản' : 'Đã mở khóa tài khoản')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.togglingUserId = null
      }
    },
    async review(item, accepted) {
      if (this.reviewingId === item.id) return
      this.reviewingId = item.id
      this.reviewingAction = accepted ? 'approve' : 'reject'
      try {
        await api.patch(`/admin/ekyc/${item.id}`, {
          chap_nhan: accepted,
          ly_do: accepted ? '' : 'Thông tin cần bổ sung',
        })
        const nextStatus = accepted ? 'da_duyet' : 'tu_choi'
        item.trang_thai = nextStatus
        const user = this.users.find((u) => u.id === item.nguoi_dung_id)
        if (user) user.trang_thai_ekyc = nextStatus
        this.toastSuccess(accepted ? 'Đã duyệt hồ sơ' : 'Đã từ chối hồ sơ')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.reviewingId = null
        this.reviewingAction = ''
      }
    },
    async preview(item, field) {
      try {
        const { data } = await api.get(`/admin/ekyc/${item.id}/anh/${field}`, { responseType: 'blob' })
        if (this.imageUrl) URL.revokeObjectURL(this.imageUrl)
        this.imageUrl = URL.createObjectURL(data)
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-ekyc-check {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 12px;
  margin: 4px 0;
}

.vds-ekyc-tag {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 6px;
  font-weight: 500;
}

.vds-ekyc-tag.is-ok {
  background: var(--vds-success-soft);
  color: var(--vds-success);
}

.vds-ekyc-tag.is-warn {
  background: var(--vds-warning-soft);
  color: var(--vds-warning);
}

.vds-head-count {
  font-size: 12px;
  color: var(--vds-text-muted);
}

.vds-filter-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--vds-border);
}

.vds-filter-input {
  flex: 1 1 160px;
  height: 34px;
  padding: 6px 10px;
  font-size: 13px;
}

.vds-filter-select {
  height: 34px;
  padding: 6px 10px;
  font-size: 13px;
}

.vds-admin-page {
  max-width: 1360px;
  margin: 0 auto;
}

.vds-users-grid {
  display: grid;
  grid-template-columns: 1.3fr 1fr;
  gap: 20px;
  align-items: start;
}

.vds-card-head {
  padding: 16px 16px;
  border-bottom: 1px solid var(--vds-border);
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 14px;
}

.vds-sub-cell {
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-ekyc-list {
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-ekyc-item {
  padding: 12px;
  border-radius: 10px;
  background: var(--vds-surface-raised);
  border: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vds-ekyc-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.vds-ekyc-meta {
  font-size: 12px;
  color: var(--vds-text-secondary);
}

.vds-ekyc-photos,
.vds-ekyc-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.vds-btn-xs {
  min-height: 28px;
  padding: 4px 10px;
  font-size: 12px;
}

.vds-empty-cell {
  text-align: center;
  padding: 28px !important;
  color: var(--vds-text-secondary);
}

.vds-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  background: rgba(0, 0, 0, 0.8);
  padding: 16px;
}

.vds-ekyc-preview {
  max-height: 85vh;
  max-width: 92vw;
  border-radius: 12px;
}

@media (max-width: 1120px) {
  .vds-users-grid {
    grid-template-columns: 1fr;
  }
}
</style>
