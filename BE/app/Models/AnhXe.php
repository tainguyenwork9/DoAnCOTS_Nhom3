<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnhXe extends Model
{
    protected $table = 'anh_xe';

    protected $fillable = ['duong_dan', 'vi_tri', 'xe_id'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return str_starts_with((string) $this->duong_dan, 'http')
            ? $this->duong_dan
            : asset('storage/'.$this->duong_dan);
    }

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }
}
