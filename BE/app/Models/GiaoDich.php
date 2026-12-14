<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiaoDich extends Model
{
    protected $table = 'giao_dich';

    protected $fillable = [
        'ma_giao_dich',
        'loai',
        'cong_thanh_toan',
        'so_tien',
        'trang_thai',
        'thoi_diem_thanh_toan',
        'don_dat_xe_id',
    ];

    public function donDatXe()
    {
        return $this->belongsTo(DonDatXe::class, 'don_dat_xe_id');
    }
}
