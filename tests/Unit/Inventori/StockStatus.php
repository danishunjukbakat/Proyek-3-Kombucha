<?php

namespace Tests\Unit\Inventori;

use App\Services\StockService;
use PHPUnit\Framework\TestCase;

class StockStatusTest extends TestCase
{
    public function test_status_habis_menipis_aman(): void
    {
        $this->assertSame('habis', StockService::status(0, 2));
        $this->assertSame('habis', StockService::status(-1, 2));
        $this->assertSame('menipis', StockService::status(2, 2));
        $this->assertSame('menipis', StockService::status(0.5, 2));
        $this->assertSame('aman', StockService::status(2.5, 2));
        $this->assertSame('aman', StockService::status(1, 0));
    }
}
