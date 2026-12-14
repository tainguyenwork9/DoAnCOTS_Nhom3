<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GiuChoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['xe_id' => 'required|integer|exists:xe,id', 'thoi_gian_nhan' => 'required|date|after:now', 'thoi_gian_tra' => 'required|date|after:thoi_gian_nhan'];
    }

    public function messages(): array
    {
        return [
            'xe_id.required' => 'Vui lòng chọn phương tiện',
            'xe_id.exists' => 'Phương tiện không tồn tại',
            'thoi_gian_nhan.required' => 'Vui lòng chọn thời gian nhận xe',
            'thoi_gian_nhan.date' => 'Thời gian nhận xe không đúng định dạng',
            'thoi_gian_nhan.after' => 'Thời gian nhận xe phải sau thời điểm hiện tại',
            'thoi_gian_tra.required' => 'Vui lòng chọn thời gian trả xe',
            'thoi_gian_tra.date' => 'Thời gian trả xe không đúng định dạng',
            'thoi_gian_tra.after' => 'Thời gian trả xe phải sau thời gian nhận xe',
        ];
    }
}
