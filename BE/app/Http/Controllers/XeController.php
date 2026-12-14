<?php

namespace App\Http\Controllers;

use App\Events\TrangThaiXeCapNhat;
use App\Http\Requests\XeRequest;
use App\Models\BangGia;
use App\Models\CauHinh;
use App\Models\DonDatXe;
use App\Models\NhatKy;
use App\Models\Xe;
use Illuminate\Support\Facades\Storage;

class XeController extends Controller
{
    private const DON_DANG_SU_DUNG = ['dang_giu_cho', 'cho_chu_xe_duyet', 'da_duyet', 'dang_thue'];

    public function index()
    {
        $this->giaiPhongGiuChoHetHan();

        $query = Xe::with(['anhXe', 'bangGia', 'tram', 'loaiXe'])
            ->where('trang_thai', 'san_sang');

        if ($tuKhoa = trim((string) request('tu_khoa'))) {
            $query->where(function ($builder) use ($tuKhoa) {
                $builder->where('bien_so', 'like', '%'.$tuKhoa.'%')
                    ->orWhere('hang_xe', 'like', '%'.$tuKhoa.'%')
                    ->orWhere('dong_xe', 'like', '%'.$tuKhoa.'%');
            });
        }

        if (request('loai_xe_id')) {
            $query->where('loai_xe_id', request('loai_xe_id'));
        }
        if (request('tram_id')) {
            $query->where('tram_id', request('tram_id'));
        }
        if ($hangXe = trim((string) request('hang_xe'))) {
            $query->where('hang_xe', $hangXe);
        }
        if (request('gia_tu') !== null && request('gia_tu') !== '') {
            $query->whereHas('bangGia', fn ($builder) => $builder->where('gia_theo_gio', '>=', (int) request('gia_tu')));
        }
        if (request('gia_den') !== null && request('gia_den') !== '') {
            $query->whereHas('bangGia', fn ($builder) => $builder->where('gia_theo_gio', '<=', (int) request('gia_den')));
        }
        if (request('vi_do') !== null && request('kinh_do') !== null) {
            $viDo = (float) request('vi_do');
            $kinhDo = (float) request('kinh_do');
            $banKinh = max(0.1, (float) request('ban_kinh', CauHinh::so('ban_kinh_tim_kiem')));

            $query->whereRaw(
                '(6371 * acos(LEAST(1, GREATEST(-1, cos(radians(?)) * cos(radians(vi_do)) * cos(radians(kinh_do) - radians(?)) + sin(radians(?)) * sin(radians(vi_do)))))) <= ?',
                [$viDo, $kinhDo, $viDo, $banKinh]
            );
        }

        if (request('thoi_gian_nhan') && request('thoi_gian_tra')) {
            $nhan = request('thoi_gian_nhan');
            $tra = request('thoi_gian_tra');
            $query->whereDoesntHave('donDatXe', function ($builder) use ($nhan, $tra) {
                $builder->whereIn('trang_thai', self::DON_DANG_SU_DUNG)
                    ->where('thoi_gian_nhan', '<', $tra)
                    ->where('thoi_gian_tra', '>', $nhan);
            });
        }

        return response()->json(['status' => 1, 'data' => $query->paginate(min(100, max(1, (int) request('per_page', 20))))]);
    }

