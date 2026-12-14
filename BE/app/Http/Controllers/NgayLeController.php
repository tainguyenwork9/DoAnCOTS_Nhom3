<?php

namespace App\Http\Controllers;

use App\Http\Requests\NgayLeRequest;
use App\Models\NgayLe;
use App\Models\NhatKy;

class NgayLeController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 1, 'data' => NgayLe::orderBy('ngay')->get()]);
    }

    public function store(NgayLeRequest $request)
    {
        $ngayLe = NgayLe::create($request->validated());
        $this->ghiNhatKy('tao_ngay_le', $ngayLe);

        return response()->json(['status' => 1, 'message' => 'Đã thêm ngày lễ', 'data' => $ngayLe], 201);
    }

    public function destroy($id)
    {
        $ngayLe = NgayLe::findOrFail($id);
        $ngayLe->delete();
        $this->ghiNhatKy('xoa_ngay_le', $ngayLe);

        return response()->json(['status' => 1]);
    }

    private function ghiNhatKy(string $hanhDong, NgayLe $ngayLe): void
    {
        NhatKy::create([
            'hanh_dong' => $hanhDong,
            'ten_bang' => 'ngay_le',
            'ban_ghi_id' => $ngayLe->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
    }
}
