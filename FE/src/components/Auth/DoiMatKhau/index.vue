<template>
  <section class="vds-narrow-page">
    <div class="vds-card p-4">
      <h1 class="vds-page-h1 mb-2">Đổi mật khẩu</h1>
      <p class="vds-page-sub mb-4">Sau khi đổi mật khẩu thành công, bạn sẽ cần đăng nhập lại.</p>

      <form @submit.prevent="submit">
        <div class="vds-field">
          <label for="current">Mật khẩu hiện tại</label>
          <input id="current" v-model="form.mat_khau_hien_tai" class="vds-input w-100" type="password" required />
        </div>
        <div class="vds-field">
          <label for="new">Mật khẩu mới (tối thiểu 8 ký tự)</label>
          <input id="new" v-model="form.mat_khau" class="vds-input w-100" type="password" minlength="8" required />
        </div>
        <div class="vds-field">
          <label for="confirm">Nhập lại mật khẩu mới</label>
          <input id="confirm" v-model="form.mat_khau_confirmation" class="vds-input w-100" type="password" minlength="8" required />
        </div>
        <div class="d-flex gap-2 mt-3">
          <button type="submit" class="vds-btn-primary">Cập nhật mật khẩu</button>
          <router-link to="/ho-so" class="vds-btn-secondary">Quay lại hồ sơ</router-link>
        </div>
      </form>
    </div>
  </section>
</template>

<script>
import api from '../../../api'
import toastMixin from '../../../mixins/toastMixin'

export default {
  name: 'DoiMatKhau',
  mixins: [toastMixin],
  data() {
    return { form: { mat_khau_hien_tai: '', mat_khau: '', mat_khau_confirmation: '' } }
  },
  methods: {
    async submit() {
      if (this.form.mat_khau !== this.form.mat_khau_confirmation) {
        return this.toastError('Mật khẩu nhập lại không khớp')
      }
      try {
        await api.post('/doi-mat-khau', this.form)
        localStorage.removeItem('vds_token')
        localStorage.removeItem('vds_user')
        this.toastSuccess('Đổi mật khẩu thành công. Vui lòng đăng nhập lại')
        this.$router.push('/dang-nhap')
      } catch (error) {
        this.handleApiError(error)
      }
    },
  },
}
</script>

<style scoped>
.vds-narrow-page {
  max-width: 560px;
  margin: 0 auto;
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
</style>
