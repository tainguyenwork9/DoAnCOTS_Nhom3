<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhanXuTranhChapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['boi_thuong' => 'required|integer|min:0', 'ket_luan' => 'required|string|min:5|max:5000'];
    }

    public function messages(): array
    {
        return [
            'boi_thuong.required' => 'Vui lòng nhập số tiền bồi thường',
            'boi_thuong.integer' => 'Số tiền bồi thường phải là số nguyên',
            'boi_thuong.min' => 'Số tiền bồi thường không được âm',
            'ket_luan.required' => 'Vui lòng nhập kết luận phân xử',
            'ket_luan.min' => 'Kết luận phân xử phải có ít nhất 5 ký tự',
            'ket_luan.max' => 'Kết luận phân xử không vượt quá 5000 ký tự',
        ];
    }
}
