<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonDatXe extends Model
{
    protected $table = 'don_dat_xe';

    protected $fillable = ['ma_don', 'thoi_gian_nhan', 'thoi_gian_tra', 'trang_thai', 'han_giu_cho', 'chi_phi_du_kien', 'tien_coc', 'chi_phi_cuoi', 'ly_do_huy', 'nguoi_thue_id', 'xe_id'];

    public function nguoiThue()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_thue_id');
    }

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }

    public function giaoDich()
    {
        return $this->hasMany(GiaoDich::class, 'don_dat_xe_id');
    }

    public function banGiao()
    {
        return $this->hasMany(BanGiao::class, 'don_dat_xe_id');
    }

    public function tinNhan()
    {
        return $this->hasMany(TinNhan::class, 'don_dat_xe_id');
    }

    public function tranhChap()
    {
        return $this->hasMany(TranhChap::class, 'don_dat_xe_id');
    }
}
