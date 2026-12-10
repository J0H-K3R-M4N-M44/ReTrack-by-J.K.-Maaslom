<?php

namespace App\Core;

/**
 * Simple PHP View Renderer
 */
class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        extract($data, EXTR_SKIP);
        $viewsDir = dirname(__DIR__) . '/views';
        $templateFile = $viewsDir . '/' . $template . '.php';

        if (!is_file($templateFile)) {
            http_response_code(500);
            die('View not found: ' . Helpers::e($template));
        }

        ob_start();
        require $templateFile;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = $viewsDir . '/' . $layout . '.php';
        require $layoutFile;
    }
}
