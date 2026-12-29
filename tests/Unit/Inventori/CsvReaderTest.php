<?php

namespace Tests\Unit\Inventori;

use App\Support\CsvReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CsvReaderTest extends TestCase
{
    public function test_parse_koma_titik_koma_dan_bom(): void
    {
        $comma = CsvReader::parse("\xEF\xBB\xBFKode Item,Nama\nSUG,Gula\n\n");
        $semi = CsvReader::parse("kode_item;nama\r\nSUG;Gula\r\n");

        $this->assertSame([['kode_item' => 'SUG', 'nama' => 'Gula']], $comma);
        $this->assertSame($comma, $semi);
    }

    public function test_parse_nilai_berkutip_berisi_koma(): void
    {
        $rows = CsvReader::parse("nama,harga\n\"Gula, halus\",\"17.500\"\n");

        $this->assertSame('Gula, halus', $rows[0]['nama']);
        $this->assertSame('17.500', $rows[0]['harga']);
    }

    public function test_csv_kosong_dan_header_kembar_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CsvReader::parse("   \n");
    }

    public function test_header_kembar_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CsvReader::parse("a,a\n1,2\n");
    }

    public function test_number_gaya_indonesia_dan_internasional(): void
    {
        $this->assertSame(17500.0, CsvReader::number('17.500'));
        $this->assertSame(17500.5, CsvReader::number('17.500,50'));
        $this->assertSame(1234.5, CsvReader::number('1,234.5'));
        $this->assertSame(0.5, CsvReader::number('0,5'));
        $this->assertSame(0.5, CsvReader::number('0.5'));
        $this->assertSame(3.5, CsvReader::number('Rp 3,5'));
        $this->assertSame(15000.0, CsvReader::number('15000'));
        $this->assertNull(CsvReader::number('abc'));
        $this->assertNull(CsvReader::number(''));
        $this->assertNull(CsvReader::number('-'));
    }

    public function test_date(): void
    {
        $this->assertSame('2026-12-02', CsvReader::date('2026-12-02'));
        $this->assertSame('2026-12-02', CsvReader::date('02/12/2026'));
        $this->assertSame('2026-12-02', CsvReader::date('2-12-2026'));
        $this->assertNull(CsvReader::date('31/02/2026'));
        $this->assertNull(CsvReader::date('kemarin'));
    }
}
