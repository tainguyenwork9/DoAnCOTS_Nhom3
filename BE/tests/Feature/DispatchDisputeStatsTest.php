<?php

use App\Models\DonDatXe;
use App\Models\NguoiDung;
use App\Models\NhatKy;
use App\Models\TranhChap;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function makeActiveHoldForDispatch(): array
{
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $bookingId = test()->actingAs($renter)->postJson('/api/dat-xe', [
        'xe_id' => $vehicle->id,
        'thoi_gian_nhan' => now()->addDay()->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => now()->addDays(2)->format('Y-m-d H:i:s'),
    ])->assertCreated()->json('data.id');

    return [$admin, $renter, $vehicle, DonDatXe::findOrFail($bookingId)];
}

test('admin can change vehicle status and release an active hold', function () {
    [$admin, , $vehicle, $booking] = makeActiveHoldForDispatch();

    $this->actingAs($admin)->patchJson("/api/admin/xe/{$vehicle->id}/trang-thai", ['trang_thai' => 'bao_tri'])
        ->assertOk();
    $this->actingAs($admin)->postJson("/api/admin/don-dat-xe/{$booking->id}/giai-phong")
        ->assertOk();

    expect($booking->fresh()->trang_thai)->toBe('da_huy');
});

test('admin sees a clear error when no replacement vehicle exists', function () {
    [$admin, , $vehicle, $booking] = makeActiveHoldForDispatch();
    Xe::where('loai_xe_id', $vehicle->loai_xe_id)
        ->whereKeyNot($vehicle->id)
        ->update(['trang_thai' => 'bao_tri']);

    $this->actingAs($admin)->postJson("/api/admin/don-dat-xe/{$booking->id}/xe-thay-the")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Không có xe phù hợp');
});

test('admin can review dispute evidence, resolve it, and read statistics', function () {
    [$admin, $renter, $vehicle, $booking] = makeActiveHoldForDispatch();
    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking->id}/thanh-toan-local")->assertOk();
    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking->id}/tranh-chap", [
        'ly_do' => 'Phương tiện có dấu hiệu hư hỏng cần kiểm tra.',
    ])->assertCreated();
    $dispute = TranhChap::where('don_dat_xe_id', $booking->id)->firstOrFail();
    NhatKy::create([
        'hanh_dong' => 'kiem_tra_bang_chung',
        'ten_bang' => 'don_dat_xe',
        'ban_ghi_id' => $booking->id,
        'nguoi_dung_id' => $admin->id,
    ]);

    $this->actingAs($admin)->getJson("/api/admin/tranh-chap/{$dispute->id}")
        ->assertOk()
        ->assertJsonStructure(['bang_giao', 'tin_nhan', 'nhat_ky']);
    $this->actingAs($admin)->postJson("/api/admin/tranh-chap/{$dispute->id}/phan-xu", [
        'boi_thuong' => 1000,
        'ket_luan' => 'Bồi thường theo kết quả xác minh.',
    ])->assertOk();
    $this->actingAs($admin)->getJson('/api/admin/thong-ke')->assertOk();
});

test('GPS updates outside the operational area are accepted for dispatch review', function () {
    Event::fake();
    [$admin, , $vehicle] = makeActiveHoldForDispatch();

    $this->actingAs($admin)->patchJson("/api/admin/xe/{$vehicle->id}/gps", [
        'vi_do' => 20.5,
        'kinh_do' => 107,
    ])->assertOk()->assertJsonPath('canh_bao', true);
});

test('admin can only confirm pending refund transactions', function () {
    $admin = \App\Models\NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();
    $deposit = \App\Models\GiaoDich::where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')
        ->whereDoesntHave('donDatXe.tranhChap', fn ($q) => $q->where('trang_thai', 'dang_mo'))->firstOrFail();
    $paidAt = (string) $deposit->thoi_diem_thanh_toan;

    $this->actingAs($admin)->postJson("/api/admin/giao-dich/{$deposit->id}/hoan-coc")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Giao dịch không ở trạng thái chờ hoàn cọc');
    expect((string) $deposit->fresh()->thoi_diem_thanh_toan)->toBe($paidAt);

    $refund = \App\Models\GiaoDich::create([
        'ma_giao_dich' => 'RF-TEST-'.uniqid(),
        'loai' => 'hoan_coc_du',
        'cong_thanh_toan' => 'sepay',
        'so_tien' => 50000,
        'trang_thai' => 'cho_duyet',
        'don_dat_xe_id' => $deposit->don_dat_xe_id,
    ]);
    $this->actingAs($admin)->postJson("/api/admin/giao-dich/{$refund->id}/hoan-coc")->assertOk();
    expect($refund->fresh()->trang_thai)->toBe('thanh_cong');
});
