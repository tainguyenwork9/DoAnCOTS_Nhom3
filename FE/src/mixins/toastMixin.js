export default {
  methods: {
    toastSuccess(message) {
      this.$toast?.success(message || 'Thao tác thành công')
    },
    toastInfo(message) {
      if (this.$toast?.info) this.$toast.info(message)
      else this.$toast?.show?.(message)
    },
    toastError(message) {
      this.$toast?.error(message || 'Đã xảy ra lỗi, vui lòng thử lại')
    },
    handleApiError(error) {
      const errors = error.response?.data?.errors
      const firstError = errors ? Object.values(errors).flat()[0] : null
      const message = firstError || error.response?.data?.message
        || error.message || 'Không thể kết nối máy chủ'
      this.toastError(message)
      return message
    },
  },
}
