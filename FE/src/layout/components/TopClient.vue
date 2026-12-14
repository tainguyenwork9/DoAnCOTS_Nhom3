<template>
  <header class="vds-header">
    <div class="vds-header-inner">
      <div class="vds-header-left">
        <router-link to="/" class="vds-brand-link">
          <VdsLogo subtitle="Đà Nẵng Mobility" />
        </router-link>

        <nav class="vds-nav-links">
          <router-link to="/" class="vds-nav-link" title="Tìm xe" aria-label="Tìm xe" :class="{ active: $route.path === '/' }">
            <Search :size="16" />
            <span>Tìm xe</span>
          </router-link>
          <router-link to="/ban-do" class="vds-nav-link" title="Bản đồ" aria-label="Bản đồ" :class="{ active: $route.path === '/ban-do' }">
            <Map :size="16" />
            <span>Bản đồ</span>
          </router-link>
          <router-link
            v-if="signedIn"
            to="/don-thue"
            class="vds-nav-link" title="Đơn thuê" aria-label="Đơn thuê"
            :class="{ active: $route.path === '/don-thue' && $route.query.tab !== 'history' }"
          >
            <CalendarClock :size="16" />
            <span>Đơn thuê</span>
          </router-link>
          <router-link
            v-if="signedIn"
            :to="{ path: '/don-thue', query: { tab: 'history' } }"
            class="vds-nav-link" title="Lịch sử thuê" aria-label="Lịch sử thuê"
            :class="{ active: $route.path === '/don-thue' && $route.query.tab === 'history' }"
          >
            <History :size="16" />
            <span>Lịch sử thuê</span>
          </router-link>
          <router-link
            v-if="signedIn"
            to="/chat"
            class="vds-nav-link" title="Trao đổi" aria-label="Trao đổi"
            :class="{ active: $route.path === '/chat' }"
          >
            <MessageSquare :size="16" />
            <span>Trao đổi</span>
          </router-link>
          <router-link
            v-if="role === 'admin'"
            to="/admin/dieu-phoi"
            class="vds-nav-link" title="Điều phối" aria-label="Điều phối"
          >
            <Radio :size="16" />
            <span>Điều phối</span>
          </router-link>
          <router-link
            v-if="role === 'chu_xe'"
            to="/chu-xe/xe"
            class="vds-nav-link" title="Kênh chủ xe" aria-label="Kênh chủ xe"
          >
            <Car :size="16" />
            <span>Kênh chủ xe</span>
          </router-link>
        </nav>
      </div>

      <div class="vds-header-right">
        <RealtimeBadge :status="realtimeStatus" :last-synced-at="lastSyncedAt" class="d-none d-lg-inline-flex" />

        <div v-if="signedIn" ref="notifWrap" class="vds-notif-wrap">
          <button
            type="button"
            class="vds-icon-circle-btn"
            aria-label="Thông báo"
            @click="toggleNotifications"
          >
            <Bell :size="18" />
            <span v-if="unreadCount" class="vds-notif-count vds-tabular">{{ unreadCount }}</span>
          </button>

          <div v-if="notifOpen" class="vds-notif-popover vds-panel">
            <div class="vds-notif-head">
              <strong>Thông báo</strong>
              <button
                v-if="unreadCount"
                type="button"
                class="vds-link-btn"
                @click="markAllRead"
              >
                Đọc tất cả
              </button>
            </div>
            <div class="vds-notif-list">
              <div
                v-for="item in notifications"
                :key="item.id"
                class="vds-notif-item"
                :class="{ unread: !item.da_doc }"
                @click="markRead(item)"
              >
                <div class="vds-notif-title">{{ item.tieu_de || 'Thông báo hệ thống' }}</div>
                <div class="vds-notif-body">{{ item.noi_dung }}</div>
              </div>
              <div v-if="!notifications.length" class="vds-notif-empty">
                Chưa có thông báo mới
              </div>
            </div>
          </div>
        </div>

        <template v-if="signedIn">
          <router-link to="/ho-so" class="vds-avatar-chip">
            <span class="vds-avatar-circle">{{ userInitial }}</span>
            <span class="d-none d-lg-inline">{{ currentUser?.ten || 'Tài khoản' }}</span>
          </router-link>
          <button type="button" class="vds-btn-secondary vds-btn-compact d-none d-sm-inline-flex" @click="logout">
            <LogOut :size="15" />
            <span class="d-none d-md-inline">Đăng xuất</span>
          </button>
        </template>

        <template v-else>
          <router-link to="/dang-nhap" class="vds-btn-secondary vds-btn-compact d-none d-md-inline-flex">Đăng nhập</router-link>
          <router-link to="/dang-ky" class="vds-btn-primary vds-btn-compact">Đăng ký</router-link>
        </template>
      </div>
    </div>
  </header>
