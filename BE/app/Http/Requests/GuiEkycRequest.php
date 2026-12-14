<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GuiEkycRequest extends FormRequest
{
    // Mã tỉnh/thành phố nơi đăng ký khai sinh (3 số đầu của CCCD).
    private const MA_TINH = ['001', '002', '004', '006', '008', '010', '011', '012', '014', '015', '017', '019', '020', '022', '024', '025', '026', '027', '030', '031', '033', '034', '035', '036', '037', '038', '040', '042', '044', '045', '046', '048', '049', '051', '052', '054', '056', '058', '060', '062', '064', '066', '067', '068', '070', '072', '074', '075', '077', '079', '080', '082', '083', '084', '086', '087', '089', '091', '092', '093', '094', '095', '096'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'so_cccd' => preg_replace('/\s+/', '', (string) $this->input('so_cccd')),
            'so_gplx' => preg_replace('/\s+/', '', (string) $this->input('so_gplx')),
        ]);
    }

    public function rules(): array
    {
        return [
            'so_cccd' => 'required|digits:12',
            'ngay_sinh' => 'required|date|before_or_equal:'.now()->subYears(18)->toDateString(),
            'gioi_tinh' => 'required|in:nam,nu',
            'anh_cccd_truoc' => 'required|image|max:5120',
            'anh_cccd_sau' => 'required|image|max:5120',
            'so_gplx' => 'required|digits:12',
            'ngay_het_han_gplx' => 'nullable|date|after:today',
            'anh_gplx' => 'required|image|max:5120',
            'du_lieu_qr' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        $anh = 'Ảnh không đúng định dạng hoặc vượt quá 5MB';

        return [
            'so_cccd.digits' => 'Số CCCD phải gồm 12 chữ số',
            'so_gplx.digits' => 'Số GPLX phải gồm 12 chữ số',
            'ngay_sinh.before_or_equal' => 'Bạn phải đủ 18 tuổi',
            'ngay_het_han_gplx.after' => 'Giấy phép lái xe đã hết hạn',
            'anh_cccd_truoc.image' => $anh, 'anh_cccd_truoc.max' => $anh,
            'anh_cccd_sau.image' => $anh, 'anh_cccd_sau.max' => $anh,
            'anh_gplx.image' => $anh, 'anh_gplx.max' => $anh,
        ];
    }

    /**
     * Kiểm tra cấu trúc số CCCD: 3 số mã tỉnh, 1 số giới tính và thế kỷ sinh,
     * 2 số cuối năm sinh, phải khớp với ngày sinh và giới tính đã khai.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $errors = $validator->errors();
            if ($errors->hasAny(['so_cccd', 'ngay_sinh', 'gioi_tinh'])) {
                return;
            }
            $so = $this->input('so_cccd');
            if (! in_array(substr($so, 0, 3), self::MA_TINH, true)) {
                $errors->add('so_cccd', 'Số CCCD không hợp lệ');

                return;
            }
            $namSinh = Carbon::parse($this->input('ngay_sinh'))->year;
            $theKy = intdiv($namSinh, 100) - 19;
            $maGioiTinh = $theKy * 2 + ($this->input('gioi_tinh') === 'nu' ? 1 : 0);
            if ($theKy < 0 || (int) $so[3] !== $maGioiTinh || substr($so, 4, 2) !== substr((string) $namSinh, 2, 2)) {
                $errors->add('so_cccd', 'Số CCCD không khớp với ngày sinh hoặc giới tính đã khai');
            }
        }];
    }
}
