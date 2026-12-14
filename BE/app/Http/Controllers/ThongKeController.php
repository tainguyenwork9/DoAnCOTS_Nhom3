<?php

namespace App\Http\Controllers;

use App\Models\DonDatXe;
use App\Models\GiaoDich;
use App\Models\Tram;

class ThongKeController extends Controller
{
    public function index()
    {
        $tuNgay = request('tu_ngay');
        $denNgay = request('den_ngay');
        if ($tuNgay && $denNgay && $denNgay < $tuNgay) {
            return response()->json(['status' => 0, 'message' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu'], 422);
        }
        $kieu = request('kieu_thong_ke', 'ngay');
        $formatNgay = match ($kieu) {
            'thang' => '%Y-%m',
            'quy' => '%Y-Q',
            'nam' => '%Y',
            default => '%Y-%m-%d',
        };
        $formatSql = $kieu === 'quy'
            ? "CONCAT(YEAR(thoi_diem_thanh_toan), '-Q', QUARTER(thoi_diem_thanh_toan))"
            : "DATE_FORMAT(thoi_diem_thanh_toan, '{$formatNgay}')";

        // Doanh thu thuần = tiền cọc đã thu - tiền đã hoàn cho khách (hoàn cọc, hoàn phần còn lại).
        $doanhThuQuery = GiaoDich::whereIn('loai', ['dat_coc', 'hoan_coc', 'hoan_coc_du'])
            ->where('trang_thai', 'thanh_cong');
        $this->apDungKhoangNgay($doanhThuQuery, 'thoi_diem_thanh_toan', $tuNgay, $denNgay);
        $doanhThu = $doanhThuQuery
            ->selectRaw("{$formatSql} AS ky, SUM(CASE WHEN loai = 'dat_coc' THEN so_tien ELSE -so_tien END) AS tong")
            ->groupBy('ky')
            ->orderBy('ky')
            ->get();

        $donQuery = DonDatXe::query();
        $this->apDungKhoangNgay($donQuery, 'created_at', $tuNgay, $denNgay);
        $donHang = $donQuery->get(['id', 'trang_thai', 'xe_id', 'created_at']);
        $tongDon = $donHang->count();
        $hoanThanh = $donHang->where('trang_thai', 'hoan_thanh')->count();
        $daHuy = $donHang->where('trang_thai', 'da_huy')->count();

        $tramQuery = Tram::query()->withCount([
            'xe as so_don' => function ($xeQuery) use ($tuNgay, $denNgay) {
                $xeQuery->join('don_dat_xe', 'xe.id', '=', 'don_dat_xe.xe_id');
                $this->apDungKhoangNgay($xeQuery, 'don_dat_xe.created_at', $tuNgay, $denNgay);
            },
        ]);

        return response()->json([
            'status' => 1,
            'data' => [
                'doanh_thu' => $doanhThu,
                'ty_le_don' => [
                    'tong' => $tongDon,
                    'hoan_thanh' => $hoanThanh,
                    'da_huy' => $daHuy,
                    'ty_le_hoan_thanh' => $tongDon ? round($hoanThanh * 100 / $tongDon, 2) : 0,
                    'ty_le_huy' => $tongDon ? round($daHuy * 100 / $tongDon, 2) : 0,
                ],
                'tan_suat_tram' => $tramQuery->get(['id', 'ten']),
            ],
        ]);
    }

    private function apDungKhoangNgay($query, string $column, ?string $tuNgay, ?string $denNgay): void
    {
        if ($tuNgay) {
            $query->whereDate($column, '>=', $tuNgay);
        }
        if ($denNgay) {
            $query->whereDate($column, '<=', $denNgay);
        }
    }
}
