<?php

use App\Models\LoaiXe;
use App\Models\NguoiDung;
use App\Models\Tram;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('owner registration normalizes vehicle plate and accepts images', function () {
    $owner = NguoiDung::where('email', 'chuxe1@vds.vn')->firstOrFail();
    $type = LoaiXe::firstOrFail();
    $station = Tram::firstOrFail();

    $this->actingAs($owner)->postJson('/api/chu-xe/xe', [
        'bien_so' => '43a-123.45',
        'hang_xe' => 'Toyota',
        'dong_xe' => 'Vios',
        'nam_san_xuat' => 2022,
        'loai_xe_id' => $type->id,
        'tram_id' => $station->id,
        'anh_dang_ky' => $this->fakeImage('registration.png'),
        'anh' => $this->fourImages(),
    ])->assertCreated();

    expect(Xe::where('bien_so', '43A-123.45')->exists())->toBeTrue();
});

test('vehicle quote returns cost for valid time range', function () {
    $vehicle = Xe::with('bangGia')->firstOrFail();

    $this->getJson('/api/xe/'.$vehicle->id.'/bao-gia?thoi_gian_nhan=2026-12-20T09:00:00&thoi_gian_tra=2026-12-21T09:00:00')
        ->assertOk()
        ->assertJsonPath('status', 1)
        ->assertJsonStructure(['data' => ['so_gio', 'chi_phi_du_kien', 'tien_coc']]);
});

test('admin cannot create a vehicle type with an invalid floor multiplier', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();

    $this->actingAs($admin)->postJson('/api/admin/loai-xe', [
        'ten' => 'Loại sai',
        'he_so_gia_san' => 12,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('he_so_gia_san');
});

test('admin vehicle listing is available', function () {
    $admin = NguoiDung::where('email', 'admin@vds.vn')->firstOrFail();

    $this->actingAs($admin)->getJson('/api/admin/xe')->assertOk()->assertJsonPath('status', 1);
});
