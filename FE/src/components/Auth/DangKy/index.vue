<template>
  <section class="vds-auth-shell vds-theme-light">
    <div class="vds-auth-card vds-card">
      <div class="vds-auth-brand">
        <router-link to="/"><VdsLogo subtitle="Đà Nẵng Mobility" /></router-link>
      </div>

      <h1 class="vds-auth-title">Đăng ký tài khoản</h1>
      <p class="vds-auth-sub">Thuê xe tự lái hoặc đưa xe của bạn vào đội xe VDS tại Đà Nẵng</p>

      <form @submit.prevent="submit">
        <div class="vds-field">
          <label for="name">Họ và tên</label>
          <input id="name" v-model="form.ten" class="vds-input w-100" required />
        </div>

        <div class="vds-two-col">
          <div class="vds-field">
            <label for="email">Email</label>
            <input id="email" v-model="form.email" class="vds-input w-100" type="email" required />
          </div>
          <div class="vds-field">
            <label for="phone">Số điện thoại</label>
            <input id="phone" v-model="form.so_dien_thoai" class="vds-input w-100 vds-tabular" required />
          </div>
        </div>

        <div class="vds-field">
          <label for="role">Vai trò tham gia</label>
          <select id="role" v-model="form.vai_tro" class="vds-select w-100">
            <option value="nguoi_thue">Người thuê xe</option>
            <option value="chu_xe">Chủ xe (Đối tác cho thuê)</option>
          </select>
        </div>

        <div class="vds-two-col">
          <div class="vds-field">
            <label for="password">Mật khẩu (tối thiểu 8 ký tự)</label>
            <input id="password" v-model="form.mat_khau" class="vds-input w-100" type="password" minlength="8" required />
          </div>
          <div class="vds-field">
            <label for="password_confirm">Xác nhận mật khẩu</label>
            <input id="password_confirm" v-model="form.mat_khau_confirmation" class="vds-input w-100" type="password" minlength="8" required />
          </div>
        </div>

        <button type="submit" class="vds-btn-primary w-100 mt-2" :disabled="loading">
          {{ loading ? 'Đang tạo tài khoản...' : 'Tạo tài khoản' }}
        </button>
      </form>

      <p class="vds-auth-foot">
        Đã có tài khoản? <router-link to="/dang-nhap" class="vds-auth-link">Đăng nhập</router-link>
      </p>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import VdsLogo from '../../Shared/VdsLogo.vue'

export default {
  name: 'DangKy',
  components: { VdsLogo },
  mixins: [toastMixin],
  data() {
    return {
      loading: false,
      form: {
        ten: '',
        email: '',
        so_dien_thoai: '',
        vai_tro: 'nguoi_thue',
        mat_khau: '',
        mat_khau_confirmation: '',
      },
    }
  },
  methods: {
    async submit() {
      if (this.form.mat_khau !== this.form.mat_khau_confirmation) {
        return this.toastError('Mật khẩu nhập lại không khớp')
      }
      this.loading = true
      try {
        await api.post('/dang-ky', this.form)
        this.toastSuccess('Đăng ký tài khoản thành công')
        this.$router.push('/dang-nhap')
      } catch (error) {
        this.handleApiError(error)
      } finally {
        this.loading = false
      }
    },
  },
}
</script>

<style scoped>
.vds-auth-shell {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px 16px;
  background: var(--vds-bg);
}

.vds-auth-card {
  width: 100%;
  max-width: 500px;
  padding: 28px;
}

.vds-auth-brand {
  margin-bottom: 20px;
}

.vds-auth-title {
  font-size: 22px;
  font-weight: 500;
  margin: 0 0 6px;
}

.vds-auth-sub {
  font-size: 13px;
  color: var(--vds-text-secondary);
  margin: 0 0 20px;
}

.vds-two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.vds-field {
  margin-bottom: 16px;
}

.vds-field label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  margin-bottom: 4px;
}

.vds-auth-link {
  color: var(--vds-primary);
  font-weight: 500;
  text-decoration: none;
}

.vds-auth-foot {
  margin: 20px 0 0;
  font-size: 13px;
  text-align: center;
  color: var(--vds-text-secondary);
}

@media (max-width: 575px) {
  .vds-two-col {
    grid-template-columns: 1fr;
  }
}
</style>
