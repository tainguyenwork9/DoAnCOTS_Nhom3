<?php

namespace App\Console\Commands;

use App\Events\CanhBaoDieuPhoi;
use App\Events\ViTriXeCapNhat;
use App\Models\Xe;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Giả lập các xe đang thuê chạy thật trên đường phố Đà Nẵng.
 *
 * Mỗi xe chọn một điểm đến (trạm hoặc địa điểm quen thuộc), lấy lộ trình đường bộ thật
 * từ dịch vụ định tuyến OSRM, rồi chạy dọc lộ trình với tốc độ thay đổi, thỉnh thoảng dừng đèn đỏ.
 * Mỗi chu kỳ ghi vị trí vào CSDL và phát sự kiện xe.vi-tri để bản đồ điều phối cập nhật ngay.
 * Lộ trình được lưu lại trong storage/app/gia-lap/osrm nên lần chạy sau không cần mạng.
 */
class XeChayCommand extends Command
{
    protected $signature = 'vds:xe-chay
        {--xe=* : Chỉ cho các xe này chạy (id, nhập nhiều lần), kể cả xe không ở trạng thái Đang thuê}
        {--chu-ky=1 : Số giây giữa hai lần cập nhật vị trí}
        {--tang-toc=1 : Hệ số tăng tốc khi demo, ví dụ 3 là chạy nhanh gấp 3}
        {--thoi-gian=0 : Số giây chạy rồi tự dừng, 0 là chạy đến khi bấm Ctrl+C}';

    protected $description = 'Giả lập các xe đang thuê chạy theo đường phố thật, cập nhật GPS thời gian thực';

    /** Điểm đến trên đất liền: [tên, vĩ độ, kinh độ]. OSRM sẽ bắt dính vào đường gần nhất. */
    private const DIEM_DEN = [
        ['Cầu Rồng', 16.0610, 108.2235],
        ['Chợ Hàn', 16.0680, 108.2245],
        ['Chợ Cồn', 16.0687, 108.2141],
        ['Bệnh viện Đà Nẵng', 16.0710, 108.2160],
        ['Công viên Biển Đông', 16.0716, 108.2465],
        ['Bãi biển Mỹ Khê', 16.0590, 108.2465],
        ['Lotte Mart', 16.0350, 108.2290],
        ['Ngũ Hành Sơn', 16.0035, 108.2638],
        ['Hòa Xuân', 16.0050, 108.2250],
        ['Ga đi sân bay', 16.0555, 108.2030],
        ['Bến xe Trung tâm', 16.0577, 108.1715],
        ['Đại học Bách khoa', 16.0740, 108.1505],
    ];

    /** Tốc độ trung bình trong phố (km/h). */
    private const TOC_DO_XE_MAY = 28;

    private const TOC_DO_O_TO = 36;

    /** @var array<int, array> trạng thái chạy của từng xe */
    private array $chuyen = [];

    private bool $daBaoLoiPhat = false;

    private bool $daBaoLoiOsrm = false;

    public function handle(): int
    {
        $chuKy = max(0.5, (float) $this->option('chu-ky'));
        $tangToc = max(0.1, (float) $this->option('tang-toc'));
        $thoiGian = (int) $this->option('thoi-gian');
        $batDau = microtime(true);
        $lanTaiXe = 0;
        $vong = 0;

        $this->info('Giả lập xe chạy: chu kỳ '.$chuKy.' giây, tăng tốc x'.$tangToc.'. Bấm Ctrl+C để dừng.');

        while (true) {
            $dauVong = microtime(true);

            // Tải lại danh sách xe mỗi 15 giây để nhận xe vừa được giao hoặc vừa trả
            if ($dauVong - $lanTaiXe >= 15) {
                $this->taiDanhSachXe();
                $lanTaiXe = $dauVong;
                if (! $this->chuyen) {
                    $this->warn('Không có xe nào đang thuê. Dùng --xe=ID để chọn xe chạy thử.');
                }
            }

            $ghiLichSu = $vong % max(1, (int) round(10 / $chuKy)) === 0;
            foreach (array_keys($this->chuyen) as $id) {
                $this->buocTiep($id, $chuKy * $tangToc, $chuKy, $ghiLichSu);
            }
            $vong++;

            if ($thoiGian > 0 && microtime(true) - $batDau >= $thoiGian) {
                $this->info("Đã chạy {$thoiGian} giây, dừng giả lập.");

                return self::SUCCESS;
            }

            $conLai = $chuKy - (microtime(true) - $dauVong);
            if ($conLai > 0) {
                usleep((int) ($conLai * 1_000_000));
            }
        }
    }

