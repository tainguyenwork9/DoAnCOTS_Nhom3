<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TinNhan extends Model
{
    protected $table = 'tin_nhan';

    protected $fillable = ['noi_dung', 'duong_dan_anh', 'thoi_diem_doc', 'don_dat_xe_id', 'nguoi_gui_id'];

    public function donDatXe()
    {
        return $this->belongsTo(DonDatXe::class, 'don_dat_xe_id');
    }

    public function nguoiGui()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_gui_id');
    }
}
