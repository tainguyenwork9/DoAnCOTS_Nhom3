export const VEHICLE_STATUS_MAP = {
  san_sang: { label: 'Sẵn sàng', color: '#079455', tone: 'success' },
  dang_thue: { label: 'Đang di chuyển', color: '#175CD3', tone: 'info' },
  bao_tri: { label: 'Cần bảo trì', color: '#DC6803', tone: 'warning' },
  dang_tranh_chap: { label: 'Đang giải quyết tranh chấp', color: '#D92D20', tone: 'danger' },
  tu_choi: { label: 'Từ chối', color: '#D92D20', tone: 'danger' },
  dang_dieu_phoi: { label: 'Đang điều phối', color: '#DC6803', tone: 'warning' },
  dang_giu_cho: { label: 'Đang giữ chỗ', color: '#EAB308', tone: 'hold' },
  cho_duyet: { label: 'Chờ duyệt', color: '#667085', tone: 'muted' },
  su_co: { label: 'Sự cố', color: '#D92D20', tone: 'danger' },
  mat_gps: { label: 'Mất kết nối GPS', color: '#71717A', tone: 'muted' },
}

export const BOOKING_STATUS_MAP = {
  dang_giu_cho: { label: 'Đang giữ chỗ', tone: 'hold' },
  cho_chu_xe_duyet: { label: 'Đã đặt cọc – Chờ duyệt', tone: 'warning' },
  da_duyet: { label: 'Đã duyệt – Chờ giao xe', tone: 'info' },
  dang_thue: { label: 'Đang thuê', tone: 'info' },
  hoan_thanh: { label: 'Hoàn thành', tone: 'success' },
  da_huy: { label: 'Đã hủy', tone: 'danger' },
  dang_tranh_chap: { label: 'Đang tranh chấp', tone: 'danger' },
}

export const TRANSACTION_STATUS_MAP = {
  thanh_cong: { label: 'Thành công', tone: 'success' },
  cho_duyet: { label: 'Chờ duyệt hoàn', tone: 'warning' },
  cho_xu_ly: { label: 'Chờ xử lý', tone: 'warning' },
  that_bai: { label: 'Thất bại', tone: 'danger' },
  da_hoan: { label: 'Đã hoàn tiền', tone: 'info' },
}

export const DISPUTE_STATUS_MAP = {
  dang_mo: { label: 'Đang mở', tone: 'danger' },
  da_xu_ly: { label: 'Đã xử lý', tone: 'success' },
}

export const USER_STATUS_MAP = {
  hoat_dong: { label: 'Hoạt động', tone: 'success' },
  tam_khoa: { label: 'Tạm khóa', tone: 'danger' },
  cho_kich_hoat: { label: 'Chờ kích hoạt', tone: 'warning' },
}

export const EKYC_STATUS_MAP = {
  da_duyet: { label: 'Đã xác thực', tone: 'success' },
  cho_duyet: { label: 'Chờ duyệt xác thực', tone: 'warning' },
  tu_choi: { label: 'Từ chối', tone: 'danger' },
  chua_gui: { label: 'Chưa gửi', tone: 'muted' },
}

export const ROLE_LABEL_MAP = {
  admin: 'Quản trị viên',
  chu_xe: 'Chủ xe',
  nguoi_thue: 'Khách thuê',
}

export const TRANSACTION_TYPE_MAP = {
  dat_coc: 'Đặt cọc giữ xe',
  hoan_coc: 'Hoàn tiền cọc',
  hoan_coc_du: 'Hoàn cọc còn lại',
  phi_huy: 'Phí hủy đơn',
  boi_thuong: 'Bồi thường',
  thanh_toan: 'Thanh toán thuê xe',
  phat_sinh: 'Phụ phí phát sinh',
}

export function getStatusMeta(status, type = 'vehicle') {
  const maps = {
    booking: BOOKING_STATUS_MAP,
    transaction: TRANSACTION_STATUS_MAP,
    dispute: DISPUTE_STATUS_MAP,
    user: USER_STATUS_MAP,
    ekyc: EKYC_STATUS_MAP,
    vehicle: VEHICLE_STATUS_MAP,
  }
  const map = maps[type] || VEHICLE_STATUS_MAP
  return map[status] || { label: status || 'Không rõ', color: '#71717A', tone: 'muted' }
}

export function getRoleLabel(role) {
  return ROLE_LABEL_MAP[role] || role || 'Người dùng'
}

export function getTransactionTypeLabel(type) {
  return TRANSACTION_TYPE_MAP[type] || type || 'Giao dịch'
}

