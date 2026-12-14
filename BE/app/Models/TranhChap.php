<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranhChap extends Model
{
    protected $table = 'tranh_chap';

    protected $fillable = ['ly_do', 'trang_thai', 'boi_thuong', 'ket_luan', 'thoi_diem_xu_ly', 'don_dat_xe_id', 'nguoi_bao_id', 'nguoi_xu_ly_id'];

    public function donDatXe()
    {
        return $this->belongsTo(DonDatXe::class, 'don_dat_xe_id');
    }

    public function nguoiBao()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_bao_id');
    }

    public function nguoiXuLy()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_xu_ly_id');
    }
}
