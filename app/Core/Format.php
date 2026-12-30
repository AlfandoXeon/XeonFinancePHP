<?php

declare(strict_types=1);

namespace App\Core;

final class Format
{
    private const MONTHS_ID = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const MONTHS_FULL_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function rupiah(int $amount, bool $withSign = false): string
    {
        $abs = abs($amount);
        $formatted = number_format($abs, 0, ',', '.');
        if ($amount < 0) {
            return '-Rp' . $formatted;
        }
        if ($withSign && $amount > 0) {
            return '+Rp' . $formatted;
        }
        return 'Rp' . $formatted;
    }

    public static function parseRupiah(string|int|null $raw): ?int
    {
        if (is_int($raw)) {
            return $raw >= 0 ? $raw : null;
        }
        if ($raw === null) {
            return null;
        }
        $trimmed = trim($raw);
        if ($trimmed === '' || str_contains($trimmed, '-')) {
            return null;
        }
        $cleaned = preg_replace('/^(Rp\.?\s*)/i', '', $trimmed);
        $cleaned = str_replace(['.', ' ', ','], '', (string) $cleaned);
        if ($cleaned === '' || !ctype_digit($cleaned)) {
            return null;
        }
        return (int) $cleaned;
    }

    public static function dateId(?string $ymd): string
    {
        if ($ymd === null || $ymd === '') {
            return '-';
        }
        $parts = explode('-', substr($ymd, 0, 10));
        if (count($parts) !== 3) {
            return $ymd;
        }
        $year = (int) $parts[0];
        $month = (int) $parts[1];
        $day = (int) $parts[2];
        $monthName = self::MONTHS_ID[$month] ?? $parts[1];
        return sprintf('%d %s %d', $day, $monthName, $year);
    }

    public static function monthId(string $ym): string
    {
        $parts = explode('-', $ym);
        if (count($parts) !== 2) {
            return $ym;
        }
        $month = (int) $parts[1];
        $name = self::MONTHS_FULL_ID[$month] ?? $parts[1];
        return $name . ' ' . $parts[0];
    }

    public static function monthShortId(string $ym): string
    {
        $parts = explode('-', $ym);
        if (count($parts) !== 2) {
            return $ym;
        }
        $month = (int) $parts[1];
        $name = self::MONTHS_ID[$month] ?? $parts[1];
        return $name . ' ' . substr($parts[0], 2, 2);
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
