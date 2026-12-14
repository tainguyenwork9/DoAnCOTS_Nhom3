<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NgayLeSeeder extends Seeder
{
    public function run(): void
    {
        $ngayLe = [
            ['2026-01-01', 'Tết Dương lịch'], ['2026-04-30', 'Ngày Giải phóng miền Nam'],
            ['2026-05-01', 'Quốc tế Lao động'], ['2026-09-02', 'Quốc khánh'],
            ['2027-01-01', 'Tết Dương lịch'], ['2027-02-06', 'Tết Nguyên đán'],
            ['2027-02-07', 'Tết Nguyên đán'], ['2027-02-08', 'Tết Nguyên đán'],
            ['2027-04-16', 'Giỗ Tổ Hùng Vương'], ['2027-04-30', 'Ngày Giải phóng miền Nam'],
            ['2027-05-01', 'Quốc tế Lao động'], ['2027-09-02', 'Quốc khánh'],
        ];
        foreach ($ngayLe as [$ngay, $ten]) {
            DB::table('ngay_le')->updateOrInsert(['ngay' => $ngay], ['ten' => $ten, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
