<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Xe extends Model
{
    use SoftDeletes;

    protected $table = 'xe';

    protected $fillable = ['bien_so', 'hang_xe', 'dong_xe', 'nam_san_xuat', 'mo_ta', 'anh_dang_ky', 'trang_thai', 'vi_do', 'kinh_do', 'chu_xe_id', 'loai_xe_id', 'tram_id'];

    public function chuXe()
    {
        return $this->belongsTo(NguoiDung::class, 'chu_xe_id');
    }

    public function loaiXe()
    {
        return $this->belongsTo(LoaiXe::class, 'loai_xe_id');
    }

    public function tram()
    {
        return $this->belongsTo(Tram::class, 'tram_id');
    }

    public function anhXe()
    {
        return $this->hasMany(AnhXe::class, 'xe_id');
    }

    public function bangGia()
    {
        return $this->hasOne(BangGia::class, 'xe_id');
    }

    /**
     * Ghi một điểm vị trí (GPS giả lập), cập nhật vị trí hiện tại của xe và
     * trả về khoảng cách tới trạm cùng cờ cảnh báo khi xe ra khỏi bán kính trạm.
     */
    public function ghiViTri(float $viDo, float $kinhDo): array
    {
        $this->update(['vi_do' => $viDo, 'kinh_do' => $kinhDo]);
        $this->viTriXe()->create(['vi_do' => $viDo, 'kinh_do' => $kinhDo, 'thoi_diem' => now()]);

        $tram = $this->tram;
        if (! $tram) {
            return ['khoang_cach' => null, 'canh_bao' => false];
        }
        $khoangCach = (int) round(self::khoangCachMet($viDo, $kinhDo, (float) $tram->vi_do, (float) $tram->kinh_do));

        return ['khoang_cach' => $khoangCach, 'canh_bao' => $khoangCach > (int) $tram->ban_kinh];
    }

    public static function khoangCachMet(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    public function viTriXe()
    {
        return $this->hasMany(ViTriXe::class, 'xe_id');
    }

    public function donDatXe()
    {
        return $this->hasMany(DonDatXe::class, 'xe_id');
    }
}
