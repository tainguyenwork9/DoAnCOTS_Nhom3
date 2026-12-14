<template>
  <section class="vds-auth-shell vds-theme-light">
    <div class="vds-auth-card vds-card">
      <div class="vds-auth-brand">
        <router-link to="/"><VdsLogo subtitle="Đà Nẵng Mobility" /></router-link>
      </div>

      <h1 class="vds-auth-title">Khôi phục mật khẩu</h1>
      <p class="vds-auth-sub">
        Tính năng gửi liên kết đặt lại mật khẩu tự động qua email hiện chưa được bật
      </p>

      <StateBox
        variant="empty"
        title="Hỗ trợ đặt lại mật khẩu"
        description="Nếu bạn đã đăng nhập, có thể đổi mật khẩu trực tiếp trong mục Hồ sơ cá nhân. Trường hợp quên mật khẩu, vui lòng liên hệ quản trị viên VDS (1900 6868) để được cấp lại quyền truy cập."
      >
        <template #actions>
          <router-link to="/dang-nhap" class="vds-btn-primary">Quay lại đăng nhập</router-link>
          <router-link to="/doi-mat-khau" class="vds-btn-secondary">Đổi mật khẩu (đã đăng nhập)</router-link>
        </template>
      </StateBox>
    </div>
  </section>
</template>

<script>
import StateBox from '../../Shared/StateBox.vue'
import VdsLogo from '../../Shared/VdsLogo.vue'

export default {
  name: 'QuenMatKhau',
  components: { StateBox, VdsLogo },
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
  max-width: 480px;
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
</style>
