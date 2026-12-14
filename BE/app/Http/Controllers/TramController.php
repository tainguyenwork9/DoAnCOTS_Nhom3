<?php

namespace App\Http\Controllers;

use App\Http\Requests\TramRequest;
use App\Models\NhatKy;
use App\Models\Tram;

class TramController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 1, 'data' => Tram::withCount('xe')->get()]);
    }

    public function show($id)
    {
        return response()->json(['status' => 1, 'data' => Tram::withCount('xe')->findOrFail($id)]);
    }

    public function store(TramRequest $request)
    {
        $tram = Tram::create($request->validated());
        $this->ghiNhatKy('tao_tram', $tram);

        return response()->json(['status' => 1, 'data' => $tram], 201);
    }

    public function update(TramRequest $request, $id)
    {
        $tram = Tram::findOrFail($id);
        $tram->update($request->validated());
        $this->ghiNhatKy('cap_nhat_tram', $tram);

        return response()->json(['status' => 1, 'data' => $tram]);
    }

    public function destroy($id)
    {
        $tram = Tram::findOrFail($id);
        abort_if($tram->xe()->exists(), 422, 'Không thể xóa vì còn xe đang hoạt động');
        $tram->delete();
        $this->ghiNhatKy('xoa_tram', $tram);

        return response()->json(['status' => 1]);
    }

    private function ghiNhatKy(string $hanhDong, Tram $tram): void
    {
        NhatKy::create([
            'hanh_dong' => $hanhDong,
            'ten_bang' => 'tram',
            'ban_ghi_id' => $tram->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
    }
}
