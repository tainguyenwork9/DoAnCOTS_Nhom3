# VDS – Design System & Architecture Specification

## 1. Design Direction (5-Line Statement)
- **Domain & World:** Nền tảng cho thuê và điều phối phương tiện thời gian thực tại Đà Nẵng (VDS — Vehicle Dispatch System).
- **Dual-Mode Personality:** Khách hàng sử dụng Light Mode sáng rõ, tối giản theo phong cách bản đồ đô thị (Map-First); Điều phối viên sử dụng Dark Mode chuyên dụng mật độ thông tin cao với điểm nhấn Lime Green.
- **Visual Hierarchy:** Bản đồ GPS tương tác là trung tâm không gian; danh sách phương tiện dạng horizontal compact card neo cạnh trái; số liệu giá, tốc độ, tọa độ và thời gian dùng `tabular-nums`.
- **Typography & Grid:** Font `Be Vietnam Pro` (kèm `Inter` dự phòng) hỗ trợ đầy đủ dấu tiếng Việt, lưới `8px` (`4px` micro-step), bo góc `8px–16px`, viền mảnh `1px`.
- **Anti-Slop Commitment:** Không gradient tím-xanh, không glassmorphism tràn lan, không emoji làm icon, không hero section khổng lồ, không dữ liệu giả; mọi trạng thái đều phản ánh dữ liệu thật từ API/WebSocket.

---

## 2. Color Tokens

### Light Mode — Khách hàng (`:root` / `.vds-theme-light`)
| Token | Hex | Vai trò |
| :--- | :--- | :--- |
| `--vds-bg` | `#F7F8FA` | Nền trang chính |
| `--vds-surface` | `#FFFFFF` | Card, panel, header |
| `--vds-surface-raised` | `#F2F4F7` | Input, hover row |
| `--vds-primary` | `#175CD3` | CTA chính, trạng thái chọn |
| `--vds-primary-hover` | `#1249AD` | Hover CTA chính |
| `--vds-primary-soft` | `#EFF4FF` | Nền nhẹ cho item active |
| `--vds-text` | `#101828` | Chữ chính (WCAG AA+) |
| `--vds-text-secondary` | `#667085` | Chữ phụ, nhãn |
| `--vds-border` | `#E4E7EC` | Đường viền 1px |
| `--vds-success` | `#079455` | Sẵn sàng / Thành công |
| `--vds-warning` | `#DC6803` | Đang giữ chỗ / Cảnh báo |
| `--vds-danger` | `#D92D20` | Sự cố / Xung đột / Hủy |
| `--vds-info` | `#175CD3` | Đang thuê |

### Dark Mode — Điều phối viên (`.vds-theme-ops`)
| Token | Hex | Vai trò |
| :--- | :--- | :--- |
| `--vds-bg` | `#101113` | Nền Operations Dashboard |
| `--vds-surface` | `#191B1F` | Sidebar, panel chính |
| `--vds-surface-raised` | `#22252A` | Floating panel, input, row hover |
| `--vds-primary` | `#C2F542` | Lime Green Accent |
| `--vds-primary-hover` | `#B1E62E` | Hover accent |
| `--vds-primary-ink` | `#101113` | Chữ trên nền Lime Green |
| `--vds-text` | `#F5F5F5` | Chữ chính |
| `--vds-text-secondary` | `#A1A1AA` | Chữ phụ, metadata |
| `--vds-border` | `#303238` | Đường viền 1px |
| `--vds-map-bg` | `#15191D` | Nền bản đồ Dark Mode |

### Mã màu trạng thái phương tiện (Thống nhất toàn hệ thống)
| Trạng thái | Mã hệ thống | Màu | Nhãn tiếng Việt |
| :--- | :--- | :--- | :--- |
| Sẵn sàng | `san_sang` | `#079455` (Xanh lá) | Sẵn sàng |
| Đang thuê | `dang_thue` | `#175CD3` (Xanh dương) | Đang thuê |
| Đang điều phối / Bảo trì | `bao_tri` / `dang_dieu_phoi` | `#DC6803` (Cam) | Bảo trì / Điều phối |
| Đang giữ chỗ | `dang_giu_cho` | `#EAB308` (Vàng) | Đang giữ chỗ |
| Chờ duyệt | `cho_duyet` | `#667085` (Xám) | Chờ duyệt |
| Sự cố | `su_co` | `#D92D20` (Đỏ) | Sự cố |
| Mất kết nối GPS | `mat_gps` | `#71717A` (Xám đậm) | Mất kết nối GPS |

---

## 3. Typography, Spacing & Motion
- **Font:** `'Be Vietnam Pro', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif` (weights 400, 500, 600, 700).
- **Tabular Numbers:** `.vds-tabular` (`font-variant-numeric: tabular-nums`) bắt buộc cho giá thuê, tốc độ km/h, tọa độ GPS, thời gian giữ chỗ, thống kê.
- **Spacing Scale:** Bội số 8px (`4, 8, 12, 16, 20, 24, 32, 48, 64`).
- **Radii:** `6px` (badge/tag), `8px` (input/button), `12px` (card), `16px` (floating panel/sheet).
- **Motion:** `cubic-bezier(0.22, 1, 0.36, 1)`, `150ms–250ms`, tôn trọng `@media (prefers-reduced-motion: reduce)`.
- **Icons:** `lucide-vue-next` thống nhất `16px–20px`, `stroke-width: 1.75`.

---

