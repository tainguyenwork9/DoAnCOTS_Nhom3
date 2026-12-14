<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DangKyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ten' => 'required|string|max:255', 'email' => 'required|email|max:100|unique:nguoi_dung,email', 'so_dien_thoai' => 'required|string|regex:/^0\d{9}$/|unique:nguoi_dung,so_dien_thoai', 'mat_khau' => 'required|string|min:8|confirmed', 'vai_tro' => 'required|in:chu_xe,nguoi_thue'];
    }

    public function messages(): array
    {
        return [
            'ten.required' => 'Vui lòng nhập họ tên',
            'email.email' => 'Email không đúng định dạng',
            'email.unique' => 'Email đã được sử dụng',
            'so_dien_thoai.regex' => 'Số điện thoại gồm 10 số và bắt đầu bằng 0',
            'so_dien_thoai.unique' => 'Số điện thoại đã được sử dụng',
            'mat_khau.min' => 'Mật khẩu phải có ít nhất 8 ký tự',
            'mat_khau.confirmed' => 'Mật khẩu nhập lại không khớp',
        ];
    }
}
