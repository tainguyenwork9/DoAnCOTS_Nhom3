<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BanGiao extends Model
{
    protected $table = 'ban_giao';

    protected $fillable = ['loai', 'so_km', 'muc_nhien_lieu', 'phu_phi', 'ghi_chu', 'thoi_diem_xac_nhan', 'don_dat_xe_id'];

    public function donDatXe()
    {
        return $this->belongsTo(DonDatXe::class, 'don_dat_xe_id');
    }

    public function anhBanGiao()
    {
        return $this->hasMany(AnhBanGiao::class, 'ban_giao_id');
    }
}
