<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NgayLe extends Model
{
    protected $table = 'ngay_le';

    protected $fillable = ['ngay', 'ten'];

    protected function casts(): array
    {
        return ['ngay' => 'date:Y-m-d'];
    }
}
