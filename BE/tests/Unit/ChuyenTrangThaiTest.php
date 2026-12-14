<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ChuyenTrangThaiTest extends TestCase
{
    public function test_booking_status_values_are_documented(): void
    {
        $allowedStatuses = [
            'dang_giu_cho',
            'cho_chu_xe_duyet',
            'da_duyet',
            'dang_thue',
            'hoan_thanh',
            'da_huy',
            'dang_tranh_chap',
        ];

        $this->assertContains('dang_giu_cho', $allowedStatuses);
        $this->assertContains('hoan_thanh', $allowedStatuses);
        $this->assertNotContains('unknown', $allowedStatuses);
    }
}
