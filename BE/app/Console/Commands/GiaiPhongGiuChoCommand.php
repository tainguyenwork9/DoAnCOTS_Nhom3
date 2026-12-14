<?php

namespace App\Console\Commands;

use App\Events\TrangThaiXeCapNhat;
use App\Models\DonDatXe;
use App\Models\NhatKy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GiaiPhongGiuChoCommand extends Command
{
    protected $signature = 'vds:giai-phong-giu-cho';

    protected $description = 'Giải phóng các đơn giữ chỗ quá hạn';

    public function handle(): int
    {
        $count = 0;
        DonDatXe::with('xe')
            ->where('trang_thai', 'dang_giu_cho')
            ->where('han_giu_cho', '<', now())
            ->chunkById(100, function ($danhSach) use (&$count) {
                foreach ($danhSach as $don) {
                    DB::transaction(function () use ($don, &$count) {
                        $locked = DonDatXe::with('xe')
                            ->whereKey($don->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked || $locked->trang_thai !== 'dang_giu_cho'
                            || $locked->han_giu_cho >= now()) {
                            return;
                        }

                        $trangThaiCu = $locked->trang_thai;
                        $locked->update([
                            'trang_thai' => 'da_huy',
                            'ly_do_huy' => 'Hết thời gian giữ chỗ',
                            'han_giu_cho' => null,
                        ]);

                        if ($locked->xe) {
                            event(new TrangThaiXeCapNhat([
                                'xe_id' => $locked->xe_id,
                                'trang_thai' => $locked->xe->trang_thai,
                                'lich_thay_doi' => true,
                            ]));
                        }

                        NhatKy::create([
                            'hanh_dong' => 'giai_phong_het_han',
                            'ten_bang' => 'don_dat_xe',
                            'ban_ghi_id' => $locked->id,
                            'gia_tri_cu' => ['trang_thai' => $trangThaiCu],
                            'gia_tri_moi' => ['trang_thai' => 'da_huy'],
                        ]);
                        $count++;
                    });
                }
            });

        $this->info("Đã giải phóng {$count} giữ chỗ.");

        return self::SUCCESS;
    }
}
