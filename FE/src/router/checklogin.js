export default function checklogin(to, from, next) {
  const token = localStorage.getItem('vds_token')
  const user = JSON.parse(localStorage.getItem('vds_user') || 'null')
  const role = user?.vai_tro?.ten

  if (to.meta.requiresAuth && !token) {
    return next({ path: '/dang-nhap', query: { redirect: to.fullPath } })
  }
  if (to.meta.roles?.length && !to.meta.roles.includes(role)) {
    return next(role === 'admin' ? '/admin/dieu-phoi' : '/')
  }
  if (to.meta.guestOnly && token) {
    return next(role === 'admin' ? '/admin/dieu-phoi' : role === 'chu_xe' ? '/chu-xe/xe' : '/')
  }

  return next()
}
