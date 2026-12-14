<?php

use App\Models\BangGia;
use App\Models\CauHinh;
use App\Models\DonDatXe;
use App\Models\GiaoDich;
use App\Models\LoaiXe;
use App\Models\NgayLe;
use App\Models\NguoiDung;
use App\Models\Tram;
use App\Models\ViTriXe;
use App\Models\Xe;
use App\Events\CanhBaoDieuPhoi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function ruleRenter(): NguoiDung
{
    return NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
}

function ruleVehicle(): Xe
{
    return Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
}

function holdFor(Xe $xe, Carbon $nhan, Carbon $tra): array
{
    return test()->actingAs(ruleRenter())->postJson('/api/dat-xe', [
        'xe_id' => $xe->id,
        'thoi_gian_nhan' => $nhan->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => $tra->format('Y-m-d H:i:s'),
    ])->assertCreated()->json('data');
}

test('deposit is 30 percent of the estimated cost and the vehicle keeps its status', function () {
    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addDays(3)->setTime(9, 0), now()->addDays(3)->setTime(13, 0));

    expect($don['tien_coc'])->toBe((int) (ceil($don['chi_phi_du_kien'] * 0.3 / 1000) * 1000));
    expect($xe->fresh()->trang_thai)->toBe('san_sang');
});

test('the same vehicle can be held for two different time slots', function () {
    $xe = ruleVehicle();
    holdFor($xe, now()->addDays(3)->setTime(8, 0), now()->addDays(3)->setTime(10, 0));
    holdFor($xe, now()->addDays(3)->setTime(12, 0), now()->addDays(3)->setTime(14, 0));

    expect(DonDatXe::where('xe_id', $xe->id)->where('trang_thai', 'dang_giu_cho')->count())->toBe(2);
});

test('price is computed hour by hour with the highest surcharge only', function () {
    $g = new BangGia(['gia_theo_gio' => 100000, 'gia_theo_ngay' => 1000000, 'phu_thu_gio_cao_diem' => 20, 'phu_thu_cuoi_tuan' => 10, 'phu_thu_ngay_le' => 50]);
    // Thứ Bảy 19/12/2026 từ 16h đến 19h: 1 giờ cuối tuần (10%) + 2 giờ cao điểm cuối tuần (lấy 20%).
    $gia = $g->tinhGia(Carbon::parse('2026-12-19 16:00'), Carbon::parse('2026-12-19 19:00'));
    expect($gia['chi_phi_du_kien'])->toBe(110000 + 120000 + 120000);

    NgayLe::create(['ngay' => '2026-12-21', 'ten' => 'Ngày lễ thử']);
    // Thứ Hai ngày lễ, 17h-18h: cao điểm 20% và ngày lễ 50% -> lấy 50%.
    $le = $g->tinhGia(Carbon::parse('2026-12-21 17:00'), Carbon::parse('2026-12-21 18:00'));
    expect($le['chi_phi_du_kien'])->toBe(150000);

    // Thứ Ba 20h-21h: ngoài khung cao điểm 17h-20h.
    $thuong = $g->tinhGia(Carbon::parse('2026-12-22 20:00'), Carbon::parse('2026-12-22 21:00'));
    expect($thuong['chi_phi_du_kien'])->toBe(100000);
});

test('rentals of 24 hours or more use the cheaper day price', function () {
    $g = new BangGia(['gia_theo_gio' => 100000, 'gia_theo_ngay' => 600000, 'phu_thu_gio_cao_diem' => 0, 'phu_thu_cuoi_tuan' => 0, 'phu_thu_ngay_le' => 0]);
    $gia = $g->tinhGia(Carbon::parse('2026-12-22 08:00'), Carbon::parse('2026-12-23 10:00'));

    expect($gia['so_gio'])->toBe(26);
    expect($gia['chi_phi_du_kien'])->toBe(600000 + 200000);
});

test('cancellation refund follows the time tiers', function (int $gioTruoc, int $tyLe) {
    $xe = ruleVehicle();
    $nhan = now()->addHours($gioTruoc)->addMinutes(5);
    $don = holdFor($xe, $nhan, $nhan->copy()->addHours(3));
    test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();

    $res = test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/huy")->assertOk();

    expect($res->json('hoan_tien'))->toBe((int) floor($don['tien_coc'] * $tyLe / 100));
    expect($res->json('phi_huy'))->toBe($don['tien_coc'] - (int) floor($don['tien_coc'] * $tyLe / 100));
})->with([
    'hơn 24 giờ' => [30, 100],
    'từ 2 đến 24 giờ' => [5, 50],
    'dưới 2 giờ' => [1, 0],
]);

