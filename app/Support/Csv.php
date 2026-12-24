<?php

namespace App\Support;

/**
 * Minimal, dependency-free CSV helper (opens in Excel).
 */
final class Csv
{
    /**
     * Read a CSV file into an array of rows, auto-detecting the delimiter.
     *
     * @return array<int, array<int, string>>
     */
    public static function rows(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        $rows = [];
        $delimiter = null;
        $first = true;

        while (($line = fgets($handle)) !== false) {
            $line = rtrim($line, "\r\n");

            if ($first) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
                $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
                $first = false;
            }

            if (trim($line) === '') {
                continue;
            }

            $rows[] = str_getcsv($line, $delimiter ?? ',');
        }

        fclose($handle);

        return $rows;
    }
}
