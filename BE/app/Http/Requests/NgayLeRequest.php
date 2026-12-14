<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NgayLeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ngay' => 'required|date|unique:ngay_le,ngay', 'ten' => 'required|string|max:255'];
    }

    public function messages(): array
    {
        return ['ngay.unique' => 'Ngày lễ đã tồn tại'];
    }
}
