<?php

declare(strict_types=1);

namespace Feed2Js;

/**
 * Escaping and URL helpers for the bundled tool pages
 * (build.php, preview.php, style.php, style_preview.php, footer).
 */
final class Util
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Absolute base URL of the directory holding the feed2js files,
     * scheme-correct so generated embed code never causes mixed content.
     */
    public static function baseUrl(): string
    {
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/');
        $dir = str_replace('\\', '/', dirname($script));

        return ($https ? 'https://' : 'http://') . $host . ($dir === '/' ? '' : $dir);
    }
}
