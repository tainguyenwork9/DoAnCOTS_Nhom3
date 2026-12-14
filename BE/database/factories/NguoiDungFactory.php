<?php

namespace Database\Factories;

use App\Enums\TenVaiTro;
use App\Enums\TrangThaiEkyc;
use App\Enums\TrangThaiTaiKhoan;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<NguoiDung> */
class NguoiDungFactory extends Factory
{
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ten' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'so_dien_thoai' => fake()->unique()->numerify('09########'),
            'password' => static::$password ??= Hash::make('password'),
            'dia_chi' => fake()->address(),
            'trang_thai' => TrangThaiTaiKhoan::HoatDong,
            'trang_thai_ekyc' => TrangThaiEkyc::DaXacThuc,
            'email_verified_at' => now(),
            'vai_tro_id' => fn () => VaiTro::firstOrCreate(['ten' => TenVaiTro::NguoiThue->value])->id,
        ];
    }

    public function vaiTro(TenVaiTro $role): static
    {
        return $this->state(fn () => ['vai_tro_id' => VaiTro::firstOrCreate(['ten' => $role->value])->id]);
    }

    public function chuXe(): static
    {
        return $this->vaiTro(TenVaiTro::ChuXe);
    }

    public function quanTri(): static
    {
        return $this->vaiTro(TenVaiTro::QuanTri);
    }
}