</template>

<script>
import {
  Bell,
  CalendarClock,
  Car,
  History,
  LogOut,
  Map,
  MessageSquare,
  Radio,
  Search,
} from 'lucide-vue-next'
import api from '../../api'
import realtimeMixin from '../../mixins/realtimeMixin'
import VdsLogo from '../../components/Shared/VdsLogo.vue'
import RealtimeBadge from '../../components/Shared/RealtimeBadge.vue'

export default {
  name: 'TopClient',
  components: {
    Bell,
    CalendarClock,
    Car,
    History,
    LogOut,
    Map,
    MessageSquare,
    Radio,
    RealtimeBadge,
    Search,
    VdsLogo,
  },
  mixins: [realtimeMixin],
  data() {
    return {
      signedIn: Boolean(localStorage.getItem('vds_token')),
      currentUser: JSON.parse(localStorage.getItem('vds_user') || 'null'),
      notifications: [],
      notifOpen: false,
    }
  },
  computed: {
    role() {
      return this.currentUser?.vai_tro?.ten || ''
    },
    userInitial() {
      return (this.currentUser?.ten || 'U').trim().charAt(0).toUpperCase()
    },
    unreadCount() {
      return this.notifications.filter((n) => !n.da_doc).length
    },
  },
  watch: {
    '$route'() {
      this.syncAuth()
      this.notifOpen = false
    },
  },
  mounted() {
    this.syncAuth()
    this.connectRealtime()
    if (this.signedIn) {
      this.loadNotifications()
      this.subscribeUserChannel()
    }
    this._onDocClick = (e) => {
      if (this.notifOpen && this.$refs.notifWrap && !this.$refs.notifWrap.contains(e.target)) {
        this.notifOpen = false
      }
    }
    document.addEventListener('click', this._onDocClick)
  },
  beforeUnmount() {
    if (this._onDocClick) document.removeEventListener('click', this._onDocClick)
  },
  methods: {
    syncAuth() {
      this.signedIn = Boolean(localStorage.getItem('vds_token'))
      this.currentUser = JSON.parse(localStorage.getItem('vds_user') || 'null')
    },
    subscribeUserChannel() {
      if (!this.currentUser?.id || !window.vdsEcho) return
      window.vdsEcho
        .private(`nguoi-dung.${this.currentUser.id}`)
        .listen('.thong-bao.moi', (payload) => {
          this.notifications.unshift(payload)
          this.playNotificationSound()
        })
    },
    async loadNotifications() {
      try {
        const { data } = await api.get('/thong-bao')
        const raw = data?.data?.data || data?.data || data || []
        this.notifications = Array.isArray(raw) ? raw : []
      } catch (_) {
        // silent if unauthorized
      }
    },
    toggleNotifications() {
      this.notifOpen = !this.notifOpen
      if (this.notifOpen) this.loadNotifications()
    },
    async markRead(item) {
      if (item.da_doc) return
      try {
        await api.put(`/thong-bao/${item.id}/da-doc`)
        item.da_doc = true
      } catch (_) {
        // ignore
      }
    },
    async markAllRead() {
      try {
        await api.put('/thong-bao/da-doc-het')
        this.notifications.forEach((n) => { n.da_doc = true })
      } catch (_) {
        // ignore
      }
    },
    async logout() {
      try { await api.post('/dang-xuat') } catch (_) { /* session cleanup */ }
      localStorage.removeItem('vds_token')
      localStorage.removeItem('vds_user')
      this.signedIn = false
      this.currentUser = null
      this.$router.push('/')
    },
  },
}
</script>

