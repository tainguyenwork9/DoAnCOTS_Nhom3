<?php

namespace App\Http\Controllers;

use App\Http\Requests\DanhGiaRequest;
use App\Models\DanhGia;
use App\Models\DonDatXe;

class DanhGiaController extends Controller
{
    public function danhSachTheoXe($xeId)
    {
        return response()->json(['status' => 1, 'data' => DanhGia::with('nguoiThue')->whereHas('donDatXe', fn ($q) => $q->where('xe_id', $xeId))->latest()->paginate(20)]);
    }

    public function tao(DanhGiaRequest $r, $donId)
    {
        $d = DonDatXe::findOrFail($donId);
        abort_unless($d->nguoi_thue_id === auth()->id(), 403);
        abort_unless($d->trang_thai === 'hoan_thanh', 422, 'Chỉ đánh giá sau khi hoàn thành chuyến');
        abort_if(DanhGia::where('don_dat_xe_id', $d->id)->exists(), 422, 'Bạn đã đánh giá đơn này');
        $g = DanhGia::create($r->validated() + ['don_dat_xe_id' => $d->id, 'nguoi_thue_id' => auth()->id()]);

        return response()->json(['status' => 1, 'data' => $g], 201);
    }
}
