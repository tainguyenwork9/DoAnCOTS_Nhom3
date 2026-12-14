<template>
  <section class="vds-auth-shell vds-theme-light">
    <div class="vds-auth-card vds-card text-center">
      <div class="mb-3 d-flex justify-content-center">
        <VdsLogo subtitle="Đà Nẵng Mobility" />
      </div>
      <h1 class="vds-auth-title">Kích hoạt tài khoản</h1>
      <p class="vds-auth-sub">{{ message }}</p>
      <router-link class="vds-btn-primary w-100" to="/dang-nhap">Đến trang đăng nhập</router-link>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import VdsLogo from '../../Shared/VdsLogo.vue'

export default {
  name: 'KichHoat',
  components: { VdsLogo },
  data() {
    return { message: 'Đang xác thực liên kết kích hoạt...' }
  },
  async mounted() {
    try {
      const { data } = await api.get(`/kich-hoat/${this.$route.params.id}`)
      this.message = data.message || 'Tài khoản đã được kích hoạt.'
    } catch (error) {
      this.message = error.response?.data?.message || 'Không thể kích hoạt tài khoản.'
    }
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
  max-width: 440px;
  padding: 28px;
}

.vds-auth-title {
  font-size: 20px;
  font-weight: 500;
  margin: 0 0 8px;
}

.vds-auth-sub {
  font-size: 14px;
  color: var(--vds-text-secondary);
  margin: 0 0 20px;
}
</style>
