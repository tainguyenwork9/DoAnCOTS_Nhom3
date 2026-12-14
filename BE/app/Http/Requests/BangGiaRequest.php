<?php

namespace App\Http\Requests;

use App\Models\Xe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BangGiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['gia_theo_gio' => 'required|integer|min:0', 'gia_theo_ngay' => 'required|integer|min:0', 'phu_thu_gio_cao_diem' => 'required|numeric|between:0,100', 'phu_thu_cuoi_tuan' => 'required|numeric|between:0,100', 'phu_thu_ngay_le' => 'required|numeric|between:0,100', 'phi_tre_moi_gio' => 'required|integer|min:0'];
    }

    public function messages(): array
    {
        $phuThu = 'Phụ thu từ 0 đến 100%';

        return ['gia_theo_gio.required' => 'Vui lòng nhập đủ các mức giá', 'gia_theo_ngay.required' => 'Vui lòng nhập đủ các mức giá', 'phu_thu_gio_cao_diem.required' => 'Vui lòng nhập đủ các mức giá', 'phu_thu_cuoi_tuan.required' => 'Vui lòng nhập đủ các mức giá', 'phu_thu_ngay_le.required' => 'Vui lòng nhập đủ các mức giá', 'phi_tre_moi_gio.required' => 'Vui lòng nhập đủ các mức giá', 'phu_thu_gio_cao_diem.between' => $phuThu, 'phu_thu_cuoi_tuan.between' => $phuThu, 'phu_thu_ngay_le.between' => $phuThu];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $xe = Xe::with('loaiXe')->find($this->route('id'));
            if (! $xe || ! $xe->loaiXe || $validator->errors()->has('gia_theo_gio')) {
                return;
            }
            $giaSan = $xe->loaiXe->giaSan();
            if ((int) $this->input('gia_theo_gio') < $giaSan) {
                $validator->errors()->add('gia_theo_gio', 'Giá thuê không thấp hơn giá sàn của loại xe');
            }
        }];
    }
}
