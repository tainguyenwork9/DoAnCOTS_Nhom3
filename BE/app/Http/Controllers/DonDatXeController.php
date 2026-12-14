<?php

namespace App\Http\Controllers;

use App\Events\ThongBaoMoi;
use App\Events\TrangThaiDonCapNhat;
use App\Events\TrangThaiXeCapNhat;
use App\Http\Requests\GiuChoRequest;
use App\Models\CauHinh;
use App\Models\DonDatXe;
use App\Models\GiaoDich;
use App\Models\NhatKy;
use App\Models\ThongBao;
use App\Models\Xe;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DonDatXeController extends Controller
{
    private const TRANG_THAI_BAN = ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet', 'dang_thue'];

    public function giuCho(GiuChoRequest $request)
    {
        $data = $request->validated();
        $nguoiDung = auth()->user();
        abort_unless($nguoiDung->vaiTro?->ten === 'nguoi_thue', 403, 'Chỉ Người thuê xe được đặt xe');
        abort_unless(
            $nguoiDung->trang_thai_ekyc === 'da_duyet',
            403,
            'Vui lòng hoàn tất xác thực eKYC trước khi đặt xe'
        );
        $this->giaiPhongHetHan();

        $don = DB::transaction(function () use ($data) {
            $xe = Xe::whereKey($data['xe_id'])->lockForUpdate()->firstOrFail();
            abort_unless($xe->trang_thai === 'san_sang', 422, 'Xe không sẵn sàng');

            $coDonTrung = DonDatXe::where('xe_id', $xe->id)
                ->whereIn('trang_thai', self::TRANG_THAI_BAN)
                ->where('thoi_gian_nhan', '<', $data['thoi_gian_tra'])
                ->where('thoi_gian_tra', '>', $data['thoi_gian_nhan'])
                ->exists();
            abort_if($coDonTrung, 409, 'Xe đã có người đặt trong khung giờ này');

            $bangGia = $xe->bangGia;
            abort_unless($bangGia, 422, 'Xe chưa được cấu hình bảng giá');

            $gia = $bangGia->tinhGia(
                Carbon::parse($data['thoi_gian_nhan']),
                Carbon::parse($data['thoi_gian_tra'])
            );

            $don = DonDatXe::create([
                'ma_don' => 'VDS'.strtoupper(bin2hex(random_bytes(6))),
                'thoi_gian_nhan' => $data['thoi_gian_nhan'],
                'thoi_gian_tra' => $data['thoi_gian_tra'],
                'trang_thai' => 'dang_giu_cho',
                'han_giu_cho' => now()->addMinutes((int) CauHinh::so('thoi_gian_giu_cho')),
                'chi_phi_du_kien' => $gia['chi_phi_du_kien'],
                'tien_coc' => $gia['tien_coc'],
                'nguoi_thue_id' => auth()->id(),
                'xe_id' => $xe->id,
            ]);

            NhatKy::create([
                'hanh_dong' => 'giu_cho',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $don->id,
                'nguoi_dung_id' => auth()->id(),
            ]);

            return $don;
        });

        $this->phatLichXe($don->xe_id);

        $qr = 'https://img.vietqr.io/image/'
            .config('services.sepay.bank', 'MB').'-'
            .config('services.sepay.account', '0000000000')
            .'-compact2.png?amount='.$don->tien_coc
            .'&addInfo='.urlencode('DP'.$don->ma_don);

        return response()->json(['status' => 1, 'data' => $don, 'qr' => $qr], 201);
    }

    private function giaiPhongHetHan(): void
    {
        $danhSach = DonDatXe::with('xe')
            ->where('trang_thai', 'dang_giu_cho')
            ->where('han_giu_cho', '<', now())
            ->get();

        foreach ($danhSach as $don) {
            DB::transaction(function () use ($don) {
                $locked = DonDatXe::with('xe')->whereKey($don->id)->lockForUpdate()->first();
                if (! $locked || $locked->trang_thai !== 'dang_giu_cho') {
                    return;
                }

                $locked->update([
                    'trang_thai' => 'da_huy',
                    'ly_do_huy' => 'Hết thời gian giữ chỗ',
                    'han_giu_cho' => null,
                ]);

            });
            $this->phatLichXe($don->xe_id);
        }
    }

    private function phatLichXe(int $xeId): void
    {
        $xe = Xe::find($xeId);
        if ($xe) {
            event(new TrangThaiXeCapNhat([
                'xe_id' => $xe->id,
                'trang_thai' => $xe->trang_thai,
                'lich_thay_doi' => true,
            ]));
        }
    }

    private function xacNhanCoc(DonDatXe $don, string $ref): DonDatXe
    {
        $maGiaoDich = 'DP-'.$ref;
        if (GiaoDich::where('ma_giao_dich', $maGiaoDich)->exists()) {
            return $don->fresh();
        }

        // Giữ chỗ quá hạn thì hủy trước, để khung giờ đã trả lại cho người khác không bị đặt trùng
        $this->giaiPhongHetHan();

        $don = DB::transaction(function () use ($don, $maGiaoDich) {
            $locked = DonDatXe::whereKey($don->id)->lockForUpdate()->firstOrFail();
            if (GiaoDich::where('don_dat_xe_id', $locked->id)
                ->where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->exists()) {
                return $locked;
            }
            $hetHan = $locked->ly_do_huy === 'Hết thời gian giữ chỗ'
                || ($locked->han_giu_cho && strtotime((string) $locked->han_giu_cho) < time());
            abort_if($hetHan, 422, 'Hết thời gian giữ chỗ');
            abort_unless($locked->trang_thai === 'dang_giu_cho', 422, 'Đơn không còn trong thời gian giữ chỗ');

            GiaoDich::create([
                'ma_giao_dich' => $maGiaoDich,
                'loai' => 'dat_coc',
                'cong_thanh_toan' => 'sepay',
                'so_tien' => $locked->tien_coc,
                'trang_thai' => 'thanh_cong',
                'thoi_diem_thanh_toan' => now(),
                'don_dat_xe_id' => $locked->id,
            ]);
            $locked->update([
                'trang_thai' => 'cho_chu_xe_duyet',
                'han_giu_cho' => null,
            ]);
            NhatKy::create([
                'hanh_dong' => 'xac_nhan_dat_coc',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $locked->id,
                'nguoi_dung_id' => $locked->nguoi_thue_id,
            ]);

            return $locked->fresh(['xe.chuXe']);
        });

        $chuXe = $don->xe?->chuXe;
        if ($chuXe) {
            $thongBao = ThongBao::create([
                'loai' => 'don_moi',
                'tieu_de' => 'Có đơn đặt xe mới',
                'noi_dung' => 'Đơn '.$don->ma_don.' đã đặt cọc.',
                'nguoi_dung_id' => $chuXe->id,
            ]);
            event(new ThongBaoMoi($chuXe->id, [
                'data' => $thongBao,
                'phat_am_thanh' => true,
            ]));
            event(new TrangThaiDonCapNhat(
                $don->nguoi_thue_id,
                $chuXe->id,
                ['don' => $don]
            ));
        }

        return $don;
    }

    public function webhook(Request $request)
    {
        $key = config('services.sepay.api_key');
        if ($key && ! hash_equals($key, (string) $request->header('Authorization'))) {
            return response()->json(['status' => 0, 'message' => 'Không được phép'], 401);
        }

        $noiDung = (string) $request->input('content');
        $maDon = preg_replace('/^DP/', '', $noiDung);
        $don = DonDatXe::where('ma_don', $maDon)->first();
        if (! $don) {
            return response()->json(['status' => 0, 'message' => 'Không tìm thấy đơn'], 404);
        }
        if ((int) $request->input('transferAmount') < $don->tien_coc) {
            return response()->json(['status' => 0, 'message' => 'Số tiền không đủ'], 422);
        }

        return response()->json([
            'status' => 1,
            'data' => $this->xacNhanCoc($don, (string) ($request->input('id') ?? $don->ma_don)),
        ]);
    }

    public function thanhToanLocal($id)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        $don = DonDatXe::findOrFail($id);

        return response()->json([
            'status' => 1,
            'data' => $this->xacNhanCoc($don, 'LOCAL-'.$don->ma_don),
        ]);
    }

    public function cuaToi()
    {
        return DonDatXe::with(['xe.anhXe', 'xe.bangGia', 'xe.chuXe', 'giaoDich'])
            ->where('nguoi_thue_id', auth()->id())
            ->latest()
            ->paginate(20);
    }

    public function donCuaChuXe()
    {
        return DonDatXe::with(['xe', 'nguoiThue.hoSoEkyc'])
            ->whereHas('xe', fn ($query) => $query->where('chu_xe_id', auth()->id()))
            ->latest()
            ->paginate(20);
    }

    public function chiTiet($id)
    {
        $don = DonDatXe::with([
            'xe', 'nguoiThue', 'giaoDich', 'banGiao.anhBanGiao', 'tinNhan', 'tranhChap',
        ])->findOrFail($id);
        abort_unless(
            $don->nguoi_thue_id === auth()->id()
                || $don->xe->chu_xe_id === auth()->id()
                || auth()->user()->vaiTro->ten === 'admin',
            403
        );

        return response()->json(['status' => 1, 'data' => $don]);
    }

    public function huy($id)
    {
        $don = DonDatXe::with('xe')->findOrFail($id);
        abort_unless($don->nguoi_thue_id === auth()->id(), 403);
        abort_unless(in_array($don->trang_thai, ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet']), 422, 'Đơn ở trạng thái này không thể hủy');

        $daCoc = $don->trang_thai !== 'dang_giu_cho';
        $phutConLai = now()->diffInMinutes($don->thoi_gian_nhan, false);
        if ($phutConLai > 24 * 60) {
            $tyLeHoan = CauHinh::so('hoan_coc_tren_24h');
        } elseif ($phutConLai >= 2 * 60) {
            $tyLeHoan = CauHinh::so('hoan_coc_2_24h');
        } else {
            $tyLeHoan = CauHinh::so('hoan_coc_duoi_2h');
        }
        $hoanTien = $daCoc ? (int) floor($don->tien_coc * $tyLeHoan / 100) : 0;
        $phiHuy = $daCoc ? $don->tien_coc - $hoanTien : 0;

        DB::transaction(function () use ($don, $hoanTien, $phiHuy) {
            $don->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Người thuê hủy',
                'han_giu_cho' => null,
            ]);
            if ($hoanTien > 0) {
                GiaoDich::create([
                    'ma_giao_dich' => 'RF-'.strtoupper(bin2hex(random_bytes(5))),
                    'loai' => 'hoan_coc',
                    'cong_thanh_toan' => 'local',
                    'so_tien' => $hoanTien,
                    'trang_thai' => 'thanh_cong',
                    'thoi_diem_thanh_toan' => now(),
                    'don_dat_xe_id' => $don->id,
                ]);
            }
            if ($phiHuy > 0) {
                GiaoDich::create([
                    'ma_giao_dich' => 'CF-'.strtoupper(bin2hex(random_bytes(5))),
                    'loai' => 'phi_huy',
                    'cong_thanh_toan' => 'local',
                    'so_tien' => $phiHuy,
                    'trang_thai' => 'thanh_cong',
                    'thoi_diem_thanh_toan' => now(),
                    'don_dat_xe_id' => $don->id,
                ]);
            }
            NhatKy::create([
                'hanh_dong' => 'huy_don',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $don->id,
                'nguoi_dung_id' => auth()->id(),
            ]);
        });

        $this->phatLichXe($don->xe_id);
        event(new TrangThaiDonCapNhat(
            $don->nguoi_thue_id,
            $don->xe->chu_xe_id,
            ['don_id' => $don->id, 'trang_thai' => 'da_huy']
        ));

        return response()->json(['status' => 1, 'hoan_tien' => $hoanTien, 'phi_huy' => $phiHuy]);
    }

    public function duyet($id)
    {
        $don = DonDatXe::with('xe')->findOrFail($id);
        abort_unless($don->xe->chu_xe_id === auth()->id(), 403);
        abort_unless($don->trang_thai === 'cho_chu_xe_duyet', 422, 'Chỉ duyệt đơn đã đặt cọc');

        $don->update(['trang_thai' => 'da_duyet']);
        NhatKy::create([
            'hanh_dong' => 'duyet_don',
            'ten_bang' => 'don_dat_xe',
            'ban_ghi_id' => $don->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, ['don' => $don]));

        return response()->json(['status' => 1, 'data' => $don]);
    }

    public function tuChoi($id)
    {
        $don = DonDatXe::with('xe')->findOrFail($id);
        abort_unless($don->xe->chu_xe_id === auth()->id(), 403);
        abort_unless($don->trang_thai === 'cho_chu_xe_duyet', 422, 'Chỉ từ chối đơn đã đặt cọc');
        $lyDo = trim((string) request('ly_do'));
        abort_if($lyDo === '', 422, 'Vui lòng nhập lý do từ chối');

        DB::transaction(function () use ($don, $lyDo) {
            $don->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Chủ xe từ chối: '.mb_substr($lyDo, 0, 200),
            ]);
            GiaoDich::create([
                'ma_giao_dich' => 'RF-'.strtoupper(bin2hex(random_bytes(5))),
                'loai' => 'hoan_coc',
                'cong_thanh_toan' => 'local',
                'so_tien' => $don->tien_coc,
                'trang_thai' => 'thanh_cong',
                'thoi_diem_thanh_toan' => now(),
                'don_dat_xe_id' => $don->id,
            ]);
            NhatKy::create([
                'hanh_dong' => 'tu_choi_don',
                'ten_bang' => 'don_dat_xe',
                'ban_ghi_id' => $don->id,
                'nguoi_dung_id' => auth()->id(),
            ]);
        });

        $this->phatLichXe($don->xe_id);
        event(new ThongBaoMoi($don->nguoi_thue_id, [
            'loai' => 'don_bi_tu_choi',
            'don_id' => $don->id,
        ]));
        event(new TrangThaiDonCapNhat($don->nguoi_thue_id, $don->xe->chu_xe_id, [
            'don_id' => $don->id,
            'trang_thai' => 'da_huy',
        ]));

        return response()->json(['status' => 1]);
    }
}
