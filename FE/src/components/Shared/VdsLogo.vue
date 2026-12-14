<template>
  <span class="vds-logo" :class="{ 'is-ops': dark }">
    <svg
      width="28"
      height="28"
      viewBox="0 0 28 28"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      aria-hidden="true"
      style="flex-shrink: 0"
    >
      <rect
        width="28"
        height="28"
        rx="7"
        fill="#1A5FD0"
      />
      <path
        d="M7.5 9.5L13.2 19.5H14.8L20.5 9.5H17.4L14 15.8L10.6 9.5H7.5Z"
        fill="#FFFFFF"
      />
      <circle cx="21" cy="7" r="2" fill="#FFFFFF" />
    </svg>
    <span v-if="!compact" class="vds-logo-text">
      <strong>VDS</strong>
      <small v-if="subtitle">{{ subtitle }}</small>
    </span>
  </span>
</template>

<script>
export default {
  name: 'VdsLogo',
  props: {
    dark: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
    subtitle: { type: String, default: '' },
  },
}
</script>

<style scoped>
.vds-logo {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: var(--vds-text);
  text-decoration: none;
}

.vds-logo-text {
  display: flex;
  flex-direction: column;
  line-height: 1.05;
}

.vds-logo-text strong {
  font-size: 16px;
  font-weight: 500;
  letter-spacing: 0;
}

.vds-logo-text small {
  font-size: 12px;
  font-weight: 400;
  margin-top: 2px;
  color: var(--vds-text-muted);
}
</style>
