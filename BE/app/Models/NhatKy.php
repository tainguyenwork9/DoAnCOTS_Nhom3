<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKy extends Model
{
    protected $table = 'nhat_ky';

    protected $fillable = [
        'hanh_dong',
        'ten_bang',
        'ban_ghi_id',
        'gia_tri_cu',
        'gia_tri_moi',
        'nguoi_dung_id',
    ];

    protected function casts(): array
    {
        return [
            'gia_tri_cu' => 'array',
            'gia_tri_moi' => 'array',
        ];
    }

    public function nguoiDung()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }
}
