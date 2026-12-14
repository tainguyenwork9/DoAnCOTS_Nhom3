<template>
  <div v-if="variant === 'loading'" class="vds-state-skeleton">
    <div v-for="idx in count" :key="idx" class="vds-skeleton-row">
      <div class="vds-skeleton vds-sk-thumb" />
      <div class="vds-sk-lines">
        <div class="vds-skeleton vds-sk-title" />
        <div class="vds-skeleton vds-sk-sub" />
      </div>
    </div>
  </div>

  <div v-else class="vds-state-box" :class="`state-${variant}`">
    <div class="vds-state-icon">
      <component :is="iconComponent" :size="22" :stroke-width="1.75" />
    </div>
    <div class="vds-state-body">
      <h3 class="vds-state-title">{{ title || defaultTitle }}</h3>
      <p v-if="description || defaultDescription" class="vds-state-desc">
        {{ description || defaultDescription }}
      </p>
      <div v-if="$slots.actions" class="vds-state-actions">
        <slot name="actions" />
      </div>
    </div>
  </div>
</template>

<script>
import {
  AlertTriangle,
  CheckCircle2,
  Inbox,
  Lock,
  Radio,
  RefreshCw,
  WifiOff,
} from 'lucide-vue-next'

export default {
  name: 'StateBox',
  props: {
    variant: {
      type: String,
      default: 'empty', // loading | empty | error | offline | gps_lost | conflict | permission | success
    },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    count: { type: Number, default: 4 },
  },
  computed: {
    iconComponent() {
      const map = {
        empty: Inbox,
        error: RefreshCw,
        offline: WifiOff,
        gps_lost: Radio,
        conflict: AlertTriangle,
        permission: Lock,
        success: CheckCircle2,
      }
      return map[this.variant] || Inbox
    },
    defaultTitle() {
      const titles = {
        empty: 'Không có dữ liệu phù hợp',
        error: 'Không thể tải dữ liệu',
        offline: 'Mất kết nối máy chủ',
        gps_lost: 'Mất tín hiệu GPS',
        conflict: 'Xung đột giữ chỗ phương tiện',
        permission: 'Không có quyền truy cập',
        success: 'Thao tác thành công',
      }
      return titles[this.variant] || ''
    },
    defaultDescription() {
      const desc = {
        empty: 'Thử thay đổi bộ lọc hoặc mở rộng khu vực tìm kiếm trên bản đồ.',
        error: 'Vui lòng thử đồng bộ lại hoặc kiểm tra kết nối mạng.',
        offline: 'Hệ thống đang hiển thị dữ liệu cuối cùng đã biết và sẽ tự động đồng bộ lại.',
        gps_lost: 'Thiết bị chưa gửi tọa độ mới. Vị trí cuối cùng vẫn được giữ trên bản đồ.',
        conflict: 'Phương tiện này vừa được người khác đặt. Bạn có thể lựa chọn một phương tiện khác gần đây.',
        permission: 'Tài khoản hiện tại không đủ quyền thực hiện thao tác này.',
        success: 'Thông tin đã được máy chủ xác nhận.',
      }
      return desc[this.variant] || ''
    },
  },
}
</script>

<style scoped>
.vds-state-skeleton {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vds-skeleton-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--vds-border);
  border-radius: var(--vds-radius-lg);
  background: var(--vds-surface);
}

.vds-sk-thumb {
  width: 72px;
  height: 54px;
  flex-shrink: 0;
}

.vds-sk-lines {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vds-sk-title {
  height: 14px;
  width: 65%;
}

.vds-sk-sub {
  height: 12px;
  width: 42%;
}

.vds-state-box {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px;
  border: 1px solid var(--vds-border);
  border-radius: var(--vds-radius-lg);
  background: var(--vds-surface);
}

.vds-state-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--vds-surface-raised);
  color: var(--vds-text-secondary);
}

.state-error .vds-state-icon,
.state-conflict .vds-state-icon,
.state-permission .vds-state-icon {
  background: var(--vds-danger-soft);
  color: var(--vds-danger);
}

.state-offline .vds-state-icon,
.state-gps_lost .vds-state-icon {
  background: var(--vds-warning-soft);
  color: var(--vds-warning);
}

.state-success .vds-state-icon {
  background: var(--vds-success-soft);
  color: var(--vds-success);
}

.vds-state-title {
  font-size: 15px;
  font-weight: 500;
  margin: 0 0 4px;
  color: var(--vds-text);
}

.vds-state-desc {
  font-size: 13px;
  line-height: 1.5;
  margin: 0;
  color: var(--vds-text-secondary);
}

.vds-state-actions {
  margin-top: 12px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
