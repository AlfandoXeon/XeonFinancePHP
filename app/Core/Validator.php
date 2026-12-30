<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function isValidDate(string $ymd): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) !== 1) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        return checkdate($m, $d, $y);
    }

    public static function isValidMonth(string $ym): bool
    {
        if (preg_match('/^\d{4}-\d{2}$/', $ym) !== 1) {
            return false;
        }
        [$y, $m] = array_map('intval', explode('-', $ym));
        return $y >= 2000 && $y <= 2100 && $m >= 1 && $m <= 12;
    }

    public static function cleanString(?string $value, int $maxLength = 255): string
    {
        $trimmed = trim((string) ($value ?? ''));
        if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
        }
        return $trimmed;
    }
}
