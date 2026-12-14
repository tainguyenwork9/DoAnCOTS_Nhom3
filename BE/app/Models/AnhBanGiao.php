<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnhBanGiao extends Model
{
    protected $table = 'anh_ban_giao';

    protected $fillable = ['duong_dan', 'vi_tri', 'ban_giao_id'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return str_starts_with((string) $this->duong_dan, 'http')
            ? $this->duong_dan
            : asset('storage/'.$this->duong_dan);
    }

    public function banGiao()
    {
        return $this->belongsTo(BanGiao::class, 'ban_giao_id');
    }
}
