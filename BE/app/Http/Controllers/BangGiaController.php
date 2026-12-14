<?php

namespace App\Http\Controllers;

use App\Http\Requests\BangGiaRequest;
use App\Models\BangGia;
use App\Models\Xe;
use Carbon\Carbon;

class BangGiaController extends Controller
{
    public function xemTruoc($id)
    {
        $xe = Xe::with('bangGia', 'loaiXe')->findOrFail($id);
        abort_unless($xe->bangGia, 422, 'Xe chưa được cấu hình bảng giá');
        $start = Carbon::parse(request('thoi_gian_nhan'));
        $end = Carbon::parse(request('thoi_gian_tra'));
        abort_if($end <= $start, 422, 'Thời gian thuê không hợp lệ');

        return response()->json(['status' => 1, 'data' => $xe->bangGia->tinhGia($start, $end)]);
    }

    public function capNhat(BangGiaRequest $request, $id)
    {
        $xe = Xe::where('chu_xe_id', auth()->id())->findOrFail($id);
        $g = BangGia::updateOrCreate(['xe_id' => $xe->id], $request->validated());

        return response()->json(['status' => 1, 'data' => $g]);
    }
}
