<template>
  <section class="vds-owner-page">
    <div class="vds-owner-head">
      <div>
        <h1 class="vds-page-h1">{{ isEdit ? 'Cập nhật thông tin xe' : 'Đăng ký xe mới' }}</h1>
        <p class="vds-page-sub">Thông số xe, trạm phục vụ và giấy tờ đăng kiểm để Admin duyệt</p>
      </div>
      <router-link class="vds-btn-secondary" to="/chu-xe/xe">
        <ArrowLeft :size="15" />
        <span>Quay lại đội xe</span>
      </router-link>
    </div>

    <form class="vds-card p-4" @submit.prevent="submit">
      <div class="vds-form-grid">
        <div class="vds-field">
          <label class="vds-label" for="plate">Biển số xe</label>
          <input id="plate" v-model="form.bien_so" class="vds-input w-100 text-uppercase vds-tabular" placeholder="VD: 43A-123.45" required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="brand">Hãng xe</label>
          <input id="brand" v-model="form.hang_xe" class="vds-input w-100" placeholder="VD: Honda, Toyota, Mazda..." required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="model">Dòng xe</label>
          <input id="model" v-model="form.dong_xe" class="vds-input w-100" placeholder="VD: Vision, Vios, CX5..." required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="year">Năm sản xuất</label>
          <input id="year" v-model.number="form.nam_san_xuat" class="vds-input w-100 vds-tabular" type="number" min="1980" max="2030" required />
        </div>
        <div class="vds-field">
          <label class="vds-label" for="type">Loại xe</label>
          <select id="type" v-model="form.loai_xe_id" class="vds-select w-100" required>
            <option value="" disabled>Chọn loại xe</option>
            <option v-for="item in types" :key="item.id" :value="item.id">{{ item.ten }}</option>
          </select>
        </div>
        <div class="vds-field">
          <label class="vds-label" for="station">Trạm phục vụ</label>
          <select id="station" v-model="form.tram_id" class="vds-select w-100" required>
            <option value="" disabled>Chọn trạm tại Đà Nẵng</option>
            <option v-for="item in stations" :key="item.id" :value="item.id">{{ item.ten }}</option>
          </select>
        </div>
      </div>

      <div class="vds-field mt-3">
        <label class="vds-label" for="description">Mô tả tình trạng &amp; trang bị xe</label>
        <textarea id="description" v-model="form.mo_ta" class="vds-input w-100" rows="3" placeholder="Mô tả tình trạng bảo dưỡng, phụ kiện đi kèm..." />
      </div>

      <div class="vds-form-grid mt-3">
        <div class="vds-field">
          <label class="vds-label" for="registration">Ảnh giấy đăng ký xe (tối đa 5MB)</label>
          <ChonAnh id="registration" placeholder="Chọn ảnh giấy đăng ký" :required="!isEdit" @change="registration = $event.target.files?.[0]" />
        </div>
      </div>

      <p class="vds-label mt-3 mb-1">Ảnh thực tế 4 góc xe (tối đa 5MB/ảnh){{ isEdit ? ' — để trống nếu giữ ảnh cũ' : '' }}</p>
      <div class="vds-form-grid">
        <div v-for="goc in angles" :key="goc.key" class="vds-field">
          <label class="vds-label" :for="`photo-${goc.key}`">{{ goc.label }}</label>
          <ChonAnh
            :id="`photo-${goc.key}`"
            :placeholder="`Chọn ${goc.label.toLowerCase()}`"
            @change="photos[goc.key] = $event.target.files?.[0] || null"
          />
        </div>
      </div>

      <div class="vds-form-actions">
        <router-link class="vds-btn-secondary" to="/chu-xe/xe">Hủy bỏ</router-link>
        <button type="submit" class="vds-btn-primary" :disabled="submitting">
          {{ submitting ? 'Đang lưu...' : (isEdit ? 'Lưu thay đổi' : 'Gửi đăng ký xe') }}
        </button>
      </div>
    </form>
  </section>
</template>

<script>
import { ArrowLeft } from 'lucide-vue-next'
import api from '../../../api'
import ChonAnh from '../../Shared/ChonAnh.vue'
import toastMixin from '../../../mixins/toastMixin'

export default {
  name: 'DangKyXeMoi',
  components: { ChonAnh, ArrowLeft },
  mixins: [toastMixin],
  data() {
    return {
      submitting: false,
      form: { bien_so: '', hang_xe: '', dong_xe: '', nam_san_xuat: new Date().getFullYear(), mo_ta: '', loai_xe_id: '', tram_id: '' },
      types: [],
      stations: [],
      registration: null,
      angles: [
        { key: 'truoc', label: 'Ảnh phía trước' },
        { key: 'sau', label: 'Ảnh phía sau' },
        { key: 'trai', label: 'Ảnh bên trái' },
        { key: 'phai', label: 'Ảnh bên phải' },
      ],
      photos: { truoc: null, sau: null, trai: null, phai: null },
    }
  },
  computed: {
    isEdit() { return Boolean(this.$route.params.id) },
  },
  async mounted() {
    try {
      const [types, stations] = await Promise.all([api.get('/loai-xe'), api.get('/tram')])
      this.types = types.data?.data || []
      this.stations = stations.data?.data || []
      if (this.isEdit) {
        const { data } = await api.get(`/xe/${this.$route.params.id}`)
        Object.keys(this.form).forEach((key) => {
          if (data.data[key] !== undefined && data.data[key] !== null) this.form[key] = data.data[key]
        })
      }
    } catch (error) {
      this.handleApiError(error)
    }
  },
  methods: {
    async submit() {
      if (this.submitting) return
      const chosen = this.angles.map((goc) => this.photos[goc.key]).filter(Boolean)
      if ((!this.isEdit || chosen.length) && chosen.length !== 4) {
        this.toastError('Vui lòng tải đủ 4 ảnh các góc xe')
        return
      }
      this.submitting = true
      const payload = new FormData()
      Object.entries(this.form).forEach(([key, value]) => payload.append(key, key === 'bien_so' ? String(value).trim().toUpperCase() : value ?? ''))
      if (this.registration) payload.append('anh_dang_ky', this.registration)
      chosen.forEach((file) => payload.append('anh[]', file))
      if (this.isEdit) payload.append('_method', 'PUT')
      try {
        const url = this.isEdit ? `/chu-xe/xe/${this.$route.params.id}` : '/chu-xe/xe'
        await api.post(url, payload)
        this.toastSuccess('Đã lưu thông tin phương tiện')
        this.$router.push('/chu-xe/xe')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.submitting = false
      }
    },
  },
}
</script>

<style scoped>
.vds-owner-page {
  max-width: 920px;
  margin: 0 auto;
}

.vds-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.vds-label {
  display: block;
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 6px;
}

.vds-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--vds-border);
}

@media (max-width: 767px) {
  .vds-form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
