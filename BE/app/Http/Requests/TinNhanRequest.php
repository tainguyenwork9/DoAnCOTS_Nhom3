<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TinNhanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('don_dat_xe_id') && $this->route('id')) {
            $this->merge(['don_dat_xe_id' => $this->route('id')]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['noi_dung' => 'nullable|string|max:5000', 'anh' => 'nullable|image|max:5120', 'don_dat_xe_id' => 'required|exists:don_dat_xe,id'];
    }

    public function messages(): array
    {
        return [
            'noi_dung.max' => 'Nội dung tin nhắn không vượt quá 5000 ký tự',
            'don_dat_xe_id.required' => 'Thiếu mã đơn đặt xe',
            'don_dat_xe_id.exists' => 'Đơn đặt xe không tồn tại',
            'anh.image' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
            'anh.max' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
        ];
    }
}
