<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Generates RFC 4180 CSV output with spreadsheet formula-injection neutralization.
 */
final class CsvExporter
{
    public static function sanitizeCell(mixed $value): string
    {
        $str = $value === null ? '' : (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $str = "'" . $str;
        }
        return $str;
    }

    /**
     * @param list<string> $headers
     * @param list<list<mixed>> $rows
     */
    public static function toCsv(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        if ($fp === false) {
            return '';
        }

        fputcsv($fp, array_map([self::class, 'sanitizeCell'], $headers));
        foreach ($rows as $row) {
            fputcsv($fp, array_map([self::class, 'sanitizeCell'], $row));
        }

        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }
}