test('cancelling a hold before paying is free', function () {
    $don = holdFor(ruleVehicle(), now()->addDays(2), now()->addDays(2)->addHours(3));

    test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/huy")
        ->assertOk()->assertJsonPath('hoan_tien', 0)->assertJsonPath('phi_huy', 0);
    expect(GiaoDich::where('don_dat_xe_id', $don['id'])->count())->toBe(0);
});

test('owner rejection always refunds the full deposit', function () {
    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addHours(1)->addMinutes(30), now()->addHours(5));
    test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();

    test()->actingAs(NguoiDung::findOrFail($xe->chu_xe_id))->postJson("/api/don-dat-xe/{$don['id']}/tu-choi", ['ly_do' => 'Xe cần bảo dưỡng đột xuất'])->assertOk();

    expect((int) GiaoDich::where('don_dat_xe_id', $don['id'])->where('loai', 'hoan_coc')->value('so_tien'))->toBe($don['tien_coc']);
});

test('renters without approved eKYC cannot book', function () {
    $chuaDuyet = NguoiDung::where('email', 'thue1@vds.vn')->firstOrFail();
    $xe = ruleVehicle();

    test()->actingAs($chuaDuyet)->postJson('/api/dat-xe', [
        'xe_id' => $xe->id,
        'thoi_gian_nhan' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => now()->addDays(3)->format('Y-m-d H:i:s'),
    ])->assertForbidden()->assertJsonPath('message', 'Vui lòng hoàn tất xác thực eKYC trước khi đặt xe');
});

test('owners without approved eKYC cannot register vehicles', function () {
    $owner = NguoiDung::where('email', 'chuxe1@vds.vn')->firstOrFail();
    $owner->update(['trang_thai_ekyc' => 'cho_duyet']);

    $this->actingAs($owner)->postJson('/api/chu-xe/xe', [
        'bien_so' => '43A-999.99', 'hang_xe' => 'Honda', 'dong_xe' => 'City', 'nam_san_xuat' => 2023,
        'loai_xe_id' => LoaiXe::first()->id, 'tram_id' => Tram::first()->id,
        'anh_dang_ky' => $this->fakeImage('dk.png'), 'anh' => $this->fourImages(),
    ])->assertForbidden()->assertJsonPath('message', 'Vui lòng hoàn tất xác thực eKYC trước khi đăng ký xe');
});

test('vehicle registration requires exactly four photos', function () {
    $owner = NguoiDung::where('email', 'chuxe1@vds.vn')->firstOrFail();

    $this->actingAs($owner)->postJson('/api/chu-xe/xe', [
        'bien_so' => '43A-999.98', 'hang_xe' => 'Honda', 'dong_xe' => 'City', 'nam_san_xuat' => 2023,
        'loai_xe_id' => LoaiXe::first()->id, 'tram_id' => Tram::first()->id,
        'anh_dang_ky' => $this->fakeImage('dk.png'), 'anh' => [$this->fakeImage('a.png'), $this->fakeImage('b.png')],
    ])->assertUnprocessable()->assertJsonPath('errors.anh.0', 'Vui lòng tải đủ 4 ảnh các góc xe');
});

test('handoff requires four photos and a fuel level', function () {
    Storage::fake('public');
    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addDay(), now()->addDays(2));
    $this->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();
    $owner = NguoiDung::findOrFail($xe->chu_xe_id);
    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$don['id']}/duyet")->assertOk();

    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$don['id']}/ban-giao", [
        'so_km' => 100, 'anh' => [$this->fakeImage('a.png')],
    ])->assertUnprocessable()
        ->assertJsonPath('errors.anh.0', 'Vui lòng tải đủ 4 ảnh các góc xe')
        ->assertJsonPath('errors.muc_nhien_lieu.0', 'Vui lòng nhập mức nhiên liệu (%)');

    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$don['id']}/ban-giao", [
        'so_km' => 100, 'muc_nhien_lieu' => 75, 'anh' => $this->fourImages(),
    ])->assertCreated()->assertJsonPath('data.muc_nhien_lieu', 75);
});