<style scoped>
.vds-header {
  height: var(--vds-header-height);
  background: var(--vds-surface);
  border-bottom: 1px solid var(--vds-border);
  position: sticky;
  top: 0;
  z-index: 550;
}

.vds-header-inner {
  height: 100%;
  padding: 0 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.vds-header-left {
  display: flex;
  align-items: center;
  gap: 20px;
  min-width: 0;
  flex: 1;
}

.vds-brand-link {
  text-decoration: none;
  flex-shrink: 0;
}

.vds-nav-links {
  display: flex;
  align-items: center;
  gap: 4px;
  min-width: 0;
  overflow-x: auto;
  scrollbar-width: none;
}

.vds-nav-links::-webkit-scrollbar {
  display: none;
}

.vds-nav-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 400;
  color: var(--vds-text-secondary);
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 140ms var(--vds-ease), color 140ms var(--vds-ease);
}

.vds-nav-link:hover {
  background: var(--vds-surface-raised);
  color: var(--vds-text);
}

@media (max-width: 1279px) {
  .vds-nav-link {
    padding: 8px 10px;
    font-size: 13px;
    gap: 6px;
  }
}

@media (max-width: 991px) {
  .vds-nav-link span {
    display: none;
  }

  .vds-nav-link {
    padding: 8px;
  }

  .vds-avatar-chip {
    padding: 4px;
  }
}

.vds-nav-link.active {
  background: var(--vds-surface-raised);
  color: var(--vds-text);
  font-weight: 500;
  box-shadow: inset 0 0 0 1px var(--vds-border);
}

.vds-header-right {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}

.vds-btn-compact {
  padding: 6px 12px;
  font-size: 13px;
}

.vds-icon-circle-btn {
  position: relative;
  width: 36px;
  height: 36px;
  border-radius: 999px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.vds-notif-count {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 4px;
  border-radius: 999px;
  background: var(--vds-danger);
  color: var(--vds-primary-ink);
  font-size: 11px;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
}

.vds-notif-wrap {
  position: relative;
}

.vds-notif-popover {
  position: absolute;
  right: 0;
  top: 44px;
  width: 320px;
  max-height: 380px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  z-index: 650;
}

.vds-notif-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  border-bottom: 1px solid var(--vds-border);
  font-size: 14px;
}

.vds-link-btn {
  border: none;
  background: transparent;
  color: var(--vds-primary);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.vds-notif-list {
  overflow-y: auto;
  max-height: 320px;
}

.vds-notif-item {
  padding: 10px 16px;
  border-bottom: 1px solid var(--vds-border);
  cursor: pointer;
}

.vds-notif-item.unread {
  background: var(--vds-primary-soft);
}

.vds-notif-title {
  font-size: 13px;
  font-weight: 500;
}

.vds-notif-body {
  font-size: 12px;
  color: var(--vds-text-secondary);
  margin-top: 2px;
}

.vds-notif-empty {
  padding: 24px;
  text-align: center;
  font-size: 13px;
  color: var(--vds-text-secondary);
}

.vds-avatar-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 4px 10px 4px 4px;
  border-radius: 999px;
  border: 1px solid var(--vds-border);
  background: var(--vds-surface);
  color: var(--vds-text);
  text-decoration: none;
  font-size: 13px;
  font-weight: 500;
}

.vds-avatar-circle {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: var(--vds-primary);
  color: var(--vds-primary-ink);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 600;
}

@media (max-width: 767px) {
  .vds-nav-links {
    display: none;
  }
}

@media (max-width: 420px) {
  .vds-brand-link :deep(small) {
    display: none;
  }
}
</style>
