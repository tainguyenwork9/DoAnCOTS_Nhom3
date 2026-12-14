<template>
  <div class="vds-ops-shell" :class="isOpsDark ? 'vds-theme-ops' : 'vds-theme-light'">
    <MenuRocker :dark="isOpsDark" />
    <div class="vds-ops-body">
      <TopRocker :dark="isOpsDark" />
      <main class="vds-ops-main" :class="{ 'is-full-bleed': isFullBleed }">
        <slot />
      </main>
    </div>
  </div>
</template>

<script>
import TopRocker from '../components/TopRocker.vue'
import MenuRocker from '../components/MenuRocker.vue'

export default {
  name: 'DefaultLayout',
  components: { TopRocker, MenuRocker },
  computed: {
    isOpsDark() {
      if (this.$route?.meta?.opsDark) return true
      if (this.$route?.meta?.keepOpsShell) {
        const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
        return user?.vai_tro?.ten === 'admin'
      }
      return false
    },
    isFullBleed() {
      return Boolean(this.$route?.meta?.fullBleed)
    },
  },
}
</script>

<style scoped>
.vds-ops-shell {
  min-height: 100vh;
  display: flex;
  background: var(--vds-bg);
  color: var(--vds-text);
}

.vds-ops-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.vds-ops-main {
  flex: 1;
  padding: 24px;
  overflow-x: hidden;
}

.vds-ops-main.is-full-bleed {
  flex: 0 0 auto;
  padding: 0;
  height: calc(100vh - 56px);
  min-height: 0;
  overflow: hidden;
}

@media (max-width: 767px) {
  .vds-ops-shell {
    flex-direction: column;
  }

  .vds-ops-main {
    padding: 16px;
  }

  .vds-ops-main.is-full-bleed {
    height: auto;
    min-height: calc(100vh - 110px);
    overflow: visible;
  }
}
</style>
