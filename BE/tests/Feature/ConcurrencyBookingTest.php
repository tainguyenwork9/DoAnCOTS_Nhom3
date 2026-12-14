<?php

use App\Models\NguoiDung;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('serialized bookings prevent a second overlapping hold on the same vehicle', function () {
    $renter = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();
    $vehicle = Xe::where('trang_thai', 'san_sang')->whereHas('bangGia')->firstOrFail();
    $payload = [
        'xe_id' => $vehicle->id,
        'thoi_gian_nhan' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'thoi_gian_tra' => now()->addDays(3)->format('Y-m-d H:i:s'),
    ];

    $this->actingAs($renter)->postJson('/api/dat-xe', $payload)->assertCreated();
    $this->actingAs($renter)->postJson('/api/dat-xe', $payload)
        ->assertStatus(409)
        ->assertJsonPath('message', 'Xe đã có người đặt trong khung giờ này');
});
