<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = null): void
    {
        $file = BASE_PATH . '/src/Views/' . $template . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        ob_start();

        if ($layout === null) {
            echo $content;
        } else {
            $layoutFile = BASE_PATH . '/src/Views/' . $layout . '.php';
            require $layoutFile;
        }

        echo Url::rewriteHtml((string) ob_get_clean());
    }
}
