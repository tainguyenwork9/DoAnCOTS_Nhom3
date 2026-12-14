<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhGia extends Model
{
    protected $table = 'danh_gia';

    protected $fillable = ['so_sao', 'nhan_xet', 'don_dat_xe_id', 'nguoi_thue_id'];

    public function donDatXe()
    {
        return $this->belongsTo(DonDatXe::class, 'don_dat_xe_id');
    }

    public function nguoiThue()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_thue_id');
    }
}
