<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VaiTro extends Model
{
    protected $table = 'vai_tro';

    protected $fillable = ['ten'];

    public function nguoiDungs()
    {
        return $this->hasMany(NguoiDung::class, 'vai_tro_id');
    }
}