    private function taiDanhSachXe(): void
    {
        $chon = array_filter(array_map('intval', (array) $this->option('xe')));
        $query = Xe::with('tram', 'loaiXe');
        $chon ? $query->whereIn('id', $chon) : $query->where('trang_thai', 'dang_thue');
        $dsXe = $query->get()->keyBy('id');

        foreach (array_keys($this->chuyen) as $id) {
            if (! $dsXe->has($id)) {
                $this->line("Xe #{$id} không còn chạy (đã trả xe hoặc đổi trạng thái)");
                unset($this->chuyen[$id]);
            }
        }

        foreach ($dsXe as $id => $xe) {
            if (isset($this->chuyen[$id])) {
                $this->chuyen[$id]['xe'] = $xe;

                continue;
            }
            $laXeMay = str_contains(mb_strtolower($xe->loaiXe?->ten ?? ''), 'xe máy');
            $this->chuyen[$id] = [
                'xe' => $xe,
                'lat' => (float) ($xe->vi_do ?? $xe->tram?->vi_do),
                'lng' => (float) ($xe->kinh_do ?? $xe->tram?->kinh_do),
                'toc_do_tb' => ($laXeMay ? self::TOC_DO_XE_MAY : self::TOC_DO_O_TO) * mt_rand(85, 115) / 100,
                'toc_do' => 0.0,
                'huong' => 0.0,
                'lo_trinh' => [],
                'quang_duong' => [],
                'da_di' => 0.0,
                'dung_den' => 0.0,
                'ngoai_vung' => false,
            ];
            $this->line("Xe #{$id} {$xe->bien_so} bắt đầu chạy");
        }
    }

    /** Di chuyển một xe thêm một bước và phát vị trí mới. */
    private function buocTiep(int $id, float $giayMoPhong, float $chuKy, bool $ghiLichSu): void
    {
        $c = &$this->chuyen[$id];

        if (! $c['lo_trinh'] || $c['da_di'] >= end($c['quang_duong'])) {
            $this->chonDiemDenMoi($c);
        }

        if ($c['dung_den'] > 0) {
            // Đang dừng đèn đỏ hoặc đỗ tại điểm đến
            $c['dung_den'] -= $giayMoPhong;
            $c['toc_do'] = 0.0;
        } else {
            // Tốc độ đổi dần quanh mức trung bình, không giật cục
            $mucTieu = $c['toc_do_tb'] * mt_rand(70, 120) / 100;
            $c['toc_do'] = $c['toc_do'] + ($mucTieu - $c['toc_do']) * 0.35;
            $c['da_di'] = min(end($c['quang_duong']), $c['da_di'] + $c['toc_do'] / 3.6 * $giayMoPhong);

            if (mt_rand(1, 1000) <= 15) {
                $c['dung_den'] = mt_rand(5, 15);
            }
            if ($c['da_di'] >= end($c['quang_duong'])) {
                $c['dung_den'] = mt_rand(4, 10);
            }
        }

        [$c['lat'], $c['lng']] = $this->diemTrenLoTrinh($c, $c['da_di']);
        $phiaTruoc = $this->diemTrenLoTrinh($c, $c['da_di'] + 20);
        if ($phiaTruoc[0] !== $c['lat'] || $phiaTruoc[1] !== $c['lng']) {
            $c['huong'] = $this->goc($c['lat'], $c['lng'], $phiaTruoc[0], $phiaTruoc[1]);
        }

        $xe = $c['xe'];
        if ($ghiLichSu) {
            $ketQua = $xe->ghiViTri($c['lat'], $c['lng']);
            $this->kiemTraVungTram($c, $ketQua);
        } else {
            $xe->update(['vi_do' => $c['lat'], 'kinh_do' => $c['lng']]);
        }

        $this->phat(new ViTriXeCapNhat((int) $xe->chu_xe_id, [
            'xe_id' => $xe->id,
            'bien_so' => $xe->bien_so,
            'vi_do' => round($c['lat'], 7),
            'kinh_do' => round($c['lng'], 7),
            'huong_di_chuyen' => round($c['huong']),
            'toc_do' => (int) round($c['toc_do']),
            'updated_at' => now()->toISOString(),
            'chu_ky_ms' => (int) ($chuKy * 1000),
        ]));
    }

