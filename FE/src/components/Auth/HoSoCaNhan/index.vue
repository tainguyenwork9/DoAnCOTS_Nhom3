<template>
  <section class="vds-profile-page">
    <div class="vds-profile-head">
      <div>
        <h1 class="vds-page-h1">Hồ sơ cá nhân &amp; eKYC</h1>
        <p class="vds-page-sub">Thông tin liên hệ, mật khẩu và giấy tờ xác minh để thuê xe</p>
      </div>
      <router-link to="/doi-mat-khau" class="vds-btn-secondary">
        <KeyRound :size="15" />
        <span>Đổi mật khẩu</span>
      </router-link>
    </div>

    <StateBox v-if="loading" variant="loading" :count="3" />

    <div v-else class="vds-profile-grid">
      <div class="vds-card p-4">
        <h2 class="vds-sec-title">Thông tin cá nhân</h2>
        <form @submit.prevent="capNhatHoSo">
          <div class="vds-field">
            <label for="name">Họ và tên</label>
            <input id="name" v-model="profile.ten" class="vds-input w-100" required />
          </div>
          <div class="vds-field">
            <label for="phone">Số điện thoại</label>
            <input id="phone" v-model="profile.so_dien_thoai" class="vds-input w-100 vds-tabular" required />
          </div>
          <div class="vds-field">
            <label for="address">Địa chỉ tại Đà Nẵng</label>
            <input id="address" v-model="profile.dia_chi" class="vds-input w-100" />
          </div>
          <button type="submit" class="vds-btn-primary">Lưu thông tin</button>
        </form>
      </div>

      <div class="vds-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="vds-sec-title mb-0">Hồ sơ định danh eKYC</h2>
          <StatusBadge :status="profile.trang_thai_ekyc || 'cho_duyet'" type="ekyc" />
        </div>
        <form @submit.prevent="guiEkyc">
          <div class="vds-two-col">
            <div class="vds-field">
              <label for="identity">Số CCCD</label>
              <input
                id="identity"
                v-model="ekyc.so_cccd"
                class="vds-input w-100 vds-tabular"
                inputmode="numeric"
                maxlength="12"
                placeholder="12 chữ số"
                required
              />
            </div>
            <div class="vds-field">
              <label for="birthday">Ngày sinh</label>
              <input id="birthday" v-model="ekyc.ngay_sinh" class="vds-input w-100 vds-tabular" type="date" required />
            </div>
            <div class="vds-field">
              <label for="gender">Giới tính</label>
              <select id="gender" v-model="ekyc.gioi_tinh" class="vds-select w-100" required>
                <option value="" disabled>Chọn giới tính</option>
                <option value="nam">Nam</option>
                <option value="nu">Nữ</option>
              </select>
            </div>
            <div class="vds-field">
              <label for="license">Số GPLX</label>
              <input
                id="license"
                v-model="ekyc.so_gplx"
                class="vds-input w-100 vds-tabular"
                inputmode="numeric"
                maxlength="12"
                pattern="[0-9]{12}"
                placeholder="12 chữ số"
                required
              />
            </div>
            <div class="vds-field">
              <label for="license-expiry">Ngày hết hạn GPLX (nếu có)</label>
              <input id="license-expiry" v-model="ekyc.ngay_het_han_gplx" class="vds-input w-100 vds-tabular" type="date" />
            </div>
          </div>

          <div class="vds-ekyc-files">
            <div v-for="field in files" :key="field.key" class="vds-field">
              <label :for="field.key">{{ field.label }}</label>
              <ChonAnh :id="field.key" :placeholder="field.placeholder" required @change="setFile(field.key, $event)" />
            </div>
          </div>

          <details class="vds-qr-details" :open="Boolean(ekyc.du_lieu_qr)">
            <summary>Dữ liệu mã QR trên CCCD (tùy chọn)</summary>
            <div class="vds-field mt-2 mb-0">
              <textarea
                id="qr-data"
                v-model="ekyc.du_lieu_qr"
                class="vds-input w-100 vds-tabular"
                rows="2"
                placeholder="Tự điền khi đọc được mã QR từ ảnh mặt trước, hoặc dán chuỗi quét bằng điện thoại"
              />
              <small class="vds-qr-hint">{{ qrHint }}</small>
            </div>
          </details>

          <div v-if="ketQuaKiemTra" class="vds-check-result">
            <span class="vds-check-label">Kiểm tra tự động</span>
            <span class="vds-check-pill is-ok">Số CCCD hợp lệ</span>
            <span class="vds-check-pill" :class="ketQuaKiemTra.ma_qr === 'khop' ? 'is-ok' : 'is-warn'">{{ qrLabel(ketQuaKiemTra.ma_qr) }}</span>
          </div>

          <button type="submit" class="vds-btn-primary">Gửi hồ sơ xác thực</button>
        </form>
      </div>
    </div>
  </section>
</template>

<script>
import { KeyRound } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import StateBox from '../../Shared/StateBox.vue'
import StatusBadge from '../../Shared/StatusBadge.vue'
import ChonAnh from '../../Shared/ChonAnh.vue'

