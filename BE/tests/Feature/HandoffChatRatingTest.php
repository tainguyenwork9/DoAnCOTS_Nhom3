<?php

use App\Models\NguoiDung;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function makeDepositPaidBookingForHandoff(): array
{
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $booking = test()->actingAs($renter)->postJson('/api/dat-xe', [
        'xe_id' => $vehicle->id,
        'thoi_gian_nhan' => now()->addDay()->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => now()->addDays(2)->format('Y-m-d H:i:s'),
    ])->assertCreated()->json('data.id');
    test()->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/thanh-toan-local")->assertOk();
    $owner = NguoiDung::findOrFail($vehicle->chu_xe_id);
    test()->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/duyet")->assertOk();

    return [$booking, $renter, $owner];
}

test('handoff records images and rejects a return odometer lower than check-in', function () {
    Storage::fake('public');
    [$booking, $renter, $owner] = makeDepositPaidBookingForHandoff();

    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/ban-giao", [
        'so_km' => 12000,
        'muc_nhien_lieu' => 80,
        'anh' => $this->fourImages(),
    ])->assertCreated();

    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/xac-nhan-nhan-xe")->assertOk();
    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/nhan-lai", [
        'so_km' => 11999,
        'muc_nhien_lieu' => 70,
        'anh' => $this->fourImages(),
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Số km lúc nhận lại không được nhỏ hơn lúc giao');

    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/nhan-lai", [
        'so_km' => 12010,
        'muc_nhien_lieu' => 70,
        'anh' => $this->fourImages(),
    ])->assertOk()->assertJsonPath('status', 1);
});

test('booking participant can send chat message and rate completed trip', function () {
    [$booking, $renter, $owner] = makeDepositPaidBookingForHandoff();
    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/tin-nhan", [
        'don_dat_xe_id' => $booking,
        'noi_dung' => 'Tôi đã nhận được thông tin xe.',
    ])->assertCreated();

    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/ban-giao", [
        'so_km' => 12000,
        'muc_nhien_lieu' => 80,
        'anh' => $this->fourImages(),
    ])->assertCreated();
    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/xac-nhan-nhan-xe")->assertOk();
    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/nhan-lai", [
        'so_km' => 12100,
        'muc_nhien_lieu' => 70,
        'anh' => $this->fourImages(),
    ])->assertOk();

    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/danh-gia", [
        'so_sao' => 5,
        'nhan_xet' => 'Chuyến đi tốt.',
    ])->assertCreated();
});
