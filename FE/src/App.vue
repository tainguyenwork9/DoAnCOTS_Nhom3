<template>
  <component :is="layout">
    <router-view />
  </component>
</template>

<script>
export default {
  name: 'App',
  computed: {
    layout() {
      const metaLayout = this.$route.meta.layout || 'client'
      if (this.$route.meta.keepOpsShell) {
        const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
        const role = user?.vai_tro?.ten
        if (role === 'admin' || role === 'chu_xe') {
          return 'default-layout'
        }
      }
      return `${metaLayout}-layout`
    },
  },
}
</script>
