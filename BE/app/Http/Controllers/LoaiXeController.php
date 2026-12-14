<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoaiXeRequest;
use App\Models\LoaiXe;
use App\Models\NhatKy;

class LoaiXeController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 1, 'data' => LoaiXe::all()]);
    }

    public function show($id)
    {
        return response()->json(['status' => 1, 'data' => LoaiXe::with('xe')->findOrFail($id)]);
    }

    public function store(LoaiXeRequest $request)
    {
        $loaiXe = LoaiXe::create($request->validated());
        $this->ghiNhatKy('tao_loai_xe', $loaiXe);

        return response()->json(['status' => 1, 'data' => $loaiXe], 201);
    }

    public function update(LoaiXeRequest $request, $id)
    {
        $loaiXe = LoaiXe::findOrFail($id);
        $loaiXe->update($request->validated());
        $this->ghiNhatKy('cap_nhat_loai_xe', $loaiXe);

        return response()->json(['status' => 1, 'data' => $loaiXe]);
    }

    public function destroy($id)
    {
        $loaiXe = LoaiXe::findOrFail($id);
        abort_if($loaiXe->xe()->exists(), 422, 'Không thể xóa vì còn xe đang hoạt động');
        $loaiXe->delete();
        $this->ghiNhatKy('xoa_loai_xe', $loaiXe);

        return response()->json(['status' => 1]);
    }

    private function ghiNhatKy(string $hanhDong, LoaiXe $loaiXe): void
    {
        NhatKy::create([
            'hanh_dong' => $hanhDong,
            'ten_bang' => 'loai_xe',
            'ban_ghi_id' => $loaiXe->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
    }
}
