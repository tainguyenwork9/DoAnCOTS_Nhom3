<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapNhatHoSoRequest;
use App\Http\Requests\DangKyRequest;
use App\Http\Requests\DangNhapRequest;
use App\Http\Requests\DoiMatKhauRequest;
use App\Models\NguoiDung;
use App\Models\NhatKy;
use App\Models\VaiTro;
use Illuminate\Support\Facades\Hash;

class NguoiDungController extends Controller
{
    public function dangNhap(DangNhapRequest $request)
    {
        $nguoiDung = NguoiDung::where('email', $request->tai_khoan)
            ->orWhere('so_dien_thoai', $request->tai_khoan)
            ->first();

        if (! $nguoiDung || ! Hash::check($request->mat_khau, $nguoiDung->password)) {
            return response()->json([
                'status' => 0,
                'message' => 'Email hoặc Password không đúng',
            ], 401);
        }
        if ($nguoiDung->trang_thai !== 'hoat_dong') {
            return response()->json([
                'status' => 0,
                'message' => 'Tài khoản của bạn chưa được kích hoạt hoặc đang bị tạm khóa',
            ], 403);
        }

        return response()->json([
            'status' => 1,
            'message' => 'Đăng nhập thành công',
            'data' => [
                'token' => $nguoiDung->createToken('vds')->plainTextToken,
                'nguoi_dung' => $nguoiDung->load('vaiTro'),
            ],
        ]);
    }

    public function dangKy(DangKyRequest $request)
    {
        $vaiTro = VaiTro::where('ten', $request->vai_tro)->firstOrFail();
        $nguoiDung = NguoiDung::create([
            'ten' => $request->ten,
            'email' => $request->email,
            'so_dien_thoai' => $request->so_dien_thoai,
            'password' => Hash::make($request->mat_khau),
            'vai_tro_id' => $vaiTro->id,
            'trang_thai' => 'hoat_dong',
        ]);

        return response()->json(['status' => 1, 'data' => $nguoiDung], 201);
    }

    public function dangXuat()
    {
        auth()->user()->currentAccessToken()?->delete();

        return response()->json(['status' => 1]);
    }

    public function hoSo()
    {
        return response()->json([
            'status' => 1,
            'data' => auth()->user()->load('vaiTro', 'hoSoEkyc'),
        ]);
    }

    public function capNhatHoSo(CapNhatHoSoRequest $request)
    {
        $nguoiDung = auth()->user();
        $nguoiDung->update($request->validated());

        return response()->json(['status' => 1, 'data' => $nguoiDung->fresh()]);
    }

    public function doiMatKhau(DoiMatKhauRequest $request)
    {
        $nguoiDung = auth()->user();
        if (! Hash::check($request->mat_khau_hien_tai, $nguoiDung->password)) {
            return response()->json(['status' => 0, 'message' => 'Mật khẩu hiện tại không đúng'], 422);
        }

        $nguoiDung->update(['password' => Hash::make($request->mat_khau)]);
        $nguoiDung->tokens()->delete();

        return response()->json(['status' => 1]);
    }

    public function checkToken()
    {
        return response()->json([
            'status' => 1,
            'data' => auth()->user()?->load('vaiTro'),
        ]);
    }

    public function danhSachNguoiDung()
    {
        return response()->json([
            'status' => 1,
            'data' => NguoiDung::with('vaiTro', 'hoSoEkyc')->paginate(30),
        ]);
    }

    public function doiTrangThai($id)
    {
        $nguoiDung = NguoiDung::with('vaiTro')->findOrFail($id);
        abort_if($nguoiDung->vaiTro?->ten === 'admin', 422, 'Không thể khóa tài khoản Admin');
        $trangThaiCu = $nguoiDung->trang_thai;
        $trangThaiMoi = $trangThaiCu === 'hoat_dong' ? 'tam_khoa' : 'hoat_dong';
        $nguoiDung->update(['trang_thai' => $trangThaiMoi]);

        NhatKy::create([
            'hanh_dong' => 'doi_trang_thai_tai_khoan',
            'ten_bang' => 'nguoi_dung',
            'ban_ghi_id' => $nguoiDung->id,
            'gia_tri_cu' => ['trang_thai' => $trangThaiCu],
            'gia_tri_moi' => ['trang_thai' => $trangThaiMoi],
            'nguoi_dung_id' => auth()->id(),
        ]);

        return response()->json(['status' => 1, 'data' => $nguoiDung]);
    }

    public function kichHoatEmail($id)
    {
        $nguoiDung = NguoiDung::findOrFail($id);
        if ($nguoiDung->trang_thai !== 'chua_kich_hoat') {
            return response()->json(['status' => 0, 'message' => 'Tài khoản không cần kích hoạt'], 422);
        }

        $nguoiDung->update([
            'trang_thai' => 'hoat_dong',
            'email_verified_at' => now(),
        ]);

        return response()->json(['status' => 1, 'message' => 'Tài khoản đã được kích hoạt']);
    }
}
