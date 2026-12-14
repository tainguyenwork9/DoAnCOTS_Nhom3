<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CauHinh extends Model
{
    protected $table = 'cau_hinh';

    protected $fillable = ['khoa', 'gia_tri', 'mo_ta'];

    private const MAC_DINH = [
        'ty_le_coc' => 30,
        'hoan_coc_tren_24h' => 100,
        'hoan_coc_2_24h' => 50,
        'hoan_coc_duoi_2h' => 0,
        'gio_cao_diem_bat_dau' => 17,
        'gio_cao_diem_ket_thuc' => 20,
        'thoi_gian_giu_cho' => 10,
        'ban_kinh_tim_kiem' => 5,
    ];

    public static function so(string $khoa): float
    {
        $giaTri = static::where('khoa', $khoa)->value('gia_tri');

        return (float) ($giaTri ?? self::MAC_DINH[$khoa] ?? 0);
    }
}
