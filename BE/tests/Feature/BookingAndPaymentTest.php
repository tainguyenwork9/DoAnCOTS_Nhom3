<?php

use App\Models\DonDatXe;
use App\Models\NguoiDung;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function bookingPayloadFor(int $vehicleId, string $start = '+2 days', string $end = '+3 days'): array
{
    return [
        'xe_id' => $vehicleId,
        'thoi_gian_nhan' => now()->parse($start)->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => now()->parse($end)->format('Y-m-d H:i:s'),
    ];
}

test('renter can hold an available vehicle and cannot overlap an active booking', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();

    $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id))
        ->assertCreated()
        ->assertJsonPath('status', 1);

    $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id, '+2 days 2 hours', '+3 days 2 hours'))
        ->assertStatus(409)
        ->assertJsonPath('message', 'Xe đã có người đặt trong khung giờ này');
});

test('local payment marks the booking as awaiting owner approval', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $bookingResponse = $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id))->assertCreated();
    $bookingId = $bookingResponse->json('data.id');

    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$bookingId}/thanh-toan-local")
        ->assertOk()
        ->assertJsonPath('data.trang_thai', 'cho_chu_xe_duyet');
});

test('payment after the hold expired is rejected and the hold is cancelled', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $bookingId = $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id))->assertCreated()->json('data.id');
    \App\Models\DonDatXe::whereKey($bookingId)->update(['han_giu_cho' => now()->subMinute()]);

    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$bookingId}/thanh-toan-local")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Hết thời gian giữ chỗ');

    $booking = \App\Models\DonDatXe::find($bookingId);
    expect($booking->trang_thai)->toBe('da_huy')
        ->and($booking->ly_do_huy)->toBe('Hết thời gian giữ chỗ')
        ->and(\App\Models\GiaoDich::where('don_dat_xe_id', $bookingId)->where('loai', 'dat_coc')->exists())->toBeFalse();
});

test('owner can approve a deposit-paid booking', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $booking = $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id))->assertCreated()->json('data.id');
    $this->actingAs($renter)->postJson("/api/don-dat-xe/{$booking}/thanh-toan-local")->assertOk();

    $owner = NguoiDung::findOrFail($vehicle->chu_xe_id);
    $this->actingAs($owner)->postJson("/api/don-dat-xe/{$booking}/duyet")
        ->assertOk()
        ->assertJsonPath('data.trang_thai', 'da_duyet');
});

test('expired hold is released before a new booking attempt', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $response = $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id))->assertCreated();
    $bookingId = $response->json('data.id');
    DonDatXe::whereKey($bookingId)->update(['han_giu_cho' => now()->subMinute()]);

    $this->actingAs($renter)->postJson('/api/dat-xe', bookingPayloadFor($vehicle->id, '+4 days', '+5 days'))
        ->assertCreated();
    expect(DonDatXe::findOrFail($bookingId)->trang_thai)->toBe('da_huy');
});
