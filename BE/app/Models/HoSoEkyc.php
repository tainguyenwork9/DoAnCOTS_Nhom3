<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoSoEkyc extends Model
{
    protected $table = 'ho_so_ekyc';

    protected $fillable = ['so_cccd', 'ngay_sinh', 'gioi_tinh', 'anh_cccd_truoc', 'anh_cccd_sau', 'so_gplx', 'ngay_het_han_gplx', 'anh_gplx', 'du_lieu_qr', 'ket_qua_kiem_tra', 'trang_thai', 'ly_do_tu_choi', 'nguoi_duyet_id', 'nguoi_dung_id'];

    protected $hidden = ['du_lieu_qr'];

    protected function casts(): array
    {
        return [
            'so_cccd' => 'encrypted',
            'so_gplx' => 'encrypted',
            'du_lieu_qr' => 'encrypted',
            'ket_qua_kiem_tra' => 'array',
            'ngay_sinh' => 'date:Y-m-d',
            'ngay_het_han_gplx' => 'date:Y-m-d',
        ];
    }

    public function nguoiDung()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function nguoiDuyet()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_duyet_id');
    }
}
