<?php

namespace Tests\Unit\Inventori;

use App\Support\Fmt;
use PHPUnit\Framework\TestCase;

class FmtTest extends TestCase
{
    public function test_qty(): void
    {
        $this->assertSame('0,5', Fmt::qty(0.5));
        $this->assertSame('20', Fmt::qty(20));
        $this->assertSame('1.000', Fmt::qty(1000));
        $this->assertSame('1,25', Fmt::qty('1.250'));
        $this->assertSame('0', Fmt::qty(null));
    }

    public function test_money(): void
    {
        $this->assertSame('Rp17.500', Fmt::money(17500));
        $this->assertSame('Rp3,50', Fmt::money(3.5));
        $this->assertSame('-Rp67.500', Fmt::money(-67500));
    }

    public function test_percent_dan_tanggal(): void
    {
        $this->assertSame('80,35%', Fmt::percent(80.35));
        $this->assertSame('Agustus 2026', Fmt::monthYear('2026-08-15'));
        $this->assertSame('15/08/2026', Fmt::date('2026-08-15'));
        $this->assertSame('-', Fmt::date(null));
    }
}
