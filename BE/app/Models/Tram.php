<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tram extends Model
{
    use SoftDeletes;

    protected $table = 'tram';

    protected $fillable = ['ten', 'dia_chi', 'vi_do', 'kinh_do', 'ban_kinh'];

    public function xe()
    {
        return $this->hasMany(Xe::class, 'tram_id');
    }
}
