<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoaiXe extends Model
{
    use SoftDeletes;

    protected $table = 'loai_xe';

    protected $fillable = ['ten', 'he_so_gia_san', 'gia_nen'];

    public function giaSan(): int
    {
        return (int) ceil($this->gia_nen * $this->he_so_gia_san);
    }

    public function xe()
    {
        return $this->hasMany(Xe::class, 'loai_xe_id');
    }
}
