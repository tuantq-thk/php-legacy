<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class View
{
    public function __construct(private string $directory, private string $appName = 'PHP thuần')
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], string $title = ''): string
    {
        $file = $this->directory . '/' . ltrim($template, '/') . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View is unavailable.');
        }

        $data['escape'] = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $data['appName'] = $this->appName;

        ob_start();
        extract($data, EXTR_SKIP);
        require $file;
        $content = (string) ob_get_clean();

        ob_start();
        extract($data + [
            'content' => $content,
            'title' => $title !== '' ? $title : $this->appName,
            'currentPath' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        ], EXTR_SKIP);
        require $this->directory . '/layout.php';
        return (string) ob_get_clean();
    }
}
