# DoAnCOTS

Hệ thống thuê xe máy và ô tô theo giờ ở Đà Nẵng (VDS). Gồm Laravel 12 (BE) và Vue 3 + Vite (FE), dữ liệu lưu trên MySQL, cập nhật realtime qua Laravel Reverb, thu cọc qua SePay.

## Cần có

- PHP 8.2 trở lên, Composer 2
- MySQL hoặc MariaDB, ví dụ MySQL của XAMPP
- Node.js 22 trở lên và npm

## Chạy nhanh trên Windows

Sau khi cài đặt xong lần đầu (các mục bên dưới), bấm đúp `ChayDuAn.bat`. File này bật MySQL của XAMPP (ở `C:\xampp`), API, Reverb, queue và FE, mỗi dịch vụ trong một cửa sổ thu nhỏ, rồi mở trình duyệt. Dịch vụ nào đang chạy thì bỏ qua. Muốn tắt, đóng các cửa sổ "VDS ..." trên thanh tác vụ.

## Chạy BE

Tạo hai database `doancots` (chạy thật) và `doancots_test` (cho `php artisan test`). Sau đó, từ thư mục gốc:

```powershell
cd BE
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

`.env.example` đã cấu hình sẵn MySQL `root` không mật khẩu, múi giờ `Asia/Ho_Chi_Minh` và Reverb. Sửa `DB_*` nếu máy bạn khác.

Mở thêm ba terminal trong thư mục `BE` cho các tiến trình nền:

```powershell
php artisan reverb:start
```

```powershell
php artisan queue:work
```

```powershell
php artisan schedule:work
```

- `reverb:start`: máy chủ WebSocket cho thông báo, chat, trạng thái xe và cảnh báo điều phối.
- `queue:work`: gửi các sự kiện realtime. Thiếu tiến trình này thì trang vẫn chạy nhưng không tự cập nhật.
- `schedule:work`: mỗi phút nhả các giữ chỗ quá 10 phút chưa thanh toán (lệnh `vds:release-holds`).

Giả lập xe đang thuê chạy trên đường (để demo bản đồ điều phối), mở thêm một cửa sổ:

```powershell
php artisan vds:xe-chay
```

- Các xe có trạng thái Đang thuê lần lượt đi tới trạm hoặc địa điểm quen thuộc ở Đà Nẵng, theo lộ trình đường bộ lấy từ OSRM. Lộ trình được lưu trong `storage/app/gia-lap/osrm`, lần sau không cần mạng. Nếu mất mạng mà chưa có lộ trình lưu sẵn, xe đi thẳng tới điểm đến.
- Mỗi giây ghi vị trí vào bảng `xe` và phát sự kiện `xe.vi-tri`, mỗi 10 giây lưu một điểm vào `vi_tri_xe` cho nút Lịch sử. Admin (Bảng điều phối) và chủ xe (Đội xe của tôi) thấy xe chạy, kèm tốc độ và hướng đi. Khi xe vừa ra khỏi bán kính trạm, Admin nhận cảnh báo GPS.
- Tùy chọn: `--tang-toc=3` cho xe chạy nhanh gấp 3 khi demo, `--chu-ky=2` để 2 giây cập nhật một lần, `--xe=5 --xe=13` để chỉ cho vài xe chạy (kể cả xe không ở trạng thái Đang thuê), `--thoi-gian=60` để tự dừng sau 60 giây. Bấm Ctrl+C để dừng.
- PHP cần bộ chứng chỉ gốc để gọi OSRM qua HTTPS: khai báo `curl.cainfo` và `openssl.cafile` trong `php.ini`.

Chạy test:

```powershell
php artisan test
```

## Chạy FE

Mở một terminal khác từ thư mục gốc:

```powershell
cd FE
npm ci
Copy-Item .env.example .env
npm run dev
```

Mở http://localhost:5173. Chạy `npm run build` để tạo bản build.

## Giao diện sáng, tối và ngôn ngữ

Nút VI/EN và nút mặt trăng, mặt trời nằm trên thanh trên cùng. Lựa chọn được nhớ trong trình duyệt. Lần đầu mở, giao diện đi theo chế độ sáng hoặc tối của máy.

- FE: câu tiếng Việt trong mã chính là khóa dịch, bản tiếng Anh nằm ở `FE/src/i18n/en.js`. Câu chưa có bản dịch sẽ hiện tiếng Việt.
- BE: FE gửi header `Accept-Language`, BE trả thông báo và lỗi theo `BE/lang/en.json`. Thông báo gửi cho người khác được dịch theo ngôn ngữ người nhận chọn lần cuối, lưu ở cột `nguoi_dung.ngon_ngu`.
- Dữ liệu do người dùng nhập như tên trạm, loại xe, tin nhắn và mô tả xe được giữ nguyên, không dịch.

## Tài khoản demo

`php artisan migrate --seed` tạo sẵn dữ liệu Đà Nẵng: 4 trạm, 8 xe có ảnh tạm, khoảng 40 đơn có giao dịch và đánh giá. Mọi tài khoản dùng mật khẩu `password`.

| Email | Vai trò | Ghi chú |
|---|---|---|
| `admin@vds.test` | Admin | Điều phối, duyệt, giao dịch, báo cáo |
| `owner@vds.test`, `owner2@vds.test` | Chủ xe | Có xe và đơn chờ duyệt |
| `renter@vds.test`, `renter2@vds.test` | Người thuê | Đã xác thực eKYC |
| `newbie@vds.test` | Người thuê | Hồ sơ eKYC đang chờ duyệt |
| `blocked@vds.test` | Người thuê | Tài khoản bị khóa |

Ảnh xe trong dữ liệu demo là link tới Wikimedia Commons. Ảnh do chủ xe tải lên được lưu trong `BE/storage`.

## Thanh toán cọc qua SePay

Cọc bằng 100% giá thuê. Khi đặt xe, hệ thống giữ chỗ 10 phút và hiện mã VietQR có nội dung là mã đơn (dạng `BK123456`). SePay gọi webhook khi tài khoản nhận tiền.

Điền vào `BE/.env`:

```
SEPAY_API_KEY=      # API key tạo trong mục Webhooks của SePay
SEPAY_BANK=         # Mã ngân hàng, ví dụ MBBank
SEPAY_ACCOUNT=      # Số tài khoản nhận tiền
SEPAY_ACCOUNT_NAME= # Tên chủ tài khoản
```

Trên SePay, tạo webhook trỏ tới `https://<tên-miền>/api/thanh-toan/sepay/webhook`, chọn xác thực bằng API Key. Máy chạy local không nhận được webhook, vì vậy khi `APP_ENV=local`:

- trang thanh toán có nút "Giả lập đã chuyển khoản";
- hoặc chạy lệnh `php artisan vds:fake-deposit BK123456`.

Quy tắc hoàn cọc: hủy trước giờ nhận xe từ 24 giờ trở lên được hoàn 100%, dưới 24 giờ hoàn 50%, chủ xe từ chối thì hoàn 100%. Tiền về sau khi giữ chỗ đã hết hạn sẽ tạo lệnh hoàn chờ admin xác nhận.

## Giá thuê

Giá gốc bằng số ngày nhân giá ngày, cộng phần giờ lẻ nhân giá giờ (phần giờ lẻ không vượt quá giá ngày). Mỗi giờ thuê áp mức phụ thu cao nhất đang có hiệu lực:

- giờ cao điểm 7–9h và 17–19h;
- cuối tuần (thứ 7, chủ nhật);
- ngày lễ 1/1, 30/4, 1/5, 2/9.

Tổng làm tròn lên hàng nghìn. Trả xe trễ tính thêm phí trễ theo giờ do chủ xe đặt.
