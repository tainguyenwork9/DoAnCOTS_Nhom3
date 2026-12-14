<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuiEkycRequest;
use App\Models\HoSoEkyc;
use App\Models\NhatKy;
use Illuminate\Support\Facades\Storage;

class HoSoEkycController extends Controller
{
    private const TRUONG_ANH = ['anh_cccd_truoc', 'anh_cccd_sau', 'anh_gplx'];

    public function gui(GuiEkycRequest $request)
    {
        $data = $request->validated();
        $hoSoCu = HoSoEkyc::where('nguoi_dung_id', auth()->id())->first();
        $duongDan = [];

        foreach (self::TRUONG_ANH as $truong) {
            if ($hoSoCu && $hoSoCu->{$truong}) {
                Storage::disk('local')->delete($hoSoCu->{$truong});
            }
            $duongDan[$truong] = $request->file($truong)->store('ekyc/'.auth()->id(), 'local');
        }

        $hoSo = HoSoEkyc::updateOrCreate(
            ['nguoi_dung_id' => auth()->id()],
            [
                'so_cccd' => $data['so_cccd'],
                'ngay_sinh' => $data['ngay_sinh'],
                'gioi_tinh' => $data['gioi_tinh'],
                'anh_cccd_truoc' => $duongDan['anh_cccd_truoc'],
                'anh_cccd_sau' => $duongDan['anh_cccd_sau'],
                'so_gplx' => $data['so_gplx'],
                'ngay_het_han_gplx' => $data['ngay_het_han_gplx'] ?? null,
                'anh_gplx' => $duongDan['anh_gplx'],
                'du_lieu_qr' => $data['du_lieu_qr'] ?? null,
                'ket_qua_kiem_tra' => $this->kiemTraTuDong($data),
                'trang_thai' => 'cho_duyet',
                'ly_do_tu_choi' => null,
            ]
        );
        auth()->user()->update(['trang_thai_ekyc' => 'cho_duyet']);
        NhatKy::create([
            'hanh_dong' => 'gui_ho_so_ekyc',
            'ten_bang' => 'ho_so_ekyc',
            'ban_ghi_id' => $hoSo->id,
            'nguoi_dung_id' => auth()->id(),
        ]);

        return response()->json([
            'status' => 1,
            'message' => 'Đã gửi hồ sơ eKYC',
            'data' => $hoSo,
        ]);
    }

    /**
     * L1 đã chạy ở GuiEkycRequest (số CCCD khớp ngày sinh, giới tính).
     * L2: đối chiếu chuỗi mã QR in trên mặt trước CCCD với thông tin đã khai.
     * QR có dạng: số CCCD|số CMND cũ|họ tên|ngày sinh ddmmyyyy|giới tính|địa chỉ|ngày cấp.
     */
    private function kiemTraTuDong(array $data): array
    {
        $ketQua = ['cau_truc_cccd' => 'hop_le', 'ma_qr' => 'khong_doc_duoc', 'can_kiem_tra_ky' => true];
        $qr = trim((string) ($data['du_lieu_qr'] ?? ''));
        $phan = explode('|', $qr);
        if ($qr === '' || count($phan) < 5) {
            return $ketQua;
        }

        $ngaySinhQr = \DateTime::createFromFormat('dmY', $phan[3]);
        $gioiTinhQr = mb_strtolower(trim($phan[4])) === 'nữ' ? 'nu' : 'nam';
        $chiTiet = [
            'so_cccd' => $phan[0] === $data['so_cccd'],
            'ngay_sinh' => $ngaySinhQr && $ngaySinhQr->format('Y-m-d') === date('Y-m-d', strtotime($data['ngay_sinh'])),
            'gioi_tinh' => $gioiTinhQr === $data['gioi_tinh'],
        ];
        $khop = ! in_array(false, $chiTiet, true);

        return [
            'cau_truc_cccd' => 'hop_le',
            'ma_qr' => $khop ? 'khop' : 'khong_khop',
            'ho_ten_qr' => $phan[2] ?? null,
            'chi_tiet' => $chiTiet,
            'can_kiem_tra_ky' => ! $khop,
        ];
    }

    public function danhSach()
    {
        return response()->json([
            'status' => 1,
            'data' => HoSoEkyc::with('nguoiDung.vaiTro')->latest()->paginate(20),
        ]);
    }

    public function duyet($id)
    {
        $hoSo = HoSoEkyc::findOrFail($id);
        abort_unless($hoSo->trang_thai === 'cho_duyet', 422, 'Hồ sơ không ở trạng thái chờ duyệt');
        $chapNhan = request()->boolean('chap_nhan');
        $trangThai = $chapNhan ? 'da_duyet' : 'tu_choi';
        $hoSo->update([
            'trang_thai' => $trangThai,
            'ly_do_tu_choi' => $chapNhan ? null : request('ly_do'),
            'nguoi_duyet_id' => auth()->id(),
        ]);
        $hoSo->nguoiDung()->update(['trang_thai_ekyc' => $trangThai]);
        NhatKy::create([
            'hanh_dong' => $chapNhan ? 'duyet_ekyc' : 'tu_choi_ekyc',
            'ten_bang' => 'ho_so_ekyc',
            'ban_ghi_id' => $hoSo->id,
            'nguoi_dung_id' => auth()->id(),
        ]);

        return response()->json(['status' => 1, 'data' => $hoSo]);
    }

    public function anh($id, $field)
    {
        $hoSo = HoSoEkyc::findOrFail($id);
        $isAdmin = auth()->user()->vaiTro?->ten === 'admin';
        abort_unless($isAdmin || $hoSo->nguoi_dung_id === auth()->id(), 403);
        abort_unless(in_array($field, self::TRUONG_ANH, true), 404);
        $path = $hoSo->{$field};
        abort_unless($path, 404);

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $svgFallback = preg_replace('/\.(jpg|jpeg|png)$/i', '.svg', $path);
            if ($svgFallback && $disk->exists($svgFallback)) {
                $path = $svgFallback;
            } else {
                abort(404, 'Không tìm thấy tệp ảnh hồ sơ.');
            }
        }

        return $disk->response($path);
    }
}
