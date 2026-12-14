<?php

namespace App\Http\Controllers;

use App\Events\TrangThaiDonCapNhat;
use App\Events\TrangThaiXeCapNhat;
use App\Http\Requests\PhanXuTranhChapRequest;
use App\Http\Requests\TranhChapRequest;
use App\Models\DonDatXe;
use App\Models\GiaoDich;
use App\Models\NhatKy;
use App\Models\TranhChap;
use App\Models\ViTriXe;
use Illuminate\Support\Facades\DB;

class TranhChapController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 1,
            'data' => TranhChap::with(['donDatXe.xe', 'nguoiBao'])
                ->latest()
                ->paginate(30),
        ]);
    }

    public function tao(TranhChapRequest $request, $donId)
    {
        $don = DonDatXe::with('xe')->findOrFail($donId);
        abort_unless(
            $don->nguoi_thue_id === auth()->id() || $don->xe->chu_xe_id === auth()->id(),
            403
        );

        abort_unless(
            in_array($don->trang_thai, ['cho_chu_xe_duyet', 'da_duyet', 'dang_thue', 'hoan_thanh'], true),
            422,
            'Chỉ báo tranh chấp với đơn đã đặt cọc'
        );
        abort_if(
            TranhChap::where('don_dat_xe_id', $don->id)->where('trang_thai', 'dang_mo')->exists(),
            422,
            'Đơn đang có tranh chấp chờ xử lý'
        );
        $tranhChap = TranhChap::create($request->validated() + [
            'don_dat_xe_id' => $don->id,
            'nguoi_bao_id' => auth()->id(),
            'trang_thai' => 'dang_mo',
        ]);
        $don->update(['trang_thai' => 'dang_tranh_chap']);
        $don->xe->update(['trang_thai' => 'dang_tranh_chap']);
        event(new TrangThaiXeCapNhat(['xe_id' => $don->xe_id, 'trang_thai' => 'dang_tranh_chap']));
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, ['don' => $don->fresh()]));
        NhatKy::create([
            'hanh_dong' => 'tao_tranh_chap',
            'ten_bang' => 'don_dat_xe',
            'ban_ghi_id' => $don->id,
            'nguoi_dung_id' => auth()->id(),
        ]);

        return response()->json(['status' => 1, 'data' => $tranhChap], 201);
    }

    public function chiTiet($id)
    {
        $tranhChap = TranhChap::with([
            'donDatXe.banGiao.anhBanGiao',
            'donDatXe.tinNhan.nguoiGui',
            'donDatXe.xe',
            'nguoiBao',
        ])->findOrFail($id);

        return response()->json([
            'status' => 1,
            'data' => $tranhChap,
            'bang_giao' => $tranhChap->donDatXe->banGiao,
            'tin_nhan' => $tranhChap->donDatXe->tinNhan,
            'vi_tri_xe' => ViTriXe::where('xe_id', $tranhChap->donDatXe->xe_id)
                ->whereBetween('thoi_diem', [
                    $tranhChap->donDatXe->thoi_gian_nhan,
                    $tranhChap->created_at,
                ])
                ->orderBy('thoi_diem')
                ->limit(500)
                ->get(),
            'nhat_ky' => NhatKy::where('ten_bang', 'don_dat_xe')
                ->where('ban_ghi_id', $tranhChap->don_dat_xe_id)
                ->latest()
                ->get(),
        ]);
    }

    public function phanXu(PhanXuTranhChapRequest $request, $id)
    {
        $tranhChap = TranhChap::with('donDatXe.xe')->findOrFail($id);
        $don = $tranhChap->donDatXe;
        abort_unless($tranhChap->trang_thai === 'dang_mo', 422);
        abort_if($request->boi_thuong > $don->tien_coc, 422, 'Tiền bồi thường không vượt quá khoản cọc');

        $response = DB::transaction(function () use ($request, $tranhChap, $don) {
            $tranhChap->update([
                'trang_thai' => 'da_xu_ly',
                'boi_thuong' => $request->boi_thuong,
                'ket_luan' => $request->ket_luan,
                'nguoi_xu_ly_id' => auth()->id(),
                'thoi_diem_xu_ly' => now(),
            ]);

            if ($request->boi_thuong > 0) {
                GiaoDich::create([
                    'ma_giao_dich' => 'CP-'.strtoupper(bin2hex(random_bytes(5))),
                    'loai' => 'boi_thuong',
                    'cong_thanh_toan' => 'local',
                    'so_tien' => $request->boi_thuong,
                    'trang_thai' => 'thanh_cong',
                    'thoi_diem_thanh_toan' => now(),
                    'don_dat_xe_id' => $don->id,
                ]);
            }

            $conLai = $don->tien_coc - $request->boi_thuong;
            if ($conLai > 0) {
                GiaoDich::create([
                    'ma_giao_dich' => 'RD-'.strtoupper(bin2hex(random_bytes(5))),
                    'loai' => 'hoan_coc_du',
                    'cong_thanh_toan' => 'local',
                    'so_tien' => $conLai,
                    'trang_thai' => 'cho_duyet',
                    'don_dat_xe_id' => $don->id,
                ]);
            }

            $don->update(['trang_thai' => 'hoan_thanh']);
            $don->xe->update(['trang_thai' => 'san_sang']);
            NhatKy::create([
                'hanh_dong' => 'phan_xu_tranh_chap',
                'ten_bang' => 'tranh_chap',
                'ban_ghi_id' => $tranhChap->id,
                'nguoi_dung_id' => auth()->id(),
            ]);

            return response()->json(['status' => 1, 'data' => $tranhChap->fresh()]);
        });
        event(new TrangThaiXeCapNhat(['xe_id' => $don->xe_id, 'trang_thai' => 'san_sang']));
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, ['don' => $don->fresh()]));

        return $response;
    }
}
