<template>
  <footer class="vds-footer">
    <div class="vds-footer-inner">
      <span>VDS — Hệ thống cho thuê và điều phối phương tiện thời gian thực tại Đà Nẵng</span>
      <span>Hỗ trợ: 1900 6868 · Đà Nẵng</span>
    </div>
  </footer>
</template>

<script>
export default {
  name: 'BotRocker',
}
</script>

<style scoped>
.vds-footer {
  border-top: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text-secondary);
  font-size: 13px;
  padding: 16px 20px;
}

.vds-footer-inner {
  max-width: 1320px;
  margin: 0 auto;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px;
}
</style>
