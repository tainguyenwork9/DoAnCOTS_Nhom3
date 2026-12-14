<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class NguoiDung extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $table = 'nguoi_dung';

    protected $fillable = ['ten', 'email', 'so_dien_thoai', 'password', 'dia_chi', 'ngon_ngu', 'trang_thai', 'trang_thai_ekyc', 'email_verified_at', 'vai_tro_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function vaiTro()
    {
        return $this->belongsTo(VaiTro::class, 'vai_tro_id');
    }

    public function xe()
    {
        return $this->hasMany(Xe::class, 'chu_xe_id');
    }

    public function donDatXe()
    {
        return $this->hasMany(DonDatXe::class, 'nguoi_thue_id');
    }

    public function hoSoEkyc()
    {
        return $this->hasOne(HoSoEkyc::class, 'nguoi_dung_id');
    }
}
