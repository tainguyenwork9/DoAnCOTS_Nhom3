<template>
  <div class="vds-rt-badge" :class="`state-${status}`" :title="tooltipText">
    <span class="vds-rt-dot" />
    <span class="vds-rt-label">{{ label }}</span>
    <span v-if="lastSyncedAt" class="vds-rt-time vds-tabular">
      · {{ formattedTime }}
    </span>
  </div>
</template>

<script>
import { formatShortTime } from '../../utils/vehicleHelpers'

export default {
  name: 'RealtimeBadge',
  props: {
    status: { type: String, default: 'connecting' },
    lastSyncedAt: { type: String, default: null },
  },
  computed: {
    label() {
      const map = {
        connecting: 'Đang kết nối',
        connected: 'Trực tuyến',
        reconnecting: 'Đang kết nối lại',
        disconnected: 'Mất kết nối',
      }
      return map[this.status] || 'Đang kết nối'
    },
    formattedTime() {
      return formatShortTime(this.lastSyncedAt)
    },
    tooltipText() {
      if (this.status === 'disconnected' || this.status === 'reconnecting') {
        return 'Dữ liệu có thể đã cũ, hệ thống đang tự động kết nối lại.'
      }
      return 'Kết nối WebSocket thời gian thực đang hoạt động.'
    },
  },
}
</script>

<style scoped>
.vds-rt-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  font-size: 12px;
  font-weight: 500;
  color: var(--vds-text-secondary);
  white-space: nowrap;
}

.vds-rt-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--vds-muted);
}

.state-connected .vds-rt-dot {
  background: var(--vds-success);
}

.state-connected .vds-rt-label {
  color: var(--vds-success);
}

.state-connecting .vds-rt-dot,
.state-reconnecting .vds-rt-dot {
  background: var(--vds-warning);
}

.state-reconnecting .vds-rt-label {
  color: var(--vds-warning);
}

.state-disconnected .vds-rt-dot {
  background: var(--vds-danger);
}

.state-disconnected .vds-rt-label {
  color: var(--vds-danger);
}

.vds-rt-time {
  color: var(--vds-text-secondary);
  font-size: 11px;
}
</style>
