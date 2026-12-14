<template>
  <div class="vds-theme-light vds-blank-shell">
    <slot />
  </div>
</template>

<script>
export default {
  name: 'BlankLayout',
}
</script>

<style scoped>
.vds-blank-shell {
  min-height: 100dvh;
  background: var(--vds-bg);
  color: var(--vds-text);
}
</style>
