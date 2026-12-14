<?php

namespace App\Http\Controllers;

use App\Events\TinNhanMoi;
use App\Http\Requests\TinNhanRequest;
use App\Models\DonDatXe;
use App\Models\TinNhan;

class TinNhanController extends Controller
{
    private function authorizeDon($id)
    {
        $d = DonDatXe::with('xe')->findOrFail($id);
        abort_unless($d->nguoi_thue_id === auth()->id() || $d->xe->chu_xe_id === auth()->id() || auth()->user()->vaiTro->ten === 'admin', 403);

        return $d;
    }

    public function danhSachHoiThoai()
    {
        return DonDatXe::with(['xe', 'tinNhan' => fn ($q) => $q->latest()->limit(1)])->where(fn ($q) => $q->where('nguoi_thue_id', auth()->id())->orWhereHas('xe', fn ($x) => $x->where('chu_xe_id', auth()->id())))->paginate(20);
    }

    public function lichSu($donId)
    {
        $this->authorizeDon($donId);

        return TinNhan::with('nguoiGui')->where('don_dat_xe_id', $donId)->oldest()->paginate(50);
    }

    public function gui(TinNhanRequest $r, $donId)
    {
        $d = $this->authorizeDon($donId);
        abort_if($d->trang_thai === 'da_huy', 422, 'Đơn đã hủy, không thể gửi tin nhắn');
        $path = $r->hasFile('anh') ? $r->file('anh')->store('chat', 'public') : null;
        $m = TinNhan::create(['noi_dung' => $r->noi_dung, 'duong_dan_anh' => $path, 'don_dat_xe_id' => $d->id, 'nguoi_gui_id' => auth()->id()]);
        event(new TinNhanMoi($d->id, ['tin_nhan' => $m->load('nguoiGui')]));

        return response()->json(['status' => 1, 'data' => $m], 201);
    }
}
