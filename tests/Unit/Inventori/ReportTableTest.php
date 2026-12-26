<?php

namespace Tests\Unit\Inventori;

use App\Reports\ReportTable;
use PHPUnit\Framework\TestCase;

class ReportTableTest extends TestCase
{
    public function test_display_memformat_sesuai_tipe_kolom(): void
    {
        $t = new ReportTable('T', ['a', 'b', 'c', 'd'], [], ['qty', 'money', 'percent', 'text']);

        $this->assertSame('1,5', $t->display(0, 1.5));
        $this->assertSame('Rp17.500', $t->display(1, 17500));
        $this->assertSame('80,35%', $t->display(2, 80.35));
        $this->assertSame('abc', $t->display(3, 'abc'));
        $this->assertSame('-', $t->display(0, null));
        $this->assertTrue($t->isNumeric(1));
        $this->assertFalse($t->isNumeric(3));
    }
}