export default {
  name: 'HoSoCaNhan',
  components: { ChonAnh, KeyRound, StateBox, StatusBadge },
  mixins: [toastMixin],
  data() {
    return {
      loading: true,
      profile: {},
      ekyc: { so_cccd: '', ngay_sinh: '', gioi_tinh: '', so_gplx: '', ngay_het_han_gplx: '', du_lieu_qr: '' },
      qrHint: 'Chọn ảnh CCCD mặt trước để hệ thống thử đọc mã QR.',
      files: [
        { key: 'anh_cccd_truoc', label: 'CCCD mặt trước', placeholder: 'Tải mặt trước' },
        { key: 'anh_cccd_sau', label: 'CCCD mặt sau', placeholder: 'Tải mặt sau' },
        { key: 'anh_gplx', label: 'Ảnh GPLX', placeholder: 'Tải ảnh GPLX' },
      ],
      uploads: {},
      ketQuaKiemTra: null,
    }
  },
  async mounted() {
    await this.loadProfile()
  },
  methods: {
    async loadProfile() {
      try {
        const { data } = await api.get('/ho-so')
        this.profile = data.data
        const hoSo = data.data.ho_so_ekyc || {}
        this.ekyc.so_cccd = hoSo.so_cccd || ''
        this.ekyc.ngay_sinh = hoSo.ngay_sinh || ''
        this.ekyc.gioi_tinh = hoSo.gioi_tinh || ''
        this.ekyc.so_gplx = hoSo.so_gplx || ''
        this.ekyc.ngay_het_han_gplx = hoSo.ngay_het_han_gplx || ''
        this.ketQuaKiemTra = hoSo.ket_qua_kiem_tra || null
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
    setFile(key, event) {
      const file = event.target.files?.[0]
      if (file && file.size > 5 * 1024 * 1024) {
        event.target.value = ''
        return this.toastError('Ảnh không đúng định dạng hoặc vượt quá 5MB')
      }
      this.uploads[key] = file
      if (key === 'anh_cccd_truoc' && file) this.docMaQr(file)
    },
    async docMaQr(file) {
      if (!('BarcodeDetector' in window)) {
        this.qrHint = 'Trình duyệt chưa hỗ trợ đọc mã QR. Bạn có thể dán chuỗi QR hoặc gửi luôn, Admin sẽ kiểm tra kỹ.'
        return
      }
      try {
        const detector = new window.BarcodeDetector({ formats: ['qr_code'] })
        const bitmap = await createImageBitmap(file)
        const codes = await detector.detect(bitmap)
        if (codes.length) {
          this.ekyc.du_lieu_qr = codes[0].rawValue
          this.qrHint = 'Đã đọc được mã QR trên CCCD.'
        } else {
          this.qrHint = 'Không đọc được mã QR. Hồ sơ vẫn gửi được, Admin sẽ kiểm tra kỹ.'
        }
      } catch {
        this.qrHint = 'Không đọc được mã QR. Hồ sơ vẫn gửi được, Admin sẽ kiểm tra kỹ.'
      }
    },
    qrLabel(value) {
      return {
        khop: 'Mã QR khớp thông tin đã khai',
        khong_khop: 'Mã QR không khớp, chờ Admin kiểm tra',
        khong_doc_duoc: 'Chưa có dữ liệu QR, chờ Admin kiểm tra',
      }[value] || value
    },
    async capNhatHoSo() {
      try {
        await api.put('/ho-so', this.profile)
        const cached = JSON.parse(localStorage.getItem('vds_user') || 'null')
        if (cached) {
          localStorage.setItem('vds_user', JSON.stringify({
            ...cached,
            ten: this.profile.ten,
            so_dien_thoai: this.profile.so_dien_thoai,
            dia_chi: this.profile.dia_chi,
          }))
        }
        this.toastSuccess('Cập nhật hồ sơ thành công')
      } catch (error) {
        this.handleApiError(error)
      }
    },
    async guiEkyc() {
      try {
        const payload = new FormData()
        Object.entries(this.ekyc).forEach(([key, value]) => {
          if (value) payload.append(key, value)
        })
        Object.entries(this.uploads).forEach(([key, file]) => payload.append(key, file))
        const { data } = await api.post('/ho-so/ekyc', payload)
        this.toastSuccess('Đã gửi hồ sơ eKYC thành công')
        await this.loadProfile()
        this.ketQuaKiemTra = data.data?.ket_qua_kiem_tra || this.ketQuaKiemTra
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-qr-hint {
  display: block;
  margin-top: 4px;
  color: var(--vds-text-muted);
}

.vds-ekyc-files {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
}

.vds-qr-details {
  margin-bottom: 16px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
  font-size: 13px;
}

.vds-qr-details summary {
  cursor: pointer;
  color: var(--vds-text-secondary);
  font-weight: 500;
}

.vds-check-result {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--vds-bg);
  border: 1px solid var(--vds-border);
  font-size: 12px;
}

.vds-check-label {
  color: var(--vds-text-muted);
}

.vds-check-pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 6px;
  font-weight: 500;
}

.vds-check-pill.is-ok {
  background: var(--vds-success-soft);
  color: var(--vds-success);
}

.vds-check-pill.is-warn {
  background: var(--vds-warning-soft);
  color: var(--vds-warning);
}

.vds-profile-page {
  max-width: 1120px;
  margin: 0 auto;
}

.vds-profile-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.vds-profile-grid {
  display: grid;
  grid-template-columns: 1fr 1.2fr;
  gap: 20px;
  align-items: start;
}

.vds-sec-title {
  font-size: 16px;
  font-weight: 500;
  margin: 0 0 16px;
}

.vds-two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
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

@media (max-width: 991px) {
  .vds-profile-grid,
  .vds-two-col,
  .vds-ekyc-files {
    grid-template-columns: 1fr;
  }
}
</style>