    private function giaiPhongGiuChoHetHan(): void
    {
        $hetHan = DonDatXe::with('xe')
            ->where('trang_thai', 'dang_giu_cho')
            ->where('han_giu_cho', '<', now())
            ->get();

        foreach ($hetHan as $don) {
            $don->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Hết thời gian giữ chỗ',
                'han_giu_cho' => null,
            ]);
            if ($don->xe) {
                event(new TrangThaiXeCapNhat([
                    'xe_id' => $don->xe_id,
                    'trang_thai' => $don->xe->trang_thai,
                    'lich_thay_doi' => true,
                ]));
            }
        }
    }

    public function show($id)
    {
        $xe = Xe::with([
            'anhXe', 'bangGia', 'tram', 'loaiXe', 'chuXe',
            'donDatXe' => fn ($query) => $query
                ->select('id', 'xe_id', 'thoi_gian_nhan', 'thoi_gian_tra', 'trang_thai')
                ->whereIn('trang_thai', self::DON_DANG_SU_DUNG)
                ->where('thoi_gian_tra', '>', now())
                ->orderBy('thoi_gian_nhan'),
        ])->findOrFail($id);

        return response()->json(['status' => 1, 'data' => $xe]);
    }

    public function xeCuaToi()
    {
        $xe = Xe::with(['anhXe', 'bangGia', 'tram', 'loaiXe'])
            ->where('chu_xe_id', auth()->id())
            ->latest()
            ->paginate(20);

        return response()->json(['status' => 1, 'data' => $xe]);
    }

    public function store(XeRequest $request)
    {
        abort_unless(
            auth()->user()->trang_thai_ekyc === 'da_duyet',
            403,
            'Vui lòng hoàn tất xác thực eKYC trước khi đăng ký xe'
        );
        $data = $request->validated();
        $data['bien_so'] = strtoupper(trim($data['bien_so']));
        $data['chu_xe_id'] = auth()->id();
        unset($data['anh']);

        if ($request->hasFile('anh_dang_ky')) {
            $data['anh_dang_ky'] = $request->file('anh_dang_ky')->store('dang-ky-xe', 'local');
        }

        $xe = Xe::create($data);
        BangGia::firstOrCreate(
            ['xe_id' => $xe->id],
            ['gia_theo_gio' => 0, 'gia_theo_ngay' => 0, 'phi_tre_moi_gio' => 0]
        );
        $this->luuAnhXe($request, $xe);
        $this->ghiNhatKy('dang_ky_xe', $xe);

        return response()->json(['status' => 1, 'data' => $xe->load(['anhXe', 'bangGia'])], 201);
    }

    public function update(XeRequest $request, $id)
    {
        $xe = Xe::where('chu_xe_id', auth()->id())->findOrFail($id);
        $data = $request->validated();
        $data['bien_so'] = strtoupper(trim($data['bien_so']));
        unset($data['anh']);

        if ($request->hasFile('anh')) {
            $xe->anhXe()->delete();
        }
        if ($request->hasFile('anh_dang_ky')) {
            if ($xe->anh_dang_ky) {
                Storage::disk('local')->delete($xe->anh_dang_ky);
            }
            $data['anh_dang_ky'] = $request->file('anh_dang_ky')->store('dang-ky-xe', 'local');
        }

        $xe->update($data);
        $this->luuAnhXe($request, $xe);
        $this->ghiNhatKy('cap_nhat_xe', $xe);

        return response()->json(['status' => 1, 'data' => $xe->fresh(['anhXe', 'bangGia'])]);
    }

    private function luuAnhXe(XeRequest $request, Xe $xe): void
    {
        foreach ($request->file('anh', []) as $index => $file) {
            $anh = $xe->anhXe()->create([
                'duong_dan' => $file->store('xe', 'public'),
                'vi_tri' => ['truoc', 'sau', 'trai', 'phai'][$index] ?? 'anh_'.($index + 1),
            ]);
        }
    }

    private function ghiNhatKy(string $hanhDong, Xe $xe): void
    {
        NhatKy::create([
            'hanh_dong' => $hanhDong,
            'ten_bang' => 'xe',
            'ban_ghi_id' => $xe->id,
            'nguoi_dung_id' => auth()->id(),
        ]);
    }

    public function destroy($id)
    {
        $xe = Xe::where('chu_xe_id', auth()->id())->findOrFail($id);
        abort_if($xe->donDatXe()->whereIn('trang_thai', self::DON_DANG_SU_DUNG)->exists(), 422, 'Không thể xóa xe đang có đơn thuê');
        $xe->delete();
        $this->ghiNhatKy('xoa_xe', $xe);

        return response()->json(['status' => 1]);
    }

    public function danhSachAdmin()
    {
        return response()->json([
            'status' => 1,
            'data' => Xe::with(['chuXe', 'tram', 'loaiXe', 'anhXe', 'bangGia'])
                ->latest()
                ->paginate(30),
        ]);
    }

    public function duyet($id)
    {
        $xe = Xe::findOrFail($id);
        abort_unless($xe->trang_thai === 'cho_duyet', 422, 'Xe đã được duyệt trước đó');
        $trangThai = request()->boolean('chap_nhan') ? 'san_sang' : 'tu_choi';
        $xe->update(['trang_thai' => $trangThai]);
        $this->ghiNhatKy('duyet_xe', $xe);
        event(new TrangThaiXeCapNhat([
            'xe_id' => $xe->id,
            'trang_thai' => $xe->trang_thai,
        ]));

        return response()->json(['status' => 1, 'data' => $xe]);
    }
}
