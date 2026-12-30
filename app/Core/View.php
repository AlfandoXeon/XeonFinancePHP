<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $viewsDir = '';

    public static function setViewsDir(string $dir): void
    {
        self::$viewsDir = rtrim($dir, '/\\');
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $templateFile = self::$viewsDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException("View template not found: {$template}");
        }

        $iconsFile = self::$viewsDir . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'icons.php';
        if (is_file($iconsFile)) {
            require_once $iconsFile;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = self::$viewsDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout template not found: {$layout}");
        }

        $flashes = Session::consumeFlashes();
        $currentUser = Auth::user();
        require $layoutFile;
    }
}
