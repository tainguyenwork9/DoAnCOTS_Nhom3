<?php

namespace App\Http\Controllers;

use App\Events\TrangThaiDonCapNhat;
use App\Events\TrangThaiXeCapNhat;
use App\Http\Requests\BanGiaoRequest;
use App\Models\BanGiao;
use App\Models\DonDatXe;
use App\Models\NhatKy;
use Carbon\Carbon;

class BanGiaoController extends Controller
{
    public function banGiao(BanGiaoRequest $request, $donId)
    {
        $don = DonDatXe::with('xe')->findOrFail($donId);
        abort_unless($don->xe->chu_xe_id === auth()->id(), 403);
        abort_unless($don->trang_thai === 'da_duyet', 422);

        $bienBan = BanGiao::create([
            'loai' => 'ban_giao',
            'so_km' => $request->so_km,
            'muc_nhien_lieu' => $request->muc_nhien_lieu,
            'phu_phi' => $request->phu_phi ?? 0,
            'ghi_chu' => $request->ghi_chu,
            'thoi_diem_xac_nhan' => now(),
            'don_dat_xe_id' => $don->id,
        ]);

        foreach ($request->file('anh', []) as $index => $file) {
            $bienBan->anhBanGiao()->create([
                'duong_dan' => $file->store('ban-giao', 'public'),
                'vi_tri' => ['truoc', 'sau', 'trai', 'phai'][$index] ?? 'anh_'.($index + 1),
            ]);
        }

        NhatKy::create([
            'hanh_dong' => 'ban_giao_xe',
            'ten_bang' => 'don_dat_xe',
            'ban_ghi_id' => $don->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, [
            'don' => $don,
            'cho_xac_nhan_nhan_xe' => true,
        ]));

        return response()->json(['status' => 1, 'data' => $bienBan], 201);
    }

    public function xacNhanNhanXe($donId)
    {
        $don = DonDatXe::with('xe')->findOrFail($donId);
        abort_unless($don->nguoi_thue_id === auth()->id(), 403);
        abort_unless($don->trang_thai === 'da_duyet', 422);

        $don->update(['trang_thai' => 'dang_thue']);
        $don->xe->update(['trang_thai' => 'dang_thue']);
        NhatKy::create([
            'hanh_dong' => 'xac_nhan_nhan_xe',
            'ten_bang' => 'don_dat_xe',
            'ban_ghi_id' => $don->id,
            'nguoi_dung_id' => auth()->id(),
        ]);

        event(new TrangThaiXeCapNhat([
            'xe_id' => $don->xe_id,
            'trang_thai' => $don->xe->trang_thai,
        ]));
        event(new TrangThaiDonCapNhat(
            $don->nguoi_thue_id,
            $don->xe->chu_xe_id,
            ['don' => $don]
        ));

        return response()->json(['status' => 1, 'data' => $don]);
    }

    public function nhanLai(BanGiaoRequest $request, $donId)
    {
        $don = DonDatXe::with('xe.bangGia')->findOrFail($donId);
        abort_unless($don->xe->chu_xe_id === auth()->id(), 403);

        $banGiao = BanGiao::where('don_dat_xe_id', $don->id)
            ->where('loai', 'ban_giao')
            ->firstOrFail();
        abort_if(
            $request->so_km < $banGiao->so_km,
            422,
            'Số km lúc nhận lại không được nhỏ hơn lúc giao'
        );

        $gioTre = max(0, (int) ceil(Carbon::parse($don->thoi_gian_tra)->diffInMinutes(now(), false) / 60));
        $phiTre = $gioTre * ($don->xe->bangGia->phi_tre_moi_gio ?? 0);
        $tongPhuPhi = $phiTre + ($request->phu_phi ?? 0);

        $bienBan = BanGiao::create([
            'loai' => 'nhan_lai',
            'so_km' => $request->so_km,
            'muc_nhien_lieu' => $request->muc_nhien_lieu,
            'phu_phi' => $tongPhuPhi,
            'ghi_chu' => $request->ghi_chu,
            'thoi_diem_xac_nhan' => now(),
            'don_dat_xe_id' => $don->id,
        ]);

        foreach ($request->file('anh', []) as $index => $file) {
            $bienBan->anhBanGiao()->create([
                'duong_dan' => $file->store('ban-giao', 'public'),
                'vi_tri' => ['truoc', 'sau', 'trai', 'phai'][$index] ?? 'anh_'.($index + 1),
            ]);
        }

        $chiPhiCuoi = $don->chi_phi_du_kien + $tongPhuPhi;
        $don->update([
            'trang_thai' => 'hoan_thanh',
            'chi_phi_cuoi' => $chiPhiCuoi,
        ]);
        $don->xe->update(['trang_thai' => 'san_sang']);

        NhatKy::create([
            'hanh_dong' => 'nhan_lai_xe',
            'ten_bang' => 'don_dat_xe',
            'ban_ghi_id' => $don->id,
            'nguoi_dung_id' => auth()->id(),
        ]);

        event(new TrangThaiXeCapNhat([
            'xe_id' => $don->xe_id,
            'trang_thai' => $don->xe->trang_thai,
        ]));
        event(new TrangThaiDonCapNhat(
            $don->nguoi_thue_id,
            $don->xe->chu_xe_id,
            ['don' => $don]
        ));

        return response()->json([
            'status' => 1,
            'data' => [
                'bien_ban' => $bienBan,
                'chi_phi_cuoi' => $chiPhiCuoi,
                'con_lai_tu_coc' => max(0, $don->tien_coc - $chiPhiCuoi),
            ],
        ]);
    }
}
