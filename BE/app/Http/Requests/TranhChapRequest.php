<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TranhChapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ly_do' => 'required|string|min:10|max:5000'];
    }

    public function messages(): array
    {
        return ['ly_do.required' => 'Vui lòng nhập lý do tranh chấp', 'ly_do.min' => 'Lý do tranh chấp tối thiểu 10 ký tự'];
    }
}
