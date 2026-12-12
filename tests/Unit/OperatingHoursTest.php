
<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../api/operating_hours.php';

final class OperatingHoursTest extends TestCase
{
    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable(
            $value,
            new DateTimeZone('Asia/Manila')
        );
    }

    public function testMondayDuringOperatingHours(): void
    {
        $this->assertTrue(
            isRequestServiceOpen(
                $this->date('2026-12-14 10:00:00')
            )
        );
    }

    public function testBeforeOpeningHours(): void
    {
        $this->assertFalse(
            isRequestServiceOpen(
                $this->date('2026-12-14 07:59:59')
            )
        );
    }

    public function testExactOpeningTime(): void
    {
        $this->assertTrue(
            isRequestServiceOpen(
                $this->date('2026-12-14 08:00:00')
            )
        );
    }

    public function testExactClosingTime(): void
    {
        $this->assertFalse(
            isRequestServiceOpen(
                $this->date('2026-12-14 20:00:00')
            )
        );
    }

    public function testFridayIsClosed(): void
    {
        $this->assertFalse(
            isRequestServiceOpen(
                $this->date('2026-12-18 10:00:00')
            )
        );
    }

    public function testSundayIsClosed(): void
    {
        $this->assertFalse(
            isRequestServiceOpen(
                $this->date('2026-12-20 10:00:00')
            )
        );
    }
}
