<template>
  <div class="vds-theme-light vds-client-shell" :class="{ 'is-full-bleed-shell': isFullBleed }">
    <TopClient />
    <main class="vds-client-main" :class="{ 'is-full-bleed': isFullBleed }">
      <slot />
    </main>
    <BotRocker v-if="!isFullBleed" class="d-none d-md-block" />

    <!-- Mobile Bottom Navigation -->
    <nav class="vds-mobile-bottom-nav" aria-label="Điều hướng nhanh">
      <router-link to="/" class="vds-mb-item" :class="{ active: $route.path === '/' }">
        <Search :size="18" />
        <span>Tìm xe</span>
      </router-link>
      <router-link to="/ban-do" class="vds-mb-item" :class="{ active: $route.path === '/ban-do' }">
        <Map :size="18" />
        <span>Bản đồ</span>
      </router-link>
      <router-link to="/don-thue" class="vds-mb-item" :class="{ active: $route.path === '/don-thue' }">
        <CalendarClock :size="18" />
        <span>Chuyến</span>
      </router-link>
      <router-link :to="signedIn ? '/ho-so' : '/dang-nhap'" class="vds-mb-item" :class="{ active: $route.path === '/ho-so' }">
        <User :size="18" />
        <span>{{ signedIn ? 'Tài khoản' : 'Đăng nhập' }}</span>
      </router-link>
    </nav>
  </div>
</template>

<script>
import { CalendarClock, Map, Search, User } from 'lucide-vue-next'
import TopClient from '../components/TopClient.vue'
import BotRocker from '../components/BotRocker.vue'

export default {
  name: 'ClientLayout',
  components: { TopClient, BotRocker, CalendarClock, Map, Search, User },
  computed: {
    isFullBleed() {
      return Boolean(this.$route?.meta?.fullBleed)
    },
    signedIn() {
      return Boolean(localStorage.getItem('vds_token'))
    },
  },
}
</script>

<style scoped>
.vds-client-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: var(--vds-bg);
  color: var(--vds-text);
}

.vds-client-shell.is-full-bleed-shell {
  height: 100dvh;
  overflow: hidden;
}

.vds-client-main {
  flex: 1;
  width: 100%;
  max-width: 1320px;
  margin: 0 auto;
  padding: 24px 16px;
}

.vds-client-main.is-full-bleed {
  max-width: none;
  margin: 0;
  padding: 0;
  flex: 1 1 0%;
  min-height: 0;
  height: calc(100dvh - var(--vds-header-height));
  overflow: hidden;
  display: block;
}

.vds-mobile-bottom-nav {
  display: none;
}

@media (max-width: 767px) {
  .vds-client-shell:not(.is-full-bleed-shell) {
    padding-bottom: 62px;
  }

  .vds-client-main {
    padding: 16px 12px 24px;
  }

  .vds-client-main.is-full-bleed {
    height: calc(100vh - var(--vds-header-height) - 56px);
    padding: 0;
  }

  .vds-mobile-bottom-nav {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    height: 56px;
    background: var(--vds-surface);
    border-top: 1px solid var(--vds-border);
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    z-index: 600;
  }

  .vds-mb-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 500;
    color: var(--vds-text-secondary);
    text-decoration: none;
  }

  .vds-mb-item.active {
    color: var(--vds-primary);
    font-weight: 600;
  }
}
</style>
