<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CapNhatHoSoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ten' => 'sometimes|required|string|max:255', 'so_dien_thoai' => 'sometimes|required|string|regex:/^0\d{9}$/|unique:nguoi_dung,so_dien_thoai,'.auth()->id(), 'dia_chi' => 'nullable|string|max:255'];
    }

    public function messages(): array
    {
        return [
            'ten.required' => 'Vui lòng nhập họ và tên',
            'ten.max' => 'Họ và tên không vượt quá 255 ký tự',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại',
            'so_dien_thoai.regex' => 'Số điện thoại gồm 10 số và bắt đầu bằng 0',
            'so_dien_thoai.unique' => 'Số điện thoại này đã được sử dụng',
            'dia_chi.max' => 'Địa chỉ không vượt quá 255 ký tự',
        ];
    }
}
