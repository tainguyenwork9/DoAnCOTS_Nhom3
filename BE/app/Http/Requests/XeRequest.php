<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('bien_so')) {
            $this->merge(['bien_so' => strtoupper(trim((string) $this->input('bien_so')))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $xeId = $this->route('id');
        $anhDangKyRules = $this->isMethod('post') ? ['required'] : ['nullable'];
        $anhDangKyRules[] = 'image';
        $anhDangKyRules[] = 'max:5120';

        return [
            'bien_so' => [
                'required',
                'regex:/^\d{2}[A-Z][A-Z0-9]?-[0-9]{3}\.\d{2}$/',
                'unique:xe,bien_so,'.$xeId,
            ],
            'hang_xe' => 'required|string|max:100',
            'dong_xe' => 'required|string|max:100',
            'nam_san_xuat' => 'required|integer|min:1980|max:'.(date('Y') + 1),
            'mo_ta' => 'nullable|string',
            'loai_xe_id' => 'required|exists:loai_xe,id',
            'tram_id' => 'required|exists:tram,id',
            'anh_dang_ky' => $anhDangKyRules,
            'anh' => $this->isMethod('post') ? 'required|array|size:4' : 'sometimes|array|size:4',
            'anh.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'bien_so.regex' => 'Biển số không đúng định dạng, ví dụ 43A-123.45',
            'bien_so.unique' => 'Biển số đã được đăng ký',
            'anh.required' => 'Vui lòng tải đủ 4 ảnh các góc xe',
            'anh.size' => 'Vui lòng tải đủ 4 ảnh các góc xe',
            'anh_dang_ky.image' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
            'anh_dang_ky.max' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
            'anh.*.image' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
            'anh.*.mimes' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
            'anh.*.max' => 'Ảnh không đúng định dạng hoặc vượt quá 5MB',
        ];
    }
}
