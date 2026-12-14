<?php

namespace App\Http\Controllers;

use App\Events\CanhBaoDieuPhoi;
use App\Events\TrangThaiDonCapNhat;
use App\Events\TrangThaiXeCapNhat;
use App\Models\DonDatXe;
use App\Models\NhatKy;
use App\Models\Xe;
use Illuminate\Support\Facades\DB;

class DieuPhoiController extends Controller
{
    private const DON_HIEU_LUC = ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet', 'dang_thue', 'dang_tranh_chap'];

    public function index()
    {
        DonDatXe::where('trang_thai', 'dang_giu_cho')
            ->where('han_giu_cho', '<', now())
            ->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Hết thời gian giữ chỗ',
                'han_giu_cho' => null,
            ]);

        $xe = Xe::with([
            'tram', 'chuXe', 'anhXe',
            'donDatXe' => fn ($query) => $query->whereIn('trang_thai', [
                'dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet', 'dang_thue',
            ]),
        ])->get();

        return response()->json([
            'status' => 1,
            'dem' => $xe->groupBy('trang_thai')->map->count(),
            'xe' => $xe,
        ]);
    }

    public function chuyenTrangThai($xeId)
    {
        $xe = Xe::findOrFail($xeId);
        $trangThai = request('trang_thai');
        abort_unless(in_array($trangThai, ['bao_tri', 'san_sang']), 422);

        $trangThaiCu = $xe->trang_thai;
        // Chỉ điều phối giữa "Sẵn sàng" và "Cần bảo trì"; các trạng thái khác do quy trình riêng xử lý.
        $hopLe = ['bao_tri' => ['san_sang'], 'san_sang' => ['bao_tri']];
        if (! in_array($trangThaiCu, $hopLe[$trangThai], true)) {
            $ten = [
                'san_sang' => 'Sẵn sàng',
                'bao_tri' => 'Cần bảo trì',
                'cho_duyet' => 'Chờ Admin duyệt',
                'dang_thue' => 'Đang di chuyển',
                'dang_tranh_chap' => 'Đang giải quyết tranh chấp',
                'tu_choi' => 'Từ chối',
            ];
            abort(422, 'Không thể chuyển xe từ “'.($ten[$trangThaiCu] ?? $trangThaiCu).'” sang “'.$ten[$trangThai].'”');
        }
        $xe->update(['trang_thai' => $trangThai]);
        $this->ghiNhatKy('dieu_phoi_trang_thai', $xe, $trangThaiCu, $trangThai);
        event(new TrangThaiXeCapNhat(['xe_id' => $xe->id, 'trang_thai' => $trangThai]));

        return response()->json(['status' => 1, 'data' => $xe]);
    }

    public function capNhatGps($xeId)
    {
        $xe = Xe::with('tram')->findOrFail($xeId);
        $data = request()->validate([
            'vi_do' => 'required|numeric|between:-90,90',
            'kinh_do' => 'required|numeric|between:-180,180',
        ]);
        $ketQua = $xe->ghiViTri((float) $data['vi_do'], (float) $data['kinh_do']);
        if ($ketQua['canh_bao']) {
            event(new CanhBaoDieuPhoi([
                'xe_id' => $xe->id,
                'bien_so' => $xe->bien_so,
                'vi_do' => $xe->vi_do,
                'kinh_do' => $xe->kinh_do,
                'khoang_cach' => $ketQua['khoang_cach'],
                'ban_kinh' => $xe->tram?->ban_kinh,
            ]));
        }

        return response()->json([
            'status' => 1,
            'canh_bao' => $ketQua['canh_bao'],
            'khoang_cach' => $ketQua['khoang_cach'],
            'data' => $xe,
        ]);
    }

    public function giaiPhongGiuCho($donId)
    {
        $don = DonDatXe::with('xe')->where('trang_thai', 'dang_giu_cho')->findOrFail($donId);
        DB::transaction(function () use ($don) {
            $don->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Điều phối giải phóng',
                'han_giu_cho' => null,
            ]);
            NhatKy::create([
                'hanh_dong' => 'dieu_phoi_giai_phong',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $don->id,
                'nguoi_dung_id' => auth()->id(),
            ]);
        });
        event(new TrangThaiXeCapNhat([
            'xe_id' => $don->xe_id,
            'trang_thai' => $don->xe->trang_thai,
            'lich_thay_doi' => true,
        ]));
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, ['don' => $don->fresh()]));

        return response()->json(['status' => 1]);
    }

    /**
     * Xe thay thế: cùng loại xe, đang sẵn sàng, trống trong khung giờ của đơn;
     * ưu tiên cùng trạm rồi đến trạm gần nhất. Đơn giữ nguyên giá cũ.
     */
    public function xeThayThe($donId)
    {
        $don = DonDatXe::with('xe.tram')->findOrFail($donId);
        abort_unless(
            in_array($don->trang_thai, ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet', 'dang_thue'], true),
            422,
            'Đơn không ở trạng thái cần điều phối xe thay thế'
        );
        $xeCu = $don->xe;
        $tramCu = $xeCu->tram;

        $ungVien = Xe::with('tram')
            ->where('loai_xe_id', $xeCu->loai_xe_id)
            ->where('trang_thai', 'san_sang')
            ->whereKeyNot($xeCu->id)
            ->whereDoesntHave('donDatXe', function ($query) use ($don) {
                $query->whereIn('trang_thai', self::DON_HIEU_LUC)
                    ->whereKeyNot($don->id)
                    ->where('thoi_gian_nhan', '<', $don->thoi_gian_tra)
                    ->where('thoi_gian_tra', '>', $don->thoi_gian_nhan);
            })
            ->get();

        $xeMoi = $ungVien->sortBy(function (Xe $xe) use ($tramCu) {
            if (! $tramCu || ! $xe->tram) {
                return PHP_INT_MAX;
            }
            if ($xe->tram_id === $tramCu->id) {
                return -1;
            }

            return Xe::khoangCachMet(
                (float) $tramCu->vi_do, (float) $tramCu->kinh_do,
                (float) $xe->tram->vi_do, (float) $xe->tram->kinh_do
            );
        })->first();

        if (! $xeMoi) {
            return response()->json(['status' => 0, 'message' => 'Không có xe phù hợp'], 422);
        }

        DB::transaction(function () use ($don, $xeCu, $xeMoi) {
            $xeCu->update(['trang_thai' => 'bao_tri']);
            if ($don->trang_thai === 'dang_thue') {
                $xeMoi->update(['trang_thai' => 'dang_thue']);
            }
            $don->update(['xe_id' => $xeMoi->id]);
            NhatKy::create([
                'hanh_dong' => 'dieu_phoi_xe_thay_the',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $don->id,
                'nguoi_dung_id' => auth()->id(),
                'gia_tri_cu' => ['xe_id' => $xeCu->id],
                'gia_tri_moi' => ['xe_id' => $xeMoi->id],
            ]);
        });

        event(new TrangThaiXeCapNhat(['xe_id' => $xeCu->id, 'trang_thai' => 'bao_tri']));
        event(new TrangThaiXeCapNhat([
            'xe_id' => $xeMoi->id,
            'trang_thai' => $xeMoi->trang_thai,
            'lich_thay_doi' => true,
        ]));
        $donMoi = $don->fresh();
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $xeCu->chu_xe_id, ['don' => $donMoi]));
        if ($xeMoi->chu_xe_id !== $xeCu->chu_xe_id) {
            event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $xeMoi->chu_xe_id, ['don' => $donMoi]));
        }

        return response()->json(['status' => 1, 'data' => $xeMoi]);
    }

    private function ghiNhatKy(string $hanhDong, Xe $xe, ?string $cu, string $moi): void
    {
        NhatKy::create([
            'hanh_dong' => $hanhDong,
            'ten_bang' => 'xe',
            'ban_ghi_id' => $xe->id,
            'nguoi_dung_id' => auth()->id(),
            'gia_tri_cu' => ['trang_thai' => $cu],
            'gia_tri_moi' => ['trang_thai' => $moi],
        ]);
    }
}
