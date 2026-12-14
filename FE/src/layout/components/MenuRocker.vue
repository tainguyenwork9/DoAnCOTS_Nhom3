<template>
  <aside class="vds-sidebar" :class="{ 'is-compact': compact }">
    <div class="vds-sidebar-brand">
      <router-link to="/" class="vds-sidebar-logo" title="VDS - Trang chủ">
        <VdsLogo :dark="dark" :compact="compact" :subtitle="compact ? '' : (dark ? 'Operations' : 'Quản lý đội xe')" />
      </router-link>
    </div>

    <nav class="vds-sidebar-nav">
      <router-link
        v-for="item in menuItems"
        :key="item.path"
        :to="item.path"
        class="vds-side-item"
        :class="{ active: $route.path === item.path }"
        :title="item.label"
      >
        <component :is="item.icon" :size="18" :stroke-width="1.5" class="vds-side-icon" />
        <span v-if="!compact" class="vds-side-label">{{ item.label }}</span>
      </router-link>
    </nav>
  </aside>
</template>

<script>
import {
  BarChart3,
  Car,
  ClipboardCheck,
  KeyRound,
  LayoutDashboard,
  MessageSquare,
  PlusCircle,
  Radio,
  Receipt,
  User,
  Users,
} from 'lucide-vue-next'
import VdsLogo from '../../components/Shared/VdsLogo.vue'

export default {
  name: 'MenuRocker',
  components: { VdsLogo },
  props: {
    compact: { type: Boolean, default: false },
    dark: { type: Boolean, default: false },
  },
  computed: {
    menuItems() {
      const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
      const role = user?.vai_tro?.ten

      if (role === 'admin') {
        return [
          { label: 'Báo cáo thống kê', path: '/admin/thong-ke', icon: BarChart3 },
          { label: 'Bảng điều phối', path: '/admin/dieu-phoi', icon: Radio },
          { label: 'Quản lý phương tiện', path: '/admin/phuong-tien', icon: Car },
          { label: 'Giao dịch & Tranh chấp', path: '/admin/giao-dich', icon: Receipt },
          { label: 'Quản lý người dùng', path: '/admin/nguoi-dung', icon: Users },
          { label: 'Hồ sơ cá nhân & eKYC', path: '/ho-so', icon: User },
        ]
      }

      return [
        { label: 'Đội xe của tôi', path: '/chu-xe/xe', icon: Car },
        { label: 'Đăng ký xe mới', path: '/chu-xe/xe/moi', icon: PlusCircle },
        { label: 'Duyệt đơn đặt xe', path: '/chu-xe/don-dat-xe', icon: ClipboardCheck },
        { label: 'Bàn giao & Nhận lại xe', path: '/chu-xe/ban-giao', icon: KeyRound },
        { label: 'Trao đổi', path: '/chat', icon: MessageSquare },
        { label: 'Hồ sơ cá nhân & eKYC', path: '/ho-so', icon: User },
      ]
    },
  },
}
</script>

<style scoped>
.vds-sidebar {
  width: 256px;
  flex-shrink: 0;
  background: var(--vds-surface);
  border-right: 1px solid var(--vds-border);
  display: flex;
  flex-direction: column;
  padding: 12px;
}

.vds-sidebar.is-compact {
  width: 68px;
  align-items: center;
  padding: 12px 10px;
}

.vds-sidebar-brand {
  height: 44px;
  display: flex;
  align-items: center;
  padding: 0 4px;
  margin-bottom: 20px;
}

.vds-sidebar.is-compact .vds-sidebar-brand {
  justify-content: center;
  padding: 0;
  width: 100%;
}

.vds-sidebar-logo {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
}

.vds-sidebar-nav {
  display: flex;
  flex-direction: column;
  gap: 2px;
  width: 100%;
}

.vds-side-item {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 36px;
  padding: 8px 10px;
  border-radius: 8px;
  color: var(--vds-text-secondary);
  text-decoration: none;
  font-size: 14px;
  line-height: 20px;
  font-weight: 400;
  transition: background-color 140ms var(--vds-ease), color 140ms var(--vds-ease);
}

.vds-side-label {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vds-side-icon {
  flex-shrink: 0;
  color: var(--vds-text-muted);
}

.vds-sidebar.is-compact .vds-side-item {
  justify-content: center;
  padding: 8px;
}

.vds-side-item:hover {
  background: var(--vds-surface-raised);
  color: var(--vds-text);
}

.vds-side-item.active {
  background: var(--vds-surface-raised);
  color: var(--vds-text);
  font-weight: 500;
  box-shadow: inset 0 0 0 1px var(--vds-border);
}

.vds-side-item.active .vds-side-icon {
  color: var(--vds-primary);
}

@media (max-width: 767px) {
  .vds-sidebar,
  .vds-sidebar.is-compact {
    width: 100%;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    border-right: none;
    border-bottom: 1px solid var(--vds-border);
    padding: 8px 12px;
    overflow-x: auto;
    scrollbar-width: none;
    -ms-overflow-style: none;
  }

  .vds-sidebar::-webkit-scrollbar,
  .vds-sidebar.is-compact::-webkit-scrollbar {
    display: none;
  }

  .vds-sidebar-brand {
    margin-bottom: 0;
    margin-right: 6px;
    flex-shrink: 0;
    width: auto !important;
  }

  .vds-sidebar-brand :deep(.vds-logo-text) {
    display: none;
  }

  .vds-sidebar-nav {
    flex-direction: row;
    width: auto;
    flex-shrink: 0;
    gap: 2px;
  }

  .vds-side-item {
    flex-shrink: 0;
    padding: 8px 8px;
  }

  .vds-side-label {
    display: none;
  }
}
</style>
