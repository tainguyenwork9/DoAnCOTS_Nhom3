<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ten' => 'required|string|max:255', 'dia_chi' => 'required|string|max:255', 'vi_do' => 'required|numeric|between:-90,90', 'kinh_do' => 'required|numeric|between:-180,180', 'ban_kinh' => 'required|integer|min:100|max:50000'];
    }

    public function messages(): array
    {
        return ['ban_kinh.min' => 'Bán kính từ 100 đến 50000 mét', 'ban_kinh.max' => 'Bán kính từ 100 đến 50000 mét'];
    }
}
