<?php

namespace App\Domain\Governance;

class CsvSanitizer
{
    /**
     * Neutralize Excel / LibreOffice CSV Formula Injection (CWE-1236).
     */
    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        $trimmedLeft = ltrim($str, " \t\r\n");

        if ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        if ($str !== '' && in_array($str[0], ["\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    public static function row(array $cells): array
    {
        return array_map([self::class, 'cell'], $cells);
    }
}
