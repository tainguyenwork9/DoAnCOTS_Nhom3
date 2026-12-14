<template>
  <header class="vds-ops-topbar">
    <div class="vds-ops-tb-left">
      <strong class="vds-ops-page-title">{{ pageTitle }}</strong>
      <RealtimeBadge :status="realtimeStatus" :last-synced-at="lastSyncedAt" class="d-none d-sm-inline-flex" />
    </div>

    <div class="vds-ops-tb-right">
      <router-link to="/" class="vds-btn-secondary vds-btn-sm" title="Cổng khách hàng" aria-label="Cổng khách hàng">
        <ExternalLink :size="14" />
        <span class="d-none d-lg-inline">Cổng khách hàng</span>
      </router-link>
      <div class="vds-ops-user">
        <span v-if="currentUser?.ten !== roleLabel" class="d-none d-xl-inline">{{ currentUser?.ten }}</span>
        <span class="vds-role-pill d-none d-sm-inline">{{ roleLabel }}</span>
      </div>
      <button type="button" class="vds-btn-secondary vds-btn-sm" title="Đăng xuất" aria-label="Đăng xuất" @click="logout">
        <LogOut :size="14" />
        <span class="d-none d-lg-inline">Đăng xuất</span>
      </button>
    </div>
  </header>
</template>

<script>
import { ExternalLink, LogOut } from 'lucide-vue-next'
import api from '../../api'
import realtimeMixin from '../../mixins/realtimeMixin'
import RealtimeBadge from '../../components/Shared/RealtimeBadge.vue'
import { ROLE_LABEL_MAP } from '../../utils/vehicleHelpers'

export default {
  name: 'TopRocker',
  components: { ExternalLink, LogOut, RealtimeBadge },
  mixins: [realtimeMixin],
  props: {
    dark: { type: Boolean, default: false },
  },
  data() {
    return { currentUser: JSON.parse(localStorage.getItem('vds_user') || 'null') }
  },
  computed: {
    roleLabel() {
      return ROLE_LABEL_MAP[this.currentUser?.vai_tro?.ten] || 'Chủ xe'
    },
    pageTitle() {
      const titles = {
        '/admin/dieu-phoi': 'Bảng điều phối',
        '/admin/phuong-tien': 'Quản lý phương tiện',
        '/admin/giao-dich': 'Giao dịch & Tranh chấp',
        '/admin/nguoi-dung': 'Quản lý người dùng',
        '/admin/thong-ke': 'Báo cáo thống kê',
        '/admin/bao-cao': 'Báo cáo thống kê',
        '/ho-so': 'Hồ sơ cá nhân & eKYC',
        '/doi-mat-khau': 'Đổi mật khẩu',
        '/chat': 'Trao đổi',
        '/chu-xe/xe': 'Đội xe của tôi',
        '/chu-xe/xe/moi': 'Đăng ký xe mới',
        '/chu-xe/don-dat-xe': 'Duyệt đơn đặt xe',
        '/chu-xe/ban-giao': 'Bàn giao & Nhận lại xe',
      }
      if (this.$route.path.startsWith('/chu-xe/xe/') && this.$route.path.endsWith('/sua')) {
        return 'Cập nhật thông tin xe'
      }
      if (this.$route.path.startsWith('/chu-xe/xe/') && this.$route.path.endsWith('/gia')) {
        return 'Cài đặt giá thuê động'
      }
      return titles[this.$route.path] || 'VDS Operations'
    },
  },
  watch: {
    '$route'() {
      this.currentUser = JSON.parse(localStorage.getItem('vds_user') || 'null')
    },
  },
  mounted() {
    this.connectRealtime()
    if (this.currentUser?.id && window.vdsEcho) {
      window.vdsEcho
        .private(`nguoi-dung.${this.currentUser.id}`)
        .listen('.thong-bao.moi', () => this.playNotificationSound())
    }
  },
  methods: {
    async logout() {
      try { await api.post('/dang-xuat') } catch (_) { /* clear local session regardless */ }
      localStorage.removeItem('vds_token')
      localStorage.removeItem('vds_user')
      this.$router.push('/dang-nhap')
    },
  },
}
</script>

<style scoped>
.vds-ops-topbar {
  height: 56px;
  padding: 0 24px;
  background: var(--vds-surface);
  border-bottom: 1px solid var(--vds-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.vds-ops-tb-left {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.vds-ops-page-title {
  font-size: 15px;
  font-weight: 500;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  flex: 0 1 auto;
  min-width: 0;
}

.vds-ops-tb-left > :not(.vds-ops-page-title) {
  flex-shrink: 1;
  min-width: 0;
}

.vds-ops-tb-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.vds-ops-user {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--vds-text-secondary);
  white-space: nowrap;
}

.vds-role-pill {
  padding: 2px 8px;
  border-radius: 6px;
  background: transparent;
  border: 1px solid var(--vds-border);
  color: var(--vds-text-muted);
  font-size: 12px;
  line-height: 18px;
  font-weight: 400;
  white-space: nowrap;
  flex-shrink: 0;
}

@media (max-width: 1279px) {
  .vds-ops-tb-left :deep(.vds-rt-time) {
    display: none;
  }
}

@media (max-width: 1199px) {
  .vds-ops-tb-right .vds-btn-sm {
    min-width: 36px;
    min-height: 36px;
    justify-content: center;
  }
}

@media (max-width: 767px) {
  .vds-ops-topbar {
    padding: 0 12px;
  }

  .vds-ops-page-title {
    font-size: 14px;
  }

}

.vds-btn-sm {
  min-height: 32px;
  padding: 4px 12px;
  font-size: 13px;
}
</style>
