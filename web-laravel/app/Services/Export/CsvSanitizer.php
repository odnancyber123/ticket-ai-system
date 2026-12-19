<?php

namespace App\Services\Export;

class CsvSanitizer
{
    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    public function sanitize(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