test('owner price cannot be below the floor price and surcharges stay within 0 to 100 percent', function () {
    $xe = ruleVehicle();
    $owner = NguoiDung::findOrFail($xe->chu_xe_id);
    $giaSan = $xe->loaiXe->giaSan();
    $hopLe = ['gia_theo_gio' => $giaSan, 'gia_theo_ngay' => $giaSan * 10, 'phu_thu_gio_cao_diem' => 20, 'phu_thu_cuoi_tuan' => 10, 'phu_thu_ngay_le' => 50, 'phi_tre_moi_gio' => 0];

    $this->actingAs($owner)->putJson("/api/chu-xe/xe/{$xe->id}/gia", ['gia_theo_gio' => $giaSan - 1000] + $hopLe)
        ->assertUnprocessable()->assertJsonPath('errors.gia_theo_gio.0', 'Giá thuê không thấp hơn giá sàn của loại xe');
    $this->actingAs($owner)->putJson("/api/chu-xe/xe/{$xe->id}/gia", ['phu_thu_ngay_le' => 120] + $hopLe)
        ->assertUnprocessable()->assertJsonPath('errors.phu_thu_ngay_le.0', 'Phụ thu từ 0 đến 100%');
    $this->actingAs($owner)->putJson("/api/chu-xe/xe/{$xe->id}/gia", $hopLe)->assertOk();
});

test('eKYC checks the CCCD number structure against birth date and gender', function () {
    Storage::fake('local');
    $user = NguoiDung::where('email', 'thue2@vds.vn')->firstOrFail();
    $base = [
        'ngay_sinh' => '1999-05-10', 'gioi_tinh' => 'nam', 'so_gplx' => '480000000002',
        'anh_cccd_truoc' => $this->fakeImage('t.png'), 'anh_cccd_sau' => $this->fakeImage('s.png'), 'anh_gplx' => $this->fakeImage('g.png'),
    ];

    $this->actingAs($user)->postJson('/api/ho-so/ekyc', ['so_cccd' => '048101000002'] + $base)
        ->assertUnprocessable()->assertJsonPath('errors.so_cccd.0', 'Số CCCD không khớp với ngày sinh hoặc giới tính đã khai');
    $this->actingAs($user)->postJson('/api/ho-so/ekyc', ['so_cccd' => '003099000002'] + $base)
        ->assertUnprocessable()->assertJsonPath('errors.so_cccd.0', 'Số CCCD không hợp lệ');

    $res = $this->actingAs($user)->postJson('/api/ho-so/ekyc', ['so_cccd' => '048099000002'] + $base)->assertOk();
    expect($res->json('data.ket_qua_kiem_tra.ma_qr'))->toBe('khong_doc_duoc');
    expect($res->json('data.ket_qua_kiem_tra.can_kiem_tra_ky'))->toBeTrue();
});

test('eKYC compares the QR data and encrypts identity numbers at rest', function () {
    Storage::fake('local');
    $user = NguoiDung::where('email', 'thue2@vds.vn')->firstOrFail();
    $payload = [
        'so_cccd' => '048301000002', 'ngay_sinh' => '2001-02-03', 'gioi_tinh' => 'nu', 'so_gplx' => '480000000002',
        'anh_cccd_truoc' => $this->fakeImage('t.png'), 'anh_cccd_sau' => $this->fakeImage('s.png'), 'anh_gplx' => $this->fakeImage('g.png'),
    ];

    $khop = $this->actingAs($user)->postJson('/api/ho-so/ekyc', $payload + ['du_lieu_qr' => '048301000002||Người Thuê Hai|03022001|Nữ|Đà Nẵng|01012022'])->assertOk();
    expect($khop->json('data.ket_qua_kiem_tra.ma_qr'))->toBe('khop');

    $payload['anh_cccd_truoc'] = $this->fakeImage('t2.png');
    $payload['anh_cccd_sau'] = $this->fakeImage('s2.png');
    $payload['anh_gplx'] = $this->fakeImage('g2.png');
    $lech = $this->actingAs($user)->postJson('/api/ho-so/ekyc', $payload + ['du_lieu_qr' => '048301000999||Người Khác|03022001|Nữ|Đà Nẵng|01012022'])->assertOk();
    expect($lech->json('data.ket_qua_kiem_tra.ma_qr'))->toBe('khong_khop');

    $raw = DB::table('ho_so_ekyc')->where('nguoi_dung_id', $user->id)->first();
    expect($raw->so_cccd)->not->toBe('048301000002');
    expect($raw->so_gplx)->not->toBe('480000000002');
});

