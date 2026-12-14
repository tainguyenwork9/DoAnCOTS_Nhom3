<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViTriXe extends Model
{
    protected $table = 'vi_tri_xe';

    protected $fillable = ['vi_do', 'kinh_do', 'thoi_diem', 'xe_id'];

    protected function casts(): array
    {
        return ['thoi_diem' => 'datetime'];
    }

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }
}
