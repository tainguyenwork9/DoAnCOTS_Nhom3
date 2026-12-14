<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendMailKichHoatTaiKhoan extends Mailable
{
    use Queueable,SerializesModels;

    public function __construct(public string $ten, public string $url) {}

    public function build()
    {
        return $this->subject('Kích hoạt tài khoản VDS')->view('kich_hoat_tai_khoan');
    }
}
