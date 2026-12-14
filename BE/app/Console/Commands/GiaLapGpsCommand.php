<?php

namespace App\Console\Commands;

use App\Events\CanhBaoDieuPhoi;
use App\Models\Xe;
use Illuminate\Console\Command;

class GiaLapGpsCommand extends Command
{
    protected $signature = 'vds:gia-lap-gps
        {--xe= : Chỉ giả lập cho một xe (id)}
        {--ra-ngoai : Đưa xe ra ngoài bán kính trạm để thử cảnh báo}';

    protected $description = 'Giả lập tín hiệu GPS cho các xe đang được thuê và cảnh báo khi ra khỏi bán kính trạm';

    public function handle(): int
    {
        $query = Xe::with('tram');
        if ($this->option('xe')) {
            $query->whereKey($this->option('xe'));
        } else {
            $query->where('trang_thai', 'dang_thue');
        }

        $soXe = 0;
        $soCanhBao = 0;
        foreach ($query->get() as $xe) {
            $goc = $xe->tram ?? $xe;
            $viDo = (float) ($xe->vi_do ?? $goc->vi_do);
            $kinhDo = (float) ($xe->kinh_do ?? $goc->kinh_do);

            if ($this->option('ra-ngoai') && $xe->tram) {
                // Dịch theo hướng tây nam (240°, phía đất liền) một đoạn lớn hơn bán kính trạm 500 m.
                // Không dịch về phía bắc/đông vì Đà Nẵng giáp biển ở hai phía này.
                $khoangCach = $xe->tram->ban_kinh + 500;
                $huong = deg2rad(240);
                $viDo = (float) $xe->tram->vi_do + $khoangCach * cos($huong) / 111320;
                $kinhDo = (float) $xe->tram->kinh_do
                    + $khoangCach * sin($huong) / (111320 * cos(deg2rad((float) $xe->tram->vi_do)));
            } else {
                $viDo += mt_rand(-30, 30) / 100000;
                $kinhDo += mt_rand(-30, 30) / 100000;
            }

            $ketQua = $xe->ghiViTri($viDo, $kinhDo);
            $soXe++;
            if ($ketQua['canh_bao']) {
                $soCanhBao++;
                event(new CanhBaoDieuPhoi([
                    'xe_id' => $xe->id,
                    'bien_so' => $xe->bien_so,
                    'vi_do' => $xe->vi_do,
                    'kinh_do' => $xe->kinh_do,
                    'khoang_cach' => $ketQua['khoang_cach'],
                    'ban_kinh' => $xe->tram?->ban_kinh,
                ]));
            }
        }

        $this->info("Đã ghi vị trí cho {$soXe} xe, {$soCanhBao} cảnh báo vượt bán kính.");

        return self::SUCCESS;
    }
}
