<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ho_so_ekyc', function (Blueprint $t) {
            $t->text('so_cccd')->change();
            $t->text('so_gplx')->change();
            $t->date('ngay_sinh')->nullable()->after('so_cccd');
            $t->string('gioi_tinh', 10)->nullable()->after('ngay_sinh');
            $t->date('ngay_het_han_gplx')->nullable()->after('so_gplx');
            $t->text('du_lieu_qr')->nullable()->after('anh_gplx');
            $t->json('ket_qua_kiem_tra')->nullable()->after('du_lieu_qr');
        });

        foreach (DB::table('ho_so_ekyc')->get(['id', 'so_cccd', 'so_gplx']) as $hoSo) {
            DB::table('ho_so_ekyc')->where('id', $hoSo->id)->update([
                'so_cccd' => $this->maHoa($hoSo->so_cccd),
                'so_gplx' => $this->maHoa($hoSo->so_gplx),
            ]);
        }

        Schema::table('tram', function (Blueprint $t) {
            $t->unsignedInteger('ban_kinh')->default(1000)->after('kinh_do');
            $t->softDeletes();
        });

        Schema::table('loai_xe', function (Blueprint $t) {
            $t->unsignedInteger('gia_nen')->default(0)->after('he_so_gia_san');
        });

        // Phụ thu chuyển từ hệ số nhân (1.2) sang phần trăm (20).
        foreach (['phu_thu_gio_cao_diem', 'phu_thu_cuoi_tuan', 'phu_thu_ngay_le'] as $cot) {
            DB::table('bang_gia')->where($cot, '>', 0)->where($cot, '<=', 5)
                ->update([$cot => DB::raw("GREATEST(0, ($cot - 1) * 100)")]);
        }

        // Xe không còn trạng thái "Đang giữ chỗ": giữ chỗ thuộc về đơn theo khung giờ.
        DB::table('xe')->where('trang_thai', 'dang_giu_cho')->update(['trang_thai' => 'san_sang']);
    }

    private function maHoa(?string $giaTri): ?string
    {
        if ($giaTri === null) {
            return null;
        }
        try {
            Crypt::decryptString($giaTri);

            return $giaTri;
        } catch (\Throwable) {
            return Crypt::encryptString($giaTri);
        }
    }

    public function down(): void
    {
        Schema::table('loai_xe', fn (Blueprint $t) => $t->dropColumn('gia_nen'));
        Schema::table('tram', function (Blueprint $t) {
            $t->dropColumn('ban_kinh');
            $t->dropSoftDeletes();
        });
        Schema::table('ho_so_ekyc', fn (Blueprint $t) => $t->dropColumn([
            'ngay_sinh', 'gioi_tinh', 'ngay_het_han_gplx', 'du_lieu_qr', 'ket_qua_kiem_tra',
        ]));
    }
};
