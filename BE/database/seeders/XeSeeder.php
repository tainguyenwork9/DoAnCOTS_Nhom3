<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class XeSeeder extends Seeder
{
    /**
     * Điểm đặt xe quanh từng trạm (cách trạm 0,7–2,2 km), đã đối chiếu bản đồ OpenStreetMap:
     * nằm trên đất liền, không rơi xuống biển/sông, không nằm trên đường băng sân bay.
     */
    public const VI_TRI_THEO_TRAM = [
        'Hải Châu' => [[16.06707, 108.22169], [16.05474, 108.22057], [16.05937, 108.21368], [16.06006, 108.23117]],
        'Sơn Trà' => [[16.09607, 108.25169], [16.08485, 108.24625], [16.09266, 108.24407], [16.08721, 108.23916]],
        'Ngũ Hành Sơn' => [[16.01724, 108.25239], [16.01062, 108.25722], [16.00602, 108.24695], [16.01735, 108.25989]],
        'Liên Chiểu' => [[16.07607, 108.15169], [16.06945, 108.15652], [16.06374, 108.15057], [16.06837, 108.14368]],
        'Cẩm Lệ' => [[16.02607, 108.19169], [16.01945, 108.19652], [16.01374, 108.19057], [16.01837, 108.18368]],
        'Sân bay Đà Nẵng' => [[16.05266, 108.21242], [16.04257, 108.21523], [16.03995, 108.18405], [16.05035, 108.18500]],
    ];

    /**
     * Danh mục mẫu xe cho thuê phổ biến ở Đà Nẵng, theo từng loại xe (khớp tên trong LoaiXeSeeder).
     * Giá tham khảo mặt bằng thuê tự lái tại Đà Nẵng; giá theo giờ luôn >= giá sàn của loại xe.
     * Ảnh: Wikimedia Commons (giấy phép tự do), đúng mẫu xe; ảnh đầu là phía trước, ảnh sau (nếu có) là phía sau.
     */
    public const MAU_XE = [
        'Xe máy' => [
            ['hang_xe' => 'Honda', 'dong_xe' => 'Vision', 'nam' => 2023, 'gia_gio' => 25000, 'gia_ngay' => 120000, 'mo_ta' => 'Xe tay ga 110cc tiết kiệm xăng, cốp rộng, hợp đi trong phố.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/17/Honda_Vision_110-002.JPG/960px-Honda_Vision_110-002.JPG',
                ]],
            ['hang_xe' => 'Honda', 'dong_xe' => 'Air Blade 125', 'nam' => 2022, 'gia_gio' => 30000, 'gia_ngay' => 150000, 'mo_ta' => 'Xe tay ga 125cc mạnh, có khóa thông minh, đi xa thoải mái.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a7/Honda_Airblade_125_scooters._Cambodia%2C_Sihanoukville.jpg/960px-Honda_Airblade_125_scooters._Cambodia%2C_Sihanoukville.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/71/Xe-Air-Blade-Tai-Viet-Nam.jpg/960px-Xe-Air-Blade-Tai-Viet-Nam.jpg',
                ]],
            ['hang_xe' => 'Yamaha', 'dong_xe' => 'Grande Hybrid', 'nam' => 2022, 'gia_gio' => 30000, 'gia_ngay' => 150000, 'mo_ta' => 'Xe tay ga hybrid 125cc, nhẹ, êm, rất tiết kiệm xăng.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/81/2022_Yamaha_Grand_Filano_Hybrid_Connected_ABS.jpg/960px-2022_Yamaha_Grand_Filano_Hybrid_Connected_ABS.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b0/2022_Yamaha_Grand_Filano_Hybrid_Connected.jpg/960px-2022_Yamaha_Grand_Filano_Hybrid_Connected.jpg',
                ]],
            ['hang_xe' => 'Honda', 'dong_xe' => 'Lead 125', 'nam' => 2023, 'gia_gio' => 30000, 'gia_ngay' => 140000, 'mo_ta' => 'Xe tay ga 125cc, cốp 37 lít, sàn để chân rộng.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4f/2021_Honda_Lead_125.jpg/960px-2021_Honda_Lead_125.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f1/2024_Honda_Lead_125.jpg/960px-2024_Honda_Lead_125.jpg',
                ]],
            ['hang_xe' => 'Yamaha', 'dong_xe' => 'Exciter 135', 'nam' => 2019, 'gia_gio' => 35000, 'gia_ngay' => 170000, 'mo_ta' => 'Xe côn tay 135cc, bốc, hợp đi đèo Hải Vân, bán đảo Sơn Trà.',
                'anh' => [
                    'https://upload.wikimedia.org/wikipedia/commons/0/06/Y135lc.JPG',
                ]],
            ['hang_xe' => 'Honda', 'dong_xe' => 'Wave Alpha 110', 'nam' => 2022, 'gia_gio' => 20000, 'gia_ngay' => 100000, 'mo_ta' => 'Xe số 110cc bền bỉ, dễ chạy, giá thuê tiết kiệm.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/ac/2022_Honda_Wave_110i_%28Alloy%29.png/960px-2022_Honda_Wave_110i_%28Alloy%29.png',
                    'https://upload.wikimedia.org/wikipedia/commons/1/19/2022_Honda_Wave_110.png',
                ]],
        ],
        'Ô tô 4 chỗ' => [
            ['hang_xe' => 'Toyota', 'dong_xe' => 'Vios 1.5G', 'nam' => 2020, 'gia_gio' => 120000, 'gia_ngay' => 750000, 'mo_ta' => 'Sedan 4 chỗ số tự động, bền, tiết kiệm nhiên liệu.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/07/2020_Toyota_Vios_1.3_J_in_Alumina_Jade_Metallic%2C_front_left%2C_08-11-2024.jpg/960px-2020_Toyota_Vios_1.3_J_in_Alumina_Jade_Metallic%2C_front_left%2C_08-11-2024.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/db/2020_Toyota_Vios_1.3_J_in_Alumina_Jade_Metallic%2C_rear_left%2C_08-11-2024.jpg/960px-2020_Toyota_Vios_1.3_J_in_Alumina_Jade_Metallic%2C_rear_left%2C_08-11-2024.jpg',
                ]],
            ['hang_xe' => 'Hyundai', 'dong_xe' => 'Accent 1.4 AT', 'nam' => 2019, 'gia_gio' => 120000, 'gia_ngay' => 750000, 'mo_ta' => 'Sedan 4 chỗ số tự động, cabin rộng, cốp lớn.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0a/2019_Hyundai_Accent_Preferred_sedan_in_Aurora_Black%2C_Front_Left%2C_10-05-2022.jpg/960px-2019_Hyundai_Accent_Preferred_sedan_in_Aurora_Black%2C_Front_Left%2C_10-05-2022.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/ce/2019_Hyundai_Accent_Preferred_sedan_in_Aurora_Black%2C_Rear_Right%2C_10-05-2022.jpg/960px-2019_Hyundai_Accent_Preferred_sedan_in_Aurora_Black%2C_Rear_Right%2C_10-05-2022.jpg',
                ]],
            ['hang_xe' => 'Kia', 'dong_xe' => 'Morning AT', 'nam' => 2020, 'gia_gio' => 90000, 'gia_ngay' => 550000, 'mo_ta' => 'Hatchback cỡ nhỏ, dễ đỗ xe trong phố, rất tiết kiệm.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f6/20200729_Kia_Morning_Front_Side.png/960px-20200729_Kia_Morning_Front_Side.png',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3b/20200729_kia_Morning_Rear_Side.png/960px-20200729_kia_Morning_Rear_Side.png',
                ]],
            ['hang_xe' => 'Mazda', 'dong_xe' => '3 1.5 Luxury', 'nam' => 2019, 'gia_gio' => 150000, 'gia_ngay' => 900000, 'mo_ta' => 'Sedan hạng C, nội thất đẹp, nhiều tính năng an toàn.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/be/2019_Mazda3%2C_Front_Right%2C_10-07-2020.jpg/960px-2019_Mazda3%2C_Front_Right%2C_10-07-2020.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9e/2019_Mazda3%2C_Rear_Right%2C_10-07-2020.jpg/960px-2019_Mazda3%2C_Rear_Right%2C_10-07-2020.jpg',
                ]],
            ['hang_xe' => 'Honda', 'dong_xe' => 'City RS', 'nam' => 2021, 'gia_gio' => 130000, 'gia_ngay' => 800000, 'mo_ta' => 'Sedan 4 chỗ, khoang sau rộng, vận hành êm.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1f/2020_Honda_City_e_HEV_RS_front_view_%28Malaysia%29_01.png/960px-2020_Honda_City_e_HEV_RS_front_view_%28Malaysia%29_01.png',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0f/2020_Honda_City_e_HEV_RS_rear_view_%28Malaysia%29_01.png/960px-2020_Honda_City_e_HEV_RS_rear_view_%28Malaysia%29_01.png',
                ]],
            ['hang_xe' => 'Kia', 'dong_xe' => 'Cerato 1.6 AT', 'nam' => 2019, 'gia_gio' => 140000, 'gia_ngay' => 850000, 'mo_ta' => 'Sedan hạng C, trang bị đầy đủ, hợp đi gia đình.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/82/Kia_Cerato_1.6_EX_2019.jpg/960px-Kia_Cerato_1.6_EX_2019.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/16/Kia_Cerato_1.6_EX_sedan_2021_%282%29.jpg/960px-Kia_Cerato_1.6_EX_sedan_2021_%282%29.jpg',
                ]],
        ],
        'Ô tô 7 chỗ' => [
            ['hang_xe' => 'Mitsubishi', 'dong_xe' => 'Xpander AT', 'nam' => 2023, 'gia_gio' => 150000, 'gia_ngay' => 900000, 'mo_ta' => 'MPV 7 chỗ gầm cao, hàng ghế ba gập phẳng, hợp gia đình.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/6/69/2024_Mitsubishi_Xpander_1.5_GLS_in_Red_Metallic%2C_front_right%2C_05-31-2024.jpg/960px-2024_Mitsubishi_Xpander_1.5_GLS_in_Red_Metallic%2C_front_right%2C_05-31-2024.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/8f/Mitsubishi_Xpander_%28Rear%29%2C_Jakarta%2C_Indonesia.jpg/960px-Mitsubishi_Xpander_%28Rear%29%2C_Jakarta%2C_Indonesia.jpg',
                ]],
            ['hang_xe' => 'Toyota', 'dong_xe' => 'Innova 2.0V', 'nam' => 2021, 'gia_gio' => 170000, 'gia_ngay' => 1000000, 'mo_ta' => 'MPV 7 chỗ rộng rãi, bền bỉ, hợp đi đường dài.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b3/2021_Toyota_Kijang_Innova_2.0_V_Luxury_%28front%29%2C_Citraland%2C_West_Surabaya.jpg/960px-2021_Toyota_Kijang_Innova_2.0_V_Luxury_%28front%29%2C_Citraland%2C_West_Surabaya.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/cf/Toyota_Innova_V_%28Rear%29%2C_Jakarta%2C_Indonesia.jpg/960px-Toyota_Innova_V_%28Rear%29%2C_Jakarta%2C_Indonesia.jpg',
                ]],
            ['hang_xe' => 'Toyota', 'dong_xe' => 'Fortuner 2.4AT', 'nam' => 2019, 'gia_gio' => 200000, 'gia_ngay' => 1200000, 'mo_ta' => 'SUV 7 chỗ máy dầu, gầm cao, đi đèo dốc tốt.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/92/2016_Toyota_Fortuner_VRZ_%28front%29%2C_West_Surabaya.jpg/960px-2016_Toyota_Fortuner_VRZ_%28front%29%2C_West_Surabaya.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fe/2016_Toyota_Fortuner_VRZ_%28rear%29%2C_West_Surabaya.jpg/960px-2016_Toyota_Fortuner_VRZ_%28rear%29%2C_West_Surabaya.jpg',
                ]],
            ['hang_xe' => 'Hyundai', 'dong_xe' => 'Santa Fe 2.2D', 'nam' => 2019, 'gia_gio' => 220000, 'gia_ngay' => 1300000, 'mo_ta' => 'SUV 7 chỗ cao cấp, nhiều tiện nghi, êm ái.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/05/2019_Hyundai_Santa_Fe_front_1.21.19.jpg/960px-2019_Hyundai_Santa_Fe_front_1.21.19.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/09/2019_Hyundai_Santa_Fe_rear_1.21.19.jpg/960px-2019_Hyundai_Santa_Fe_rear_1.21.19.jpg',
                ]],
            ['hang_xe' => 'Suzuki', 'dong_xe' => 'XL7', 'nam' => 2023, 'gia_gio' => 140000, 'gia_ngay' => 850000, 'mo_ta' => 'SUV 7 chỗ cỡ nhỏ, tiết kiệm xăng, dễ lái.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9a/2023_Suzuki_XL7_Alpha_Front.jpg/960px-2023_Suzuki_XL7_Alpha_Front.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b4/2023_Suzuki_XL7_Alpha_Rear.jpg/960px-2023_Suzuki_XL7_Alpha_Rear.jpg',
                ]],
            ['hang_xe' => 'Toyota', 'dong_xe' => 'Veloz Cross', 'nam' => 2022, 'gia_gio' => 150000, 'gia_ngay' => 900000, 'mo_ta' => 'MPV 7 chỗ, nhiều tiện ích, vận hành nhẹ nhàng.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/77/2021_Toyota_Veloz_1.5_Q_%28Indonesia%29_front_view.jpg/960px-2021_Toyota_Veloz_1.5_Q_%28Indonesia%29_front_view.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/8a/2022_Toyota_Veloz_20221010.jpg/960px-2022_Toyota_Veloz_20221010.jpg',
                ]],
        ],
        'Xe bán tải' => [
            ['hang_xe' => 'Ford', 'dong_xe' => 'Ranger Wildtrak', 'nam' => 2019, 'gia_gio' => 180000, 'gia_ngay' => 1100000, 'mo_ta' => 'Bán tải 5 chỗ, thùng sau rộng, hợp chở đồ, đi phượt.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fc/Ford_Ranger_3.2_TDCi_Wildtrack_%282019%29.jpg/960px-Ford_Ranger_3.2_TDCi_Wildtrack_%282019%29.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d0/2019_Ford_Ranger_Wildtrak_T6_rear.jpg/960px-2019_Ford_Ranger_Wildtrak_T6_rear.jpg',
                ]],
            ['hang_xe' => 'Toyota', 'dong_xe' => 'Hilux 2.4', 'nam' => 2018, 'gia_gio' => 170000, 'gia_ngay' => 1000000, 'mo_ta' => 'Bán tải máy dầu bền bỉ, tải tốt.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1b/2016_Toyota_HiLux_Invincible_D-4D_4WD_2.4_Front.jpg/960px-2016_Toyota_HiLux_Invincible_D-4D_4WD_2.4_Front.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/ba/2016_Toyota_HiLux_Invincible_D-4D_4WD_2.4_Rear.jpg/960px-2016_Toyota_HiLux_Invincible_D-4D_4WD_2.4_Rear.jpg',
                ]],
            ['hang_xe' => 'Mitsubishi', 'dong_xe' => 'Triton Athlete', 'nam' => 2024, 'gia_gio' => 170000, 'gia_ngay' => 1000000, 'mo_ta' => 'Bán tải đời mới, 2 cầu, nhiều tính năng an toàn.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/03/Mitsubishi_Triton_2.4_Athlete_4WD_White_Diamond_-_front.jpg/960px-Mitsubishi_Triton_2.4_Athlete_4WD_White_Diamond_-_front.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/78/Mitsubishi_Triton_2.4_Athlete_4WD_White_Diamond_-_rear.jpg/960px-Mitsubishi_Triton_2.4_Athlete_4WD_White_Diamond_-_rear.jpg',
                ]],
            ['hang_xe' => 'Nissan', 'dong_xe' => 'Navara VE', 'nam' => 2022, 'gia_gio' => 160000, 'gia_ngay' => 950000, 'mo_ta' => 'Bán tải êm như xe con, hợp vừa chở đồ vừa đi chơi.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4f/Nissan_Navara_%28D23%29_2.5_VE_Calibre_4x2_2022.jpg/960px-Nissan_Navara_%28D23%29_2.5_VE_Calibre_4x2_2022.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/bc/2016_Nissan_NP300_Navara_Tekna_DCi_3.0.jpg/960px-2016_Nissan_NP300_Navara_Tekna_DCi_3.0.jpg',
                ]],
            ['hang_xe' => 'Isuzu', 'dong_xe' => 'D-Max 1.9', 'nam' => 2021, 'gia_gio' => 160000, 'gia_ngay' => 950000, 'mo_ta' => 'Bán tải máy dầu 1.9 tiết kiệm, thùng lớn.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/47/2020_Isuzu_D-Max_LS-U_front.jpg/960px-2020_Isuzu_D-Max_LS-U_front.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/17/2020_Isuzu_D-Max_LS-U_rear.jpg/960px-2020_Isuzu_D-Max_LS-U_rear.jpg',
                ]],
            ['hang_xe' => 'Mazda', 'dong_xe' => 'BT-50', 'nam' => 2023, 'gia_gio' => 160000, 'gia_ngay' => 950000, 'mo_ta' => 'Bán tải thiết kế đẹp, cabin rộng, vận hành êm.',
                'anh' => [
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/db/2025_Mazda_BT-50_XTR_4_door_utility_front.jpg/960px-2025_Mazda_BT-50_XTR_4_door_utility_front.jpg',
                    'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3c/2025_Mazda_BT-50_XTR_4_door_utility_rear.jpg/960px-2025_Mazda_BT-50_XTR_4_door_utility_rear.jpg',
                ]],
        ],
    ];

    /** Tra mẫu xe theo hãng + dòng (dùng cho BangGiaSeeder, AnhXeSeeder, DonDatXeSeeder). */
    public static function mau(string $hangXe, string $dongXe): ?array
    {
        foreach (self::MAU_XE as $ds) {
            foreach ($ds as $mau) {
                if ($mau['hang_xe'] === $hangXe && $mau['dong_xe'] === $dongXe) {
                    return $mau;
                }
            }
        }

        return null;
    }

    public function run(): void
    {
        $chuXeRoleId = DB::table('vai_tro')
            ->where('ten', 'chu_xe')
            ->value('id');
        $owners = DB::table('nguoi_dung')
            ->where('vai_tro_id', $chuXeRoleId)
            ->pluck('id')
            ->values();
        $loaiXe = DB::table('loai_xe')->orderBy('id')->get(['id', 'ten'])->values();
        $tramIds = DB::table('tram')->pluck('id')->values();
        $tenTram = DB::table('tram')->pluck('ten', 'id');
        $daDat = [];
        $statuses = ['san_sang', 'san_sang', 'san_sang', 'cho_duyet', 'dang_thue', 'bao_tri', 'san_sang', 'san_sang'];

        if ($owners->isEmpty() || $loaiXe->isEmpty() || $tramIds->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 24; $i++) {
            $tramId = $tramIds[$i % $tramIds->count()];
            $thuTu = $daDat[$tramId] = ($daDat[$tramId] ?? -1) + 1;
            $diem = self::VI_TRI_THEO_TRAM[$tenTram[$tramId]] ?? null;
            [$viDo, $kinhDo] = $diem
                ? $diem[$thuTu % count($diem)]
                : [16.0610, 108.2200];

            // Xe thứ i thuộc loại i % số loại; trong mỗi loại lần lượt lấy các mẫu xe khác nhau
            $loai = $loaiXe[$i % $loaiXe->count()];
            $dsMau = self::MAU_XE[$loai->ten] ?? array_merge(...array_values(self::MAU_XE));
            $mau = $dsMau[intdiv($i, $loaiXe->count()) % count($dsMau)];

            DB::table('xe')->insert([
                'bien_so' => sprintf('43A-%03d.%02d', 100 + $i, intdiv($i, 10)),
                'hang_xe' => $mau['hang_xe'],
                'dong_xe' => $mau['dong_xe'],
                'nam_san_xuat' => $mau['nam'],
                'mo_ta' => $mau['mo_ta'].' Bảo dưỡng định kỳ, giao nhận tại trạm.',
                'anh_dang_ky' => 'private/demo-dang-ky.jpg',
                'trang_thai' => $statuses[$i % count($statuses)],
                'vi_do' => $viDo,
                'kinh_do' => $kinhDo,
                'chu_xe_id' => $owners[$i % $owners->count()],
                'loai_xe_id' => $loai->id,
                'tram_id' => $tramId,
                'created_at' => now()->subMonths($i % 6),
                'updated_at' => now(),
            ]);
        }
    }
}
