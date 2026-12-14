import { createRouter, createWebHistory } from 'vue-router'
import checklogin from './checklogin'

const routes = [
  { path: '/', component: () => import('../components/Client/TrangChu/index.vue'), meta: { layout: 'client', fullBleed: true } },
  { path: '/ban-do', component: () => import('../components/Client/TrangChu/index.vue'), meta: { layout: 'client', fullBleed: true, mapFocus: true } },
  { path: '/xe/:id', component: () => import('../components/Client/ChiTietXe/index.vue'), meta: { layout: 'client' } },
  { path: '/dang-nhap', component: () => import('../components/Auth/DangNhap/index.vue'), meta: { layout: 'blank', guestOnly: true } },
  { path: '/dang-ky', component: () => import('../components/Auth/DangKy/index.vue'), meta: { layout: 'blank', guestOnly: true } },
  { path: '/quen-mat-khau', component: () => import('../components/Auth/QuenMatKhau/index.vue'), meta: { layout: 'blank', guestOnly: true } },
  { path: '/kich-hoat/:id', redirect: '/dang-nhap' },
  { path: '/ho-so', component: () => import('../components/Auth/HoSoCaNhan/index.vue'), meta: { layout: 'client', requiresAuth: true, keepOpsShell: true } },
  { path: '/doi-mat-khau', component: () => import('../components/Auth/DoiMatKhau/index.vue'), meta: { layout: 'client', requiresAuth: true, keepOpsShell: true } },
  { path: '/dat-xe/:donId', component: () => import('../components/Client/DatThueXe/index.vue'), meta: { layout: 'client', requiresAuth: true } },
  { path: '/don-thue', component: () => import('../components/Client/DonThueCuaToi/index.vue'), meta: { layout: 'client', requiresAuth: true } },
  { path: '/danh-gia/:donId', component: () => import('../components/Client/DanhGiaXe/index.vue'), meta: { layout: 'client', requiresAuth: true } },
  { path: '/chat', component: () => import('../components/Client/TraoDoiChat/index.vue'), meta: { layout: 'client', requiresAuth: true, keepOpsShell: true } },
  { path: '/chu-xe/xe', component: () => import('../components/ChuXe/QuanLyPhuongTien/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/chu-xe/xe/moi', component: () => import('../components/ChuXe/DangKyXeMoi/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/chu-xe/xe/:id/sua', component: () => import('../components/ChuXe/DangKyXeMoi/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/chu-xe/xe/:id/gia', component: () => import('../components/ChuXe/CaiDatGiaThue/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/chu-xe/don-dat-xe', component: () => import('../components/ChuXe/DuyetDonDatXe/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/chu-xe/ban-giao', component: () => import('../components/ChuXe/BanGiaoXe/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['chu_xe'] } },
  { path: '/admin/nguoi-dung', component: () => import('../components/Admin/QuanLyNguoiDung/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['admin'], opsDark: true } },
  { path: '/admin/phuong-tien', component: () => import('../components/Admin/QuanLyPhuongTien/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['admin'], opsDark: true } },
  { path: '/admin/dieu-phoi', component: () => import('../components/Admin/BangDieuPhoi/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['admin'], opsDark: true, fullBleed: true } },
  { path: '/admin/giao-dich', component: () => import('../components/Admin/GiaoDichTranhChap/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['admin'], opsDark: true } },
  { path: '/admin/thong-ke', component: () => import('../components/Admin/BaoCaoThongKe/index.vue'), meta: { layout: 'default', requiresAuth: true, roles: ['admin'], opsDark: true } },
  { path: '/admin/bao-cao', redirect: '/admin/thong-ke' },
  { path: '/admin', redirect: '/admin/thong-ke' },
  { path: '/chu-xe', redirect: '/chu-xe/xe' },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 }
  },
})

router.beforeEach(checklogin)

export default router
