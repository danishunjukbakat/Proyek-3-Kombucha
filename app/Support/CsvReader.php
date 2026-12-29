<?php

namespace App\Support;

use InvalidArgumentException;

final class CsvReader
{
    /**
     * @return list<array<string,string>> baris berkunci nama kolom (huruf kecil, spasi -> garis bawah)
     */
    public static function parse(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        if (trim($content) === '') {
            throw new InvalidArgumentException('Berkas CSV kosong.');
        }

        $firstLine = strtok($content, "\n");
        $delimiter = self::detectDelimiter((string) $firstLine);

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $headers = null;
        $rows = [];

        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($cells === [null] || self::isBlank($cells)) {
                continue;
            }

            if ($headers === null) {
                $headers = array_map(fn($h) => self::normalizeHeader((string) $h), $cells);
                if (count(array_unique($headers)) !== count($headers)) {
                    fclose($stream);
                    throw new InvalidArgumentException('Nama kolom pada baris pertama ada yang kembar.');
                }

                continue;
            }

            $row = [];
            foreach ($headers as $i => $h) {
                $row[$h] = trim((string) ($cells[$i] ?? ''));
            }
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    /** "17.500" -> 17500; "17.500,50" -> 17500.5; "Rp 3,5" -> 3.5; "0.5" -> 0.5. Gagal -> null. */
    public static function number(string $value): ?float
    {
        $v = trim(str_ireplace(['rp', ' ', "\u{00A0}"], '', $value));

        if ($v === '' || !preg_match('/^-?[\d.,]+$/', $v) || !preg_match('/\d/', $v)) {
            return null;
        }

        $hasDot = str_contains($v, '.');
        $hasComma = str_contains($v, ',');

        if ($hasDot && $hasComma) {
            // Pemisah yang muncul paling akhir adalah desimal.
            if (strrpos($v, ',') > strrpos($v, '.')) {
                $v = str_replace(',', '.', str_replace('.', '', $v));
            } else {
                $v = str_replace(',', '', $v);
            }
        } elseif ($hasComma) {
            $v = str_replace(',', '.', $v);
        } elseif ($hasDot && preg_match('/^-?\d{1,3}(\.\d{3})+$/', $v)) {
            $v = str_replace('.', '', $v); // 17.500 = tujuh belas ribu lima ratus
        }

        return is_numeric($v) ? (float) $v : null;
    }

    /** Menerima Y-m-d, d/m/Y, atau d-m-Y; hasil Y-m-d atau null bila tidak valid. */
    public static function date(string $value): ?string
    {
        $v = trim($value);

        foreach (['Y-m-d' => '/^\d{4}-\d{1,2}-\d{1,2}$/', 'd/m/Y' => '/^\d{1,2}\/\d{1,2}\/\d{4}$/', 'd-m-Y' => '/^\d{1,2}-\d{1,2}-\d{4}$/'] as $format => $pattern) {
            if (!preg_match($pattern, $v)) {
                continue;
            }

            $dt = \DateTimeImmutable::createFromFormat('!' . $format, $v);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($dt && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }

    private static function detectDelimiter(string $line): string
    {
        $best = ',';
        $max = -1;

        foreach ([',', ';', "\t"] as $d) {
            $n = substr_count($line, $d);
            if ($n > $max) {
                $max = $n;
                $best = $d;
            }
        }

        return $best;
    }

    private static function normalizeHeader(string $h): string
    {
        return preg_replace('/[^a-z0-9_]/', '', str_replace([' ', '-'], '_', strtolower(trim($h))));
    }

    private static function isBlank(array $cells): bool
    {
        foreach ($cells as $c) {
            if (trim((string) $c) !== '') {
                return false;
            }
        }

        return true;
    }
}
