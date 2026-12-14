<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DangNhapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['tai_khoan' => ['required', 'string'], 'mat_khau' => ['required', 'string']];
    }

    public function messages(): array
    {
        return ['tai_khoan.required' => 'Vui lòng nhập Email/Số điện thoại', 'mat_khau.required' => 'Vui lòng nhập mật khẩu'];
    }
}
