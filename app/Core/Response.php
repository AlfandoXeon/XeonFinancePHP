<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    private static string $basePath = '';

    public static function setBasePath(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/');
    }

    public static function url(string $path): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($path === '/' || $path === '') {
            return self::$basePath !== '' ? self::$basePath . '/' : '/';
        }
        return self::$basePath . $clean;
    }

    public static function asset(string $path): string
    {
        return self::url('/assets/' . ltrim($path, '/'));
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path), true, 302);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    public static function csv(string $filename, array $headers, array $rows): never
    {
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                $safeRow = array_map(static fn (mixed $v): string => Format::csvSafe((string) $v), $row);
                fputcsv($out, $safeRow);
            }
            fclose($out);
        }
        exit;
    }
}