export function formatCurrency(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} đ`
}

export function formatShortTime(value) {
  if (!value) return 'Chưa có'
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return 'Chưa có'
  return d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
}

export function formatDateTime(value) {
  if (!value) return '—'
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return '—'
  return d.toLocaleString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function getVehicleCategoryKey(vehicle) {
  const modelText = `${vehicle?.hang_xe || ''} ${vehicle?.dong_xe || ''}`.toLowerCase()
  const typeText = `${vehicle?.loai_xe?.ten || ''} ${vehicle?.loai_xe?.mo_ta || ''}`.toLowerCase()

  if (
    modelText.includes('vf')
    || modelText.includes('klara')
    || modelText.includes('feliz')
    || modelText.includes('điện')
    || typeText.includes('điện')
  ) {
    return 'xe_dien'
  }
  // Loại xe do hệ thống quản lý là nguồn đúng nhất: ô tô / bán tải không bao giờ là xe máy
  if (typeText.includes('ô tô') || typeText.includes('bán tải')) {
    return 'o_to'
  }
  if (
    modelText.includes('vision')
    || modelText.includes('grande')
    || /\bsh\b/.test(modelText)
    || modelText.includes('air blade')
    || modelText.includes('lead')
    || modelText.includes('janus')
    || modelText.includes('vario')
    || modelText.includes('vespa')
    || typeText.includes('tay ga')
  ) {
    return 'xe_tay_ga'
  }
  if (
    modelText.includes('wave')
    || modelText.includes('winner')
    || modelText.includes('exciter')
    || modelText.includes('sirius')
    || typeText.includes('xe máy')
    || typeText.includes('mô tô')
  ) {
    return 'xe_may'
  }
  return 'o_to'
}

export function getVehicleCategoryLabel(vehicle) {
  if (vehicle?.loai_xe?.ten) return vehicle.loai_xe.ten
  const key = getVehicleCategoryKey(vehicle)
  if (key === 'xe_dien') return 'Xe điện'
  if (key === 'xe_tay_ga') return 'Xe tay ga'
  if (key === 'xe_may') return 'Xe máy'
  const model = `${vehicle?.dong_xe || ''}`.toLowerCase()
  if (model.includes('cx5') || model.includes('fortuner') || model.includes('innova')) return 'Ô tô SUV / 5-7 chỗ'
  return 'Ô tô 4 chỗ'
}

export function getVehicleSpecs(vehicle) {
  const key = getVehicleCategoryKey(vehicle)
  const model = `${vehicle?.dong_xe || ''}`.toLowerCase()
  if (key === 'xe_tay_ga') {
    return { seats: 2, transmission: 'Tay ga', fuel: 'Xăng' }
  }
  if (key === 'xe_may') {
    const conTay = model.includes('exciter') || model.includes('winner')
    return { seats: 2, transmission: conTay ? 'Côn tay' : 'Xe số', fuel: 'Xăng' }
  }
  if (key === 'xe_dien') {
    const isCar = model.includes('vf')
    return { seats: isCar ? 5 : 2, transmission: 'Tự động', fuel: 'Điện' }
  }
  // Số chỗ theo loại xe: "Ô tô 7 chỗ" → 7, xe bán tải cabin kép → 5
  const loai = `${vehicle?.loai_xe?.ten || ''}`.toLowerCase()
  const soChoTheoLoai = Number(loai.match(/(\d+)\s*chỗ/)?.[1]) || (loai.includes('bán tải') ? 5 : 0)
  return {
    seats: vehicle?.so_cho || soChoTheoLoai || (model.includes('cx5') ? 5 : 4),
    transmission: vehicle?.truyen_dong || 'Tự động',
    fuel: 'Xăng',
  }
}

export function getVehicleMarkerKind(vehicle) {
  const cat = getVehicleCategoryKey(vehicle)
  if (cat === 'xe_dien') return 'electric'
  if (cat === 'xe_may' || cat === 'xe_tay_ga') return 'motorbike'
  return 'car'
}

export function getVehicleFallbackSvg(vehicle) {
  const kind = getVehicleMarkerKind(vehicle)
  const label = `${vehicle?.hang_xe || ''} ${vehicle?.dong_xe || 'VDS'}`.trim()
  const bg = kind === 'electric' ? '%23ECFDF3' : kind === 'motorbike' ? '%23EFF4FF' : '%23F2F4F7'
  const fg = kind === 'electric' ? '%23079455' : '%23175CD3'
  return `data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="400" height="260" viewBox="0 0 400 260"><rect width="400" height="260" fill="${bg}"/><text x="200" y="132" font-family="sans-serif" font-size="18" font-weight="700" fill="${fg}" text-anchor="middle">${encodeURIComponent(label)}</text></svg>`
}

export function getVehicleGallery(vehicle) {
  // Chỉ dùng ảnh thật của xe (chủ xe tải lên / dữ liệu mẫu đúng mẫu xe); không có ảnh thì dùng ảnh chữ thay thế
  const images = (vehicle?.anh_xe || [])
    .map((item) => item?.duong_dan)
    .filter(Boolean)
  return [...new Set(images)]
}

export function getVehicleImage(vehicle) {
  const gallery = getVehicleGallery(vehicle)
  return gallery[0] || getVehicleFallbackSvg(vehicle)
}

export function haversineKm(lat1, lon1, lat2, lon2) {
  const toRad = (deg) => (deg * Math.PI) / 180
  const R = 6371
  const dLat = toRad(lat2 - lat1)
  const dLon = toRad(lon2 - lon1)
  const a = Math.sin(dLat / 2) ** 2
    + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
}

export function computeBearing(lat1, lon1, lat2, lon2) {
  const toRad = (deg) => (deg * Math.PI) / 180
  const toDeg = (rad) => (rad * 180) / Math.PI
  const dLon = toRad(lon2 - lon1)
  const y = Math.sin(dLon) * Math.cos(toRad(lat2))
  const x = Math.cos(toRad(lat1)) * Math.sin(toRad(lat2))
    - Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(dLon)
  return (toDeg(Math.atan2(y, x)) + 360) % 360
}

// Tuyến đường thực tế tại Đà Nẵng dùng riêng cho Chế độ Demo GPS (Opt-in)
export const DANANG_DEMO_ROUTES = [
  [
    [16.0715, 108.2245],
    [16.0668, 108.2248],
    [16.0612, 108.2275],
    [16.0611, 108.2345],
    [16.0610, 108.2448],
    [16.0545, 108.2476],
    [16.0468, 108.2491],
  ],
  [
    [16.0539, 108.1995],
    [16.0585, 108.2098],
    [16.0609, 108.2192],
    [16.0612, 108.2275],
    [16.0665, 108.2302],
    [16.0742, 108.2305],
  ],
  [
    [16.0718, 108.2136],
    [16.0719, 108.2202],
    [16.0721, 108.2272],
    [16.0721, 108.2368],
    [16.0720, 108.2452],
  ],
]