test('admin can lock and unlock an account but never an admin', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $user = NguoiDung::where('email', 'thue4@vds.vn')->firstOrFail();

    $this->actingAs($admin)->patchJson("/api/admin/nguoi-dung/{$user->id}/trang-thai")->assertOk()->assertJsonPath('data.trang_thai', 'tam_khoa');
    $this->actingAs($admin)->patchJson("/api/admin/nguoi-dung/{$user->id}/trang-thai")->assertOk()->assertJsonPath('data.trang_thai', 'hoat_dong');
    $this->actingAs($admin)->patchJson("/api/admin/nguoi-dung/{$admin->id}/trang-thai")
        ->assertUnprocessable()->assertJsonPath('message', 'Không thể khóa tài khoản Admin');
});

test('admin manages stations with a radius and cannot delete a station that still has vehicles', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();

    $id = $this->actingAs($admin)->postJson('/api/admin/tram', [
        'ten' => 'Trạm thử', 'dia_chi' => 'Đà Nẵng', 'vi_do' => 16.05, 'kinh_do' => 108.2, 'ban_kinh' => 1500,
    ])->assertCreated()->json('data.id');
    $this->actingAs($admin)->putJson("/api/admin/tram/{$id}", [
        'ten' => 'Trạm thử 2', 'dia_chi' => 'Đà Nẵng', 'vi_do' => 16.05, 'kinh_do' => 108.2, 'ban_kinh' => 2000,
    ])->assertOk()->assertJsonPath('data.ban_kinh', 2000);
    $this->actingAs($admin)->deleteJson("/api/admin/tram/{$id}")->assertOk();
    expect(Tram::withTrashed()->find($id)->deleted_at)->not->toBeNull();

    $coXe = Xe::firstOrFail()->tram_id;
    $this->actingAs($admin)->deleteJson("/api/admin/tram/{$coXe}")
        ->assertUnprocessable()->assertJsonPath('message', 'Không thể xóa vì còn xe đang hoạt động');
});

test('admin manages holidays without duplicates', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();

    $id = $this->actingAs($admin)->postJson('/api/admin/ngay-le', ['ngay' => '2027-03-08', 'ten' => 'Ngày thử'])
        ->assertCreated()->assertJsonPath('message', 'Đã thêm ngày lễ')->json('data.id');
    $this->actingAs($admin)->postJson('/api/admin/ngay-le', ['ngay' => '2027-03-08', 'ten' => 'Trùng'])
        ->assertUnprocessable()->assertJsonPath('errors.ngay.0', 'Ngày lễ đã tồn tại');
    $this->actingAs($admin)->deleteJson("/api/admin/ngay-le/{$id}")->assertOk();
    expect(NgayLe::find($id))->toBeNull();
});

test('GPS positions are logged and leaving the station radius raises an alert', function () {
    Event::fake([CanhBaoDieuPhoi::class]);
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $xe = Xe::with('tram')->firstOrFail();
    $tram = $xe->tram;

    $this->actingAs($admin)->patchJson("/api/admin/xe/{$xe->id}/gps", ['vi_do' => $tram->vi_do, 'kinh_do' => $tram->kinh_do])
        ->assertOk()->assertJsonPath('canh_bao', false);
    $xa = (float) $tram->vi_do + ($tram->ban_kinh + 500) / 111320;
    $this->actingAs($admin)->patchJson("/api/admin/xe/{$xe->id}/gps", ['vi_do' => $xa, 'kinh_do' => $tram->kinh_do])
        ->assertOk()->assertJsonPath('canh_bao', true);

    expect(ViTriXe::where('xe_id', $xe->id)->count())->toBe(2);
    Event::assertDispatched(CanhBaoDieuPhoi::class);
});

test('the GPS simulator command logs positions for rented vehicles', function () {
    Event::fake([CanhBaoDieuPhoi::class]);
    $xe = Xe::where('trang_thai', 'dang_thue')->firstOrFail();

    $this->artisan('vds:gia-lap-gps')->assertSuccessful();
    $this->artisan('vds:gia-lap-gps', ['--xe' => $xe->id, '--ra-ngoai' => true])->assertSuccessful();

    expect(ViTriXe::where('xe_id', $xe->id)->count())->toBe(2);
    Event::assertDispatched(CanhBaoDieuPhoi::class);
});

