<template>
  <section class="vds-auth-shell vds-theme-light">
    <div class="vds-auth-card vds-card">
      <div class="vds-auth-brand">
        <router-link to="/"><VdsLogo subtitle="Đà Nẵng Mobility" /></router-link>
      </div>

      <h1 class="vds-auth-title">Đăng nhập VDS</h1>
      <p class="vds-auth-sub">Đặt xe tự lái, theo dõi chuyến đi hoặc điều phối đội xe tại Đà Nẵng</p>

      <form @submit.prevent="submit">
        <div class="vds-field">
          <label for="account">Email hoặc số điện thoại</label>
          <input
            id="account"
            v-model="form.tai_khoan"
            class="vds-input w-100"
            placeholder="email@vds.vn hoặc 09xxxxxxxx"
            autocomplete="username"
            required
          />
        </div>

        <div class="vds-field">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="mb-0">Mật khẩu</label>
            <router-link to="/quen-mat-khau" class="vds-auth-link small">Quên mật khẩu?</router-link>
          </div>
          <div class="vds-pass-wrap">
            <input
              id="password"
              v-model="form.mat_khau"
              class="vds-input w-100 vds-pass-input"
              :type="showPass ? 'text' : 'password'"
              placeholder="Nhập mật khẩu"
              autocomplete="current-password"
              required
            />
            <button
              type="button"
              class="vds-pass-toggle"
              :aria-label="showPass ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
              @click="showPass = !showPass"
            >
              <EyeOff v-if="showPass" :size="16" />
              <Eye v-else :size="16" />
            </button>
          </div>
        </div>

        <button type="submit" class="vds-btn-primary w-100 mt-2" :disabled="loading">
          {{ loading ? 'Đang xác thực...' : 'Đăng nhập' }}
        </button>
      </form>

      <p class="vds-auth-foot">
        Chưa có tài khoản? <router-link to="/dang-ky" class="vds-auth-link">Tạo tài khoản mới</router-link>
      </p>
      <p class="vds-auth-back">
        <router-link to="/" class="vds-auth-muted-link">← Quay lại bản đồ tìm xe</router-link>
      </p>
    </div>
  </section>
</template>

<script>
import { Eye, EyeOff } from 'lucide-vue-next'
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'
import VdsLogo from '../../Shared/VdsLogo.vue'

export default {
  name: 'DangNhap',
  components: { Eye, EyeOff, VdsLogo },
  mixins: [toastMixin],
  data() {
    return { form: { tai_khoan: '', mat_khau: '' }, loading: false, showPass: false }
  },
  methods: {
    async submit() {
      this.loading = true
      try {
        const { data } = await api.post('/dang-nhap', this.form)
        localStorage.setItem('vds_token', data.data.token)
        localStorage.setItem('vds_user', JSON.stringify(data.data.nguoi_dung))
        const role = data.data.nguoi_dung.vai_tro?.ten
        const redirect = this.$route.query.redirect
          || (role === 'admin' ? '/admin/dieu-phoi' : role === 'chu_xe' ? '/chu-xe/xe' : '/')
        this.$router.push(redirect)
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
  max-width: 420px;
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

.vds-auth-back {
  margin: 12px 0 0;
  font-size: 13px;
  text-align: center;
}

.vds-auth-muted-link {
  color: var(--vds-text-muted);
  text-decoration: none;
}

.vds-auth-muted-link:hover {
  color: var(--vds-text);
}

.vds-pass-wrap {
  position: relative;
}

.vds-pass-input {
  padding-right: 40px;
}

.vds-pass-toggle {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 28px;
  height: 28px;
  border: none;
  background: transparent;
  color: var(--vds-text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.vds-pass-toggle:hover {
  color: var(--vds-text);
}
</style>