    private function chonDiemDenMoi(array &$c): void
    {
        $xe = $c['xe'];
        $ungVien = self::DIEM_DEN;
        if ($xe->tram) {
            $ungVien[] = ['Trạm '.$xe->tram->ten, (float) $xe->tram->vi_do, (float) $xe->tram->kinh_do];
        }
        // Chọn điểm cách xe từ 1,5 đến 7 km cho chuyến đi giống thật
        $hopLy = array_values(array_filter($ungVien, function ($d) use ($c) {
            $m = Xe::khoangCachMet($c['lat'], $c['lng'], $d[1], $d[2]);

            return $m >= 1500 && $m <= 7000;
        }));
        $diem = ($hopLy ?: $ungVien)[array_rand($hopLy ?: $ungVien)];

        $lo = $this->layLoTrinh($c['lat'], $c['lng'], $diem[1], $diem[2]);
        $c['lo_trinh'] = $lo;
        $c['quang_duong'] = [0.0];
        for ($i = 1; $i < count($lo); $i++) {
            $c['quang_duong'][] = end($c['quang_duong']) + Xe::khoangCachMet($lo[$i - 1][0], $lo[$i - 1][1], $lo[$i][0], $lo[$i][1]);
        }
        $c['da_di'] = 0.0;
        $km = number_format(end($c['quang_duong']) / 1000, 1, ',', '.');
        $this->line("Xe #{$xe->id} {$xe->bien_so} đi {$diem[0]} ({$km} km)");
    }

    /** @return array<int, array{0: float, 1: float}> danh sách điểm [vĩ độ, kinh độ] dọc đường bộ */
    private function layLoTrinh(float $lat1, float $lng1, float $lat2, float $lng2): array
    {
        $khoa = sprintf('%.4f,%.4f;%.4f,%.4f', $lng1, $lat1, $lng2, $lat2);
        $tep = storage_path('app/gia-lap/osrm/'.md5($khoa).'.json');
        if (File::exists($tep)) {
            return json_decode(File::get($tep), true);
        }

        try {
            $res = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'vds-gia-lap-xe/1.0'])
                ->get('https://router.project-osrm.org/route/v1/driving/'.$khoa, [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                ]);
            $toaDo = $res->json('routes.0.geometry.coordinates');
            if ($res->ok() && is_array($toaDo) && count($toaDo) >= 2) {
                $lo = array_map(fn ($p) => [(float) $p[1], (float) $p[0]], $toaDo);
                File::ensureDirectoryExists(dirname($tep));
                File::put($tep, json_encode($lo));

                return $lo;
            }
        } catch (\Throwable $e) {
            // Rơi xuống phương án dự phòng bên dưới
        }

        if (! $this->daBaoLoiOsrm) {
            $this->warn('Không lấy được lộ trình đường bộ (mất mạng?). Xe sẽ đi thẳng tới điểm đến.');
            $this->daBaoLoiOsrm = true;
        }

        return [[$lat1, $lng1], [$lat2, $lng2]];
    }

    /** @return array{0: float, 1: float} */
    private function diemTrenLoTrinh(array $c, float $met): array
    {
        $qd = $c['quang_duong'];
        $lo = $c['lo_trinh'];
        $n = count($lo);
        if ($met >= $qd[$n - 1]) {
            return $lo[$n - 1];
        }
        for ($i = 1; $i < $n; $i++) {
            if ($qd[$i] >= $met) {
                $doan = $qd[$i] - $qd[$i - 1];
                $t = $doan > 0 ? ($met - $qd[$i - 1]) / $doan : 0;

                return [
                    $lo[$i - 1][0] + ($lo[$i][0] - $lo[$i - 1][0]) * $t,
                    $lo[$i - 1][1] + ($lo[$i][1] - $lo[$i - 1][1]) * $t,
                ];
            }
        }

        return $lo[$n - 1];
    }

    private function goc(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $y = sin(deg2rad($lng2 - $lng1)) * cos(deg2rad($lat2));
        $x = cos(deg2rad($lat1)) * sin(deg2rad($lat2)) - sin(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($lng2 - $lng1));

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    /** Chỉ cảnh báo lúc xe vừa ra khỏi bán kính trạm, không lặp lại mỗi chu kỳ. */
    private function kiemTraVungTram(array &$c, array $ketQua): void
    {
        if ($ketQua['canh_bao'] && ! $c['ngoai_vung']) {
            $xe = $c['xe'];
            $this->warn("Xe #{$xe->id} {$xe->bien_so} ra ngoài bán kính trạm ({$ketQua['khoang_cach']} m)");
            $this->phat(new CanhBaoDieuPhoi([
                'xe_id' => $xe->id,
                'bien_so' => $xe->bien_so,
                'vi_do' => $c['lat'],
                'kinh_do' => $c['lng'],
                'khoang_cach' => $ketQua['khoang_cach'],
                'ban_kinh' => $xe->tram?->ban_kinh,
            ]));
        }
        $c['ngoai_vung'] = $ketQua['canh_bao'];
    }

    private function phat(object $suKien): void
    {
        try {
            event($suKien);
        } catch (\Throwable $e) {
            if (! $this->daBaoLoiPhat) {
                $this->warn('Không phát được sự kiện realtime (Reverb chưa chạy?): '.$e->getMessage());
                $this->daBaoLoiPhat = true;
            }
        }
    }
}