test('replacement vehicle is the same type, free in the slot, nearest station first, same price', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $xe = ruleVehicle();
    Xe::whereKeyNot($xe->id)->where('loai_xe_id', $xe->loai_xe_id)->update(['trang_thai' => 'bao_tri']);
    $cungTram = Xe::whereKeyNot($xe->id)->where('loai_xe_id', $xe->loai_xe_id)->firstOrFail();
    $cungTram->update(['trang_thai' => 'san_sang', 'tram_id' => $xe->tram_id]);
    $don = holdFor($xe, now()->addDays(2), now()->addDays(2)->addHours(4));

    $this->actingAs($admin)->postJson("/api/admin/don-dat-xe/{$don['id']}/xe-thay-the")
        ->assertOk()->assertJsonPath('data.id', $cungTram->id);

    $sau = DonDatXe::findOrFail($don['id']);
    expect($sau->xe_id)->toBe($cungTram->id);
    expect($sau->chi_phi_du_kien)->toBe($don['chi_phi_du_kien']);
});

test('either party can report a dispute, which freezes the deposit and flags the vehicle', function () {
    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addDay(), now()->addDays(2));

    $this->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/tranh-chap", ['ly_do' => 'Xe có vết trầy mới ở cửa trái.'])
        ->assertUnprocessable()->assertJsonPath('message', 'Chỉ báo tranh chấp với đơn đã đặt cọc');

    $this->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();
    $this->actingAs(NguoiDung::findOrFail($xe->chu_xe_id))->postJson("/api/don-dat-xe/{$don['id']}/tranh-chap", ['ly_do' => ''])
        ->assertUnprocessable()->assertJsonPath('errors.ly_do.0', 'Vui lòng nhập lý do tranh chấp');
    $this->actingAs(NguoiDung::findOrFail($xe->chu_xe_id))->postJson("/api/don-dat-xe/{$don['id']}/tranh-chap", ['ly_do' => 'Khách báo xe hỏng, cần xác minh.'])
        ->assertCreated();

    expect($xe->fresh()->trang_thai)->toBe('dang_tranh_chap');
});

test('search filters by brand and hourly price range', function () {
    $xe = ruleVehicle();
    $gia = $xe->bangGia->gia_theo_gio;

    $ids = collect($this->getJson('/api/xe?hang_xe='.urlencode($xe->hang_xe).'&gia_tu='.$gia.'&gia_den='.$gia)->assertOk()->json('data.data'))->pluck('hang_xe')->unique()->values()->all();
    expect($ids)->toBe([$xe->hang_xe]);

    // Mọi xe trả về trong khoảng giá đều đúng giá đó
    $giaTraVe = collect($this->getJson('/api/xe?gia_tu='.$gia.'&gia_den='.$gia)->assertOk()->json('data.data'))
        ->pluck('bang_gia.gia_theo_gio')->map(fn ($g) => (int) $g)->unique()->values()->all();
    expect($giaTraVe)->toBe([(int) $gia]);

    $giaCaoNhat = (int) Xe::where('trang_thai', 'san_sang')->join('bang_gia', 'bang_gia.xe_id', '=', 'xe.id')->max('bang_gia.gia_theo_gio');
    expect($this->getJson('/api/xe?gia_tu='.($giaCaoNhat + 1))->assertOk()->json('data.total'))->toBe(0);
});

test('system settings provide the configured defaults', function () {
    expect(CauHinh::so('ty_le_coc'))->toBe(30.0);
    expect(CauHinh::so('gio_cao_diem_bat_dau'))->toBe(17.0);
    expect(CauHinh::so('gio_cao_diem_ket_thuc'))->toBe(20.0);
});

test('revenue excludes refunded deposits', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $truoc = (int) $this->actingAs($admin)->getJson('/api/admin/giao-dich')->assertOk()->json('tong_doanh_thu');

    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addDays(3), now()->addDays(3)->addHours(4));
    test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();
    test()->actingAs(NguoiDung::findOrFail($xe->chu_xe_id))->postJson("/api/don-dat-xe/{$don['id']}/tu-choi", ['ly_do' => 'Xe cần bảo dưỡng đột xuất'])->assertOk();

    $sau = (int) $this->actingAs($admin)->getJson('/api/admin/giao-dich')->assertOk()->json('tong_doanh_thu');
    expect($sau)->toBe($truoc);
});

