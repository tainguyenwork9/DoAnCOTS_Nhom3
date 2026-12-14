<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoaiXeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ten' => 'required|string|max:100|unique:loai_xe,ten,'.$this->route('loai_xe'), 'he_so_gia_san' => 'required|numeric|min:0.1|max:10', 'gia_nen' => 'required|integer|min:0'];
    }

    public function messages(): array
    {
        return ['ten.unique' => 'Danh mục đã tồn tại', 'he_so_gia_san.min' => 'Hệ số giá sàn từ 0.1 đến 10', 'he_so_gia_san.max' => 'Hệ số giá sàn từ 0.1 đến 10'];
    }
}
