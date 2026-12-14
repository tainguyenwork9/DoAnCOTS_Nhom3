<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class BangGia extends Model
{
    protected $table = 'bang_gia';

    protected $fillable = ['gia_theo_gio', 'gia_theo_ngay', 'phu_thu_gio_cao_diem', 'phu_thu_cuoi_tuan', 'phu_thu_ngay_le', 'phi_tre_moi_gio', 'xe_id'];

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }

    /**
     * Tính giá theo từng giờ thuê. Mỗi giờ áp mức phụ thu cao nhất đang có hiệu lực
     * (cao điểm, cuối tuần, ngày lễ), không cộng dồn. Thuê từ 24 giờ trở lên thì
     * tính thêm theo giá ngày và lấy cách rẻ hơn. Tiền cọc bằng tỷ lệ cấu hình.
     */
    public function tinhGia(Carbon $nhan, Carbon $tra): array
    {
        $soGio = max(1, (int) ceil($nhan->diffInMinutes($tra) / 60));
        $batDau = (int) CauHinh::so('gio_cao_diem_bat_dau');
        $ketThuc = (int) CauHinh::so('gio_cao_diem_ket_thuc');
        $ngayLe = NgayLe::whereBetween('ngay', [$nhan->toDateString(), $tra->toDateString()])
            ->pluck('ngay')
            ->map(fn ($ngay) => Carbon::parse($ngay)->toDateString())
            ->all();

        $heSoTungGio = [];
        for ($i = 0; $i < $soGio; $i++) {
            $gio = $nhan->copy()->addHours($i);
            $phuThu = 0;
            if ($gio->hour >= $batDau && $gio->hour < $ketThuc) {
                $phuThu = max($phuThu, (float) $this->phu_thu_gio_cao_diem);
            }
            if ($gio->isWeekend()) {
                $phuThu = max($phuThu, (float) $this->phu_thu_cuoi_tuan);
            }
            if (in_array($gio->toDateString(), $ngayLe, true)) {
                $phuThu = max($phuThu, (float) $this->phu_thu_ngay_le);
            }
            $heSoTungGio[] = 1 + $phuThu / 100;
        }

        $theoGio = 0;
        foreach ($heSoTungGio as $heSo) {
            $theoGio += $this->gia_theo_gio * $heSo;
        }

        $chiPhi = $theoGio;
        if ($soGio >= 24 && $this->gia_theo_ngay > 0) {
            $soGioTronNgay = intdiv($soGio, 24) * 24;
            $theoNgay = 0;
            foreach ($heSoTungGio as $i => $heSo) {
                $donGia = $i < $soGioTronNgay ? $this->gia_theo_ngay / 24 : $this->gia_theo_gio;
                $theoNgay += $donGia * $heSo;
            }
            $chiPhi = min($theoGio, $theoNgay);
        }

        $chiPhi = (int) (ceil($chiPhi / 1000) * 1000);
        $tienCoc = (int) (ceil($chiPhi * CauHinh::so('ty_le_coc') / 100 / 1000) * 1000);

        return ['so_gio' => $soGio, 'chi_phi_du_kien' => $chiPhi, 'tien_coc' => $tienCoc];
    }
}
