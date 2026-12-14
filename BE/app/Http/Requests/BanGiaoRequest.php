<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BanGiaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['so_km' => 'required|integer|min:0', 'muc_nhien_lieu' => 'required|integer|between:0,100', 'phu_phi' => 'nullable|integer|min:0', 'ghi_chu' => 'nullable|string', 'anh' => 'required|array|size:4', 'anh.*' => 'image|max:5120'];
    }

    public function messages(): array
    {
        return ['anh.required' => 'Vui lòng tải đủ 4 ảnh các góc xe', 'anh.size' => 'Vui lòng tải đủ 4 ảnh các góc xe', 'muc_nhien_lieu.required' => 'Vui lòng nhập mức nhiên liệu (%)', 'muc_nhien_lieu.between' => 'Mức nhiên liệu từ 0 đến 100%', 'anh.*.image' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB', 'anh.*.max' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB'];
    }
}
