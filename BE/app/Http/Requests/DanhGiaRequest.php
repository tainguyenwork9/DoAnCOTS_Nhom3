<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DanhGiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['so_sao' => 'required|integer|between:1,5', 'nhan_xet' => 'nullable|string|max:2000'];
    }

    public function messages(): array
    {
        return [
            'so_sao.required' => 'Vui lòng chọn số sao',
            'so_sao.integer' => 'Số sao đánh giá không hợp lệ',
            'so_sao.between' => 'Số sao đánh giá phải từ 1 đến 5',
            'nhan_xet.max' => 'Nhận xét không vượt quá 2000 ký tự',
        ];
    }
}
