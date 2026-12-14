<?php

use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('login requires account and password and returns the Vietnamese validation messages', function () {
    $this->postJson('/api/dang-nhap', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['tai_khoan', 'mat_khau']);

    $this->postJson('/api/dang-nhap', ['tai_khoan' => 'x@example.test', 'mat_khau' => 'secret'])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Email hoặc Password không đúng');
});

test('a locked user cannot sign in', function () {
    $this->postJson('/api/dang-nhap', [
        'tai_khoan' => 'thue5@vds.vn',
        'mat_khau' => 'password',
    ])->assertForbidden()
        ->assertJsonPath('message', 'Tài khoản của bạn chưa được kích hoạt hoặc đang bị tạm khóa');
});

test('a renter can upload eKYC documents privately', function () {
    Storage::fake('local');
    $user = NguoiDung::where('email', 'thue3@vds.vn')->firstOrFail();

    $response = $this->actingAs($user)->postJson('/api/ho-so/ekyc', [
        'so_cccd' => '048099000123',
        'ngay_sinh' => '1999-05-10',
        'gioi_tinh' => 'nam',
        'so_gplx' => '480000123456',
        'du_lieu_qr' => '048099000123||Người Thuê Ba|10051999|Nam|Đà Nẵng|01012022',
        'anh_cccd_truoc' => $this->fakeImage('front.png'),
        'anh_cccd_sau' => $this->fakeImage('back.png'),
        'anh_gplx' => $this->fakeImage('license.png'),
    ]);

    $response->assertOk()->assertJsonPath('status', 1);
    expect(Storage::disk('local')->allFiles('ekyc'))->not->toBeEmpty();
});

test('registered user credentials are hashed', function () {
    $response = $this->postJson('/api/dang-ky', [
        'ten' => 'Người dùng thử',
        'email' => 'new-renter@example.test',
        'so_dien_thoai' => '0912345678',
        'mat_khau' => 'VeryStrong123!',
        'mat_khau_confirmation' => 'VeryStrong123!',
        'vai_tro' => 'nguoi_thue',
    ]);

    $response->assertCreated();
    $user = NguoiDung::where('email', 'new-renter@example.test')->firstOrFail();
    expect(Hash::check('VeryStrong123!', $user->password))->toBeTrue();
});