test('an eKYC profile that is no longer pending cannot be reviewed again', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $hoSo = \App\Models\HoSoEkyc::where('trang_thai', 'da_duyet')->firstOrFail();

    $this->actingAs($admin)->patchJson("/api/admin/ekyc/{$hoSo->id}", ['chap_nhan' => true])
        ->assertStatus(422)->assertJsonPath('message', 'Hồ sơ không ở trạng thái chờ duyệt');
});

test('dispatch can only move vehicles between available and maintenance', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $xe = Xe::where('trang_thai', 'cho_duyet')->firstOrFail();

    $this->actingAs($admin)->patchJson("/api/admin/xe/{$xe->id}/trang-thai", ['trang_thai' => 'bao_tri'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Không thể chuyển xe từ “Chờ Admin duyệt” sang “Cần bảo trì”');
    expect($xe->fresh()->trang_thai)->toBe('cho_duyet');
});

test('seeded vehicles are placed near their own station, not on a fixed grid', function () {
    $xes = Xe::with('tram')->get();
    expect($xes)->not->toBeEmpty();

    foreach ($xes as $xe) {
        $dLat = deg2rad($xe->vi_do - $xe->tram->vi_do);
        $dLng = deg2rad($xe->kinh_do - $xe->tram->kinh_do);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($xe->tram->vi_do)) * cos(deg2rad($xe->vi_do)) * sin($dLng / 2) ** 2;
        $km = 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));

        expect($km)->toBeLessThan(2.5, "Xe {$xe->bien_so} cách trạm {$xe->tram->ten} {$km} km");
    }
});

test('seeded vehicles use a real model of their own type, with its price and photos', function () {
    $xes = Xe::with(['loaiXe', 'bangGia', 'anhXe'])->get();
    expect($xes)->toHaveCount(24);
    expect($xes->map(fn ($xe) => $xe->hang_xe.' '.$xe->dong_xe)->unique())->toHaveCount(24);

    foreach ($xes as $xe) {
        $mau = collect(\Database\Seeders\XeSeeder::MAU_XE[$xe->loaiXe->ten])
            ->first(fn ($m) => $m['hang_xe'] === $xe->hang_xe && $m['dong_xe'] === $xe->dong_xe);
        expect($mau)->not->toBeNull();
        expect($xe->bangGia->gia_theo_gio)->toBe($mau['gia_gio'])
            ->and($xe->bangGia->gia_theo_ngay)->toBe($mau['gia_ngay'])
            ->and($xe->bangGia->gia_theo_gio)->toBeGreaterThanOrEqual($xe->loaiXe->giaSan());
        expect($xe->anhXe->pluck('vi_tri')->sort()->values()->all())->toBe(['phai', 'sau', 'trai', 'truoc']);
        expect($xe->anhXe->pluck('duong_dan')->unique()->values()->all())->toEqualCanonicalizing($mau['anh']);
    }

    foreach (DonDatXe::with('xe.bangGia')->get() as $don) {
        expect($don->chi_phi_du_kien)->toBe($don->xe->bangGia->gia_theo_ngay)
            ->and($don->tien_coc)->toBe((int) (ceil($don->chi_phi_du_kien * 0.3 / 1000) * 1000));
    }
});

test('owner rejection requires a reason', function () {
    $xe = ruleVehicle();
    $don = holdFor($xe, now()->addDays(3), now()->addDays(3)->addHours(4));
    test()->actingAs(ruleRenter())->postJson("/api/don-dat-xe/{$don['id']}/thanh-toan-local")->assertOk();

    test()->actingAs(NguoiDung::findOrFail($xe->chu_xe_id))->postJson("/api/don-dat-xe/{$don['id']}/tu-choi", ['ly_do' => ' '])
        ->assertStatus(422)->assertJsonPath('message', 'Vui lòng nhập lý do từ chối');
    expect(DonDatXe::find($don['id'])->trang_thai)->toBe('cho_chu_xe_duyet');
});

test('an approved vehicle cannot be approved again', function () {
    $xe = Xe::where('trang_thai', 'san_sang')->firstOrFail();
    $xe->update(['trang_thai' => 'dang_thue']);
    $admin = NguoiDung::whereHas('vaiTro', fn ($q) => $q->where('ten', 'admin'))->firstOrFail();

    test()->actingAs($admin)->postJson("/api/admin/xe/{$xe->id}/duyet", ['chap_nhan' => true])
        ->assertStatus(422)->assertJsonPath('message', 'Xe đã được duyệt trước đó');
    expect($xe->fresh()->trang_thai)->toBe('dang_thue');
});
