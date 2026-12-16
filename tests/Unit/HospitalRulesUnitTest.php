<?php

namespace Tests\Unit;

use App\Services\InpatientBillingService;
use Carbon\Carbon;
use Tests\TestCase;

class HospitalRulesUnitTest extends TestCase
{
    public function test_noon_cutoff_calculates_minimum_one_day_and_crossed_boundaries(): void
    {
        $service = new InpatientBillingService;

        // Same afternoon: 0 noon boundaries => minimum 1 day
        $this->assertSame(
            1,
            $service->calculateBilledDays(
                Carbon::parse('2026-12-08 14:00:00', 'Asia/Dhaka'),
                Carbon::parse('2026-12-08 19:00:00', 'Asia/Dhaka')
            )
        );

        // Overnight without crossing noon: 14:00 -> 10:00 next day => 0 noon boundaries => minimum 1 day
        $this->assertSame(
            1,
            $service->calculateBilledDays(
                Carbon::parse('2026-12-08 14:00:00', 'Asia/Dhaka'),
                Carbon::parse('2026-12-09 10:00:00', 'Asia/Dhaka')
            )
        );

        // 10:00 AM Dec 8 -> 14:00 PM Dec 9 => crosses Dec 8 12:00 PM and Dec 9 12:00 PM => 2 days
        $this->assertSame(
            2,
            $service->calculateBilledDays(
                Carbon::parse('2026-12-08 10:00:00', 'Asia/Dhaka'),
                Carbon::parse('2026-12-09 14:00:00', 'Asia/Dhaka')
            )
        );
    }
}
