<?php

declare(strict_types=1);

namespace Broken\Core;

use RuntimeException;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], bool $withLayout = true): string
    {
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        $data += ['locale' => Locale::current()];
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if (!$withLayout) {
            return $content;
        }

        ob_start();
        require BASE_PATH . '/resources/views/layout.php';
        return (string) ob_get_clean();
    }
}
