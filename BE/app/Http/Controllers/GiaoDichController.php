<?php

namespace App\Http\Controllers;

use App\Models\GiaoDich;
use App\Models\NhatKy;
use App\Models\TranhChap;

class GiaoDichController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 1, 'tong_giu_coc' => GiaoDich::where('loai', 'dat_coc')->sum('so_tien'), 'tong_hoan_coc' => GiaoDich::whereIn('loai', ['hoan_coc', 'hoan_coc_du'])->sum('so_tien'), 'tong_doanh_thu' => GiaoDich::where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->sum('so_tien') - GiaoDich::whereIn('loai', ['hoan_coc', 'hoan_coc_du'])->where('trang_thai', 'thanh_cong')->sum('so_tien'), 'data' => GiaoDich::with('donDatXe')->latest()->paginate(30)]);
    }

    public function xacNhanHoanCoc($id)
    {
        $g = GiaoDich::with('donDatXe')->findOrFail($id);
        if (TranhChap::where('don_dat_xe_id', $g->don_dat_xe_id)->where('trang_thai', 'dang_mo')->exists()) {
            return response()->json(['status' => 0, 'message' => 'Đơn đang có tranh chấp chờ xử lý'], 422);
        }
        if (! in_array($g->loai, ['hoan_coc', 'hoan_coc_du'], true) || $g->trang_thai === 'thanh_cong') {
            return response()->json(['status' => 0, 'message' => 'Giao dịch không ở trạng thái chờ hoàn cọc'], 422);
        }

        $g->update(['trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now()]);
        NhatKy::create(['hanh_dong' => 'xac_nhan_hoan_coc', 'ten_bang' => 'giao_dich', 'ban_ghi_id' => $g->id, 'nguoi_dung_id' => auth()->id()]);

        return response()->json(['status' => 1, 'data' => $g]);
    }
}