## 4. Bản đồ GPS Realtime & Marker Specification
- **Thư viện:** Giữ nguyên `leaflet` (`^1.9.4`) theo stack hiện tại.
- **Khu vực mặc định:** Đà Nẵng (`16.0544, 108.2022`), tile Light (CARTO Voyager / OSM) và Dark (CARTO Dark Matter) chuyển đổi trực tiếp không cần reload.
- **Custom SVG Top-Down Vehicle Markers:**
  - Icon SVG nhìn từ trên xuống riêng cho **Ô tô**, **Xe máy / Xe tay ga**, **Xe điện**.
  - Xoay theo góc `huong_di_chuyen` (heading) khi có dữ liệu, kết hợp vòng trạng thái theo mã màu.
  - Không dùng pin mặc định cho xe. Marker trạm xe dùng biểu tượng trạm riêng biệt.
- **Tính năng bản đồ:**
  - Zoom in/out, Pan, Fullscreen, Định vị người dùng, Chuyển Light/Dark Map, Tìm kiếm theo biển số, Lọc phương tiện, Tìm xe gần nhất, Marker clustering theo lưới tọa độ khi thu nhỏ, Hiển thị trạm xe, Follow Mode (chỉ khóa camera theo xe khi người dùng bật Follow Mode), Interpolation mượt (`requestAnimationFrame`) khi tọa độ cập nhật.
- **Chế độ Demo GPS (Opt-in):**
  - Mặc định sử dụng dữ liệu tọa độ thật từ API (`/xe`, `/admin/dieu-phoi`).
  - Khi bật công tắc **Chế độ Demo mô phỏng GPS**, hiển thị rõ nhãn **"Dữ liệu mô phỏng"** trên bản đồ và chỉ mô phỏng di chuyển dọc các tuyến đường thực tế tại Đà Nẵng (Cầu Rồng, Võ Nguyên Giáp, Bạch Đằng, Nguyễn Văn Linh) trên client mà không làm sai lệch dữ liệu thật.

---

## 5. Realtime WebSocket Contract (Laravel Echo + Reverb)
- **Singleton:** `window.vdsEcho` quản lý kết nối duy nhất qua `realtimeMixin.js`.
- **Trạng thái kết nối:** `connecting` (● Đang kết nối), `connected` (● Trực tuyến), `reconnecting` (● Đang kết nối lại), `disconnected` (● Mất kết nối).
- **Xử lý mất kết nối:** Giữ vị trí cuối cùng đã biết, hiển thị thời điểm cập nhật cuối, đánh dấu dữ liệu cũ, tự động reconnect với exponential backoff, gọi `onRealtimeReconnect()` đồng bộ lại API khi kết nối lại.
- **Channels & Events chính xác từ Backend:**
  - Public `xe` → `.xe.trang-thai`
  - Private `dieu-phoi` → `.dieu-phoi.canh-bao`
  - Private `nguoi-dung.{id}` → `.thong-bao.moi`, `.don.trang-thai`
  - Private `don-dat-xe.{id}.tin-nhan` → `.tin-nhan.moi`

---

## 6. Kiểm soát đồng thời (Concurrency UX)
- Backend (`/api/dat-xe`) là nguồn xác nhận trạng thái cuối cùng (lock DB + `han_giu_cho`).
- Khóa nút submit (`isSubmitting`) ngay khi gửi yêu cầu để chống submit lặp.
- Không hiển thị thành công trước khi API trả kết quả.
- Khi nhận HTTP `409` / `422` xung đột giữ chỗ, hiển thị thông báo:
  `"Phương tiện này vừa được người khác đặt. Bạn có thể lựa chọn một phương tiện khác gần đây."`
- Đồng bộ trạng thái giữ chỗ qua `.xe.trang-thai` và `.don.trang-thai`, hiển thị đồng hồ đếm ngược `han_giu_cho` từ server.

---

## 7. Tính năng chưa có Backend hỗ trợ (Minh bạch phạm vi)
Theo nguyên tắc giữ nguyên Backend và Schema Database hiện có, các mục sau được thiết kế giao diện/trạng thái phù hợp nhưng **chưa có API lưu trữ phía server**:
1. **Lịch sử hành trình GPS chi tiết (breadcrumbs):** DB hiện chỉ lưu tọa độ hiện tại (`vi_do`, `kinh_do`), chưa có bảng lịch sử tọa độ theo thời gian. Nút "Xem hành trình" hiển thị trạng thái thông báo rõ ràng hoặc tuyến mô phỏng trong chế độ Demo.
2. **Tốc độ & Hướng di chuyển thời gian thực từ phần cứng GPS:** Bảng `xe` hiện chưa lưu `toc_do` và `huong_di_chuyen` từ thiết bị thực; khi chưa có telemetry thực, hệ thống hiển thị `—` (hoặc giá trị mô phỏng có nhãn *Dữ liệu mô phỏng* trong Demo Mode).
3. **Danh sách xe yêu thích lưu trữ lâu dài:** Chưa có API `/yeu-thich`; giao diện hỗ trợ lưu tạm trên `localStorage` của trình duyệt.
4. **Quên mật khẩu qua email OTP/token:** Backend hiện có `/doi-mat-khau` (khi đã đăng nhập) và `/kich-hoat/{id}`, chưa có endpoint gửi email khôi phục mật khẩu; giao diện cung cấp màn hình hướng dẫn liên hệ quản trị viên/hỗ trợ và giữ nguyên form đổi mật khẩu khi đã đăng nhập.
