<template>
  <span class="vds-status-badge" :class="`tone-${meta.tone}`">
    <span class="vds-status-dot" :style="{ backgroundColor: meta.color || 'currentColor' }" />
    <span>{{ meta.label }}</span>
  </span>
</template>

<script>
import { getStatusMeta } from '../../utils/vehicleHelpers'

export default {
  name: 'StatusBadge',
  props: {
    status: { type: String, default: '' },
    type: { type: String, default: 'vehicle' },
  },
  computed: {
    meta() {
      return getStatusMeta(this.status, this.type)
    },
  },
}
</script>

<style scoped>
.vds-status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 16px;
  white-space: nowrap;
}

.vds-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  flex-shrink: 0;
}

.tone-success {
  background: var(--vds-success-soft);
  color: var(--vds-success);
}

.tone-info {
  background: var(--vds-info-soft);
  color: var(--vds-info);
}

.tone-warning {
  background: var(--vds-warning-soft);
  color: var(--vds-warning);
}

.tone-hold {
  background: transparent;
  box-shadow: inset 0 0 0 1px var(--vds-warning);
  color: var(--vds-warning);
}

.tone-danger {
  background: var(--vds-danger-soft);
  color: var(--vds-danger);
}

.tone-muted {
  background: var(--vds-muted-soft);
  color: var(--vds-text-secondary);
}
</style>
